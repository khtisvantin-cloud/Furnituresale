<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\OrderPayment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashierShiftController extends Controller
{
    public function index(Request $request): View
    {
        $cashier = $request->user();
        $activeShift = CashierShift::query()
            ->where('user_id', $cashier->id)
            ->whereNull('closed_at')
            ->first();
        $cashReceivedCents = $activeShift === null
            ? 0
            : $this->cashReceivedCents($activeShift, (int) (OrderPayment::query()->max('id') ?? 0));
        $expectedCash = $activeShift === null
            ? null
            : Money::fromCents(Money::toCents($activeShift->opening_cash) + $cashReceivedCents);
        $shiftHistory = CashierShift::query()
            ->where('user_id', $cashier->id)
            ->whereNotNull('closed_at')
            ->orderByDesc('closed_at')
            ->paginate(10);

        return view('cashier.shifts.index', [
            'activeShift' => $activeShift,
            'cashReceived' => Money::fromSignedCents($cashReceivedCents),
            'expectedCash' => $expectedCash,
            'shiftHistory' => $shiftHistory,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ]);
        $cashier = $request->user();
        $paymentIdFrom = (int) (OrderPayment::query()->max('id') ?? 0);

        DB::transaction(function () use ($cashier, $data, $paymentIdFrom): void {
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

            CashierShift::create([
                'user_id' => $cashier->id,
                'payment_id_from' => $paymentIdFrom,
                'opening_cash' => $data['opening_cash'],
                'opened_at' => now(),
            ]);
        });

        return redirect()->route('cashier.shifts.index')->with('success', 'Cashier shift opened successfully.');
    }

    public function close(Request $request, CashierShift $shift): RedirectResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'discrepancy_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $cashier = $request->user();
        $closedAt = now();

        DB::transaction(function () use ($cashier, $shift, $data, $closedAt): void {
            $lockedShift = CashierShift::query()
                ->where('user_id', $cashier->id)
                ->lockForUpdate()
                ->findOrFail($shift->id);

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
                'difference' => $this->formatSignedCents($differenceCents),
                'discrepancy_note' => $differenceCents === 0 ? null : $discrepancyNote,
                'closed_at' => $closedAt,
            ]);
        });

        return redirect()->route('cashier.shifts.index')->with('success', 'Cashier shift closed and reconciled successfully.');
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

    private function formatSignedCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';

        return $sign.Money::fromCents(abs($cents));
    }
}
