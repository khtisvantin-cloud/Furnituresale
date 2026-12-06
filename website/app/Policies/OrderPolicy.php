<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    public function view(User $user, Order $order): Response
    {
        return $this->canAccess($user, $order)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function recordPayment(User $user, Order $order): Response
    {
        return $this->view($user, $order);
    }

    public function recordReturn(User $user, Order $order): Response
    {
        return $this->view($user, $order);
    }

    private function canAccess(User $user, Order $order): bool
    {
        return $user->hasRole(User::ROLE_ADMIN)
            || ($user->hasRole(User::ROLE_CASHIER) && (int) $order->user_id === (int) $user->getKey());
    }
}
