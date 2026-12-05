<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\OrderPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierShiftController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = CashierShift::with('cashier:id,name,email,role')
            ->orderByDesc('opened_at')
            ->orderByDesc('id');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->input('status') === 'open') {
            $query->whereNull('closed_at');
        } elseif ($request->input('status') === 'closed') {
            $query->whereNotNull('closed_at');
        }

        return response()->json([
            'success' => true,
            'message' => 'List of cashier shifts',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $cashier = $request->user();
        $activeShift = CashierShift::with('cashier:id,name,email,role')
            ->where('user_id', $cashier->id)
            ->whereNull('closed_at')
            ->first();

        if ($activeShift === null) {
            return response()->json([
                'success' => true,
                'message' => 'No active open shift',
                'data' => null,
            ]);
        }

        $cashReceivedCents = $this->cashReceivedCents($activeShift, (int) (OrderPayment::query()->max('id') ?? 0));
        $expectedCash = Money::fromCents(Money::toCents($activeShift->opening_cash) + $cashReceivedCents);

        return response()->json([
            'success' => true,
            'message' => 'Active cashier shift',
            'data' => array_merge($activeShift->toArray(), [
                'current_cash_received' => Money::fromSignedCents($cashReceivedCents),
                'current_expected_cash' => $expectedCash,
            ]),
        ]);
    }

    public function open(Request $request): JsonResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ]);

        $cashier = $request->user();
        $paymentIdFrom = (int) (OrderPayment::query()->max('id') ?? 0);

        $shift = DB::transaction(function () use ($cashier, $data, $paymentIdFrom): CashierShift {
            User::query()->lockForUpdate()->findOrFail($cashier->id);

            $hasOpenShift = CashierShift::query()
                ->where('user_id', $cashier->id)
                ->whereNull('closed_at')
                ->exists();

            if ($hasOpenShift) {
                throw ValidationException::withMessages([
                    'opening_cash' => 'You already have an open cashier shift.',
                ]);
            }

            return CashierShift::create([
                'user_id' => $cashier->id,
                'payment_id_from' => $paymentIdFrom,
                'opening_cash' => $data['opening_cash'],
                'opened_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Cashier shift opened successfully',
            'data' => $shift->load('cashier:id,name,email,role'),
        ], 201);
    }

    public function close(Request $request, CashierShift $shift): JsonResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'discrepancy_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $cashier = $request->user();
        $closedAt = now();

        $closedShift = DB::transaction(function () use ($cashier, $shift, $data, $closedAt): CashierShift {
            $query = CashierShift::query()->lockForUpdate();
            if (! $cashier->isAdmin()) {
                $query->where('user_id', $cashier->id);
            }
            $lockedShift = $query->findOrFail($shift->id);

            if ($lockedShift->closed_at !== null) {
                throw ValidationException::withMessages([
                    'counted_cash' => 'This cashier shift has already been closed.',
                ]);
            }

            $lastPaymentId = (int) (OrderPayment::query()->max('id') ?? $lockedShift->payment_id_from);
            $cashReceivedCents = $this->cashReceivedCents($lockedShift, $lastPaymentId);
            $expectedCashCents = Money::toCents($lockedShift->opening_cash) + $cashReceivedCents;
            $countedCashCents = Money::toCents($data['counted_cash']);
            $differenceCents = $countedCashCents - $expectedCashCents;
            $discrepancyNote = $data['discrepancy_note'] ?? null;

            if ($differenceCents !== 0 && blank($discrepancyNote)) {
                throw ValidationException::withMessages([
                    'discrepancy_note' => 'Please provide a reason for the cash difference.',
                ]);
            }

            $lockedShift->update([
                'cash_received' => Money::fromSignedCents($cashReceivedCents),
                'expected_cash' => Money::fromCents($expectedCashCents),
                'counted_cash' => Money::fromCents($countedCashCents),
                'difference' => Money::fromSignedCents($differenceCents),
                'discrepancy_note' => $differenceCents === 0 ? null : $discrepancyNote,
                'closed_at' => $closedAt,
            ]);

            return $lockedShift->fresh()->load('cashier:id,name,email,role');
        });

        return response()->json([
            'success' => true,
            'message' => 'Cashier shift closed and reconciled successfully',
            'data' => $closedShift,
        ]);
    }

    private function cashReceivedCents(CashierShift $shift, int $throughPaymentId): int
    {
        $cashReceived = OrderPayment::query()
            ->where('payment_method', 'cash')
            ->where(function ($query) use ($shift, $throughPaymentId): void {
                $query->where('cashier_shift_id', $shift->id)
                    ->orWhere(function ($legacyQuery) use ($shift, $throughPaymentId): void {
                        $legacyQuery->whereNull('cashier_shift_id')
                            ->where('received_by', $shift->user_id)
                            ->where('id', '>', $shift->payment_id_from)
                            ->where('id', '<=', $throughPaymentId);
                    });
            })
            ->sum('amount');

        return Money::toSignedCents((string) $cashReceived);
    }
}
