<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use PHPUnit\Framework\TestCase;

class OrderPolicyTest extends TestCase
{
    public function test_admin_can_view_pay_and_return_any_sale(): void
    {
        $policy = new OrderPolicy;
        $admin = $this->makeUser(1, User::ROLE_ADMIN);
        $order = $this->makeOrder(2);

        $this->assertTrue($policy->view($admin, $order)->allowed());
        $this->assertTrue($policy->recordPayment($admin, $order)->allowed());
        $this->assertTrue($policy->recordReturn($admin, $order)->allowed());
    }

    public function test_cashier_can_view_pay_and_return_their_own_sale(): void
    {
        $policy = new OrderPolicy;
        $cashier = $this->makeUser(1, User::ROLE_CASHIER);
        $order = $this->makeOrder(1);

        $this->assertTrue($policy->view($cashier, $order)->allowed());
        $this->assertTrue($policy->recordPayment($cashier, $order)->allowed());
        $this->assertTrue($policy->recordReturn($cashier, $order)->allowed());
    }

    public function test_cashier_cannot_view_pay_or_return_another_cashiers_sale(): void
    {
        $policy = new OrderPolicy;
        $cashier = $this->makeUser(1, User::ROLE_CASHIER);
        $order = $this->makeOrder(2);

        $viewResponse = $policy->view($cashier, $order);
        $paymentResponse = $policy->recordPayment($cashier, $order);
        $returnResponse = $policy->recordReturn($cashier, $order);

        $this->assertFalse($viewResponse->allowed());
        $this->assertSame(404, $viewResponse->status());
        $this->assertFalse($paymentResponse->allowed());
        $this->assertSame(404, $paymentResponse->status());
        $this->assertFalse($returnResponse->allowed());
        $this->assertSame(404, $returnResponse->status());
    }

    private function makeUser(int $id, string $role): User
    {
        $user = new User(['role' => $role]);
        $user->id = $id;

        return $user;
    }

    private function makeOrder(int $cashierId): Order
    {
        $order = new Order;
        $order->user_id = $cashierId;

        return $order;
    }
}
