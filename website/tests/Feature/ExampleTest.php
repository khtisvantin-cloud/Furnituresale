<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_the_public_welcome_dashboard(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Welcome to FurnitureStore')
            ->assertSee('Choose your account type')
            ->assertSee('name="role" value="admin"', false)
            ->assertSee('name="role" value="cashier"', false);
    }
}
