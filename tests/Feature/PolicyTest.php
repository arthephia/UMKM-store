<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_only_manage_their_own_addresses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $address = new UserAddress(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('manage', $address));
        $this->assertFalse(Gate::forUser($otherUser)->allows('manage', $address));
        $this->assertFalse(Gate::forUser($owner)->allows('manage', new UserAddress()));
    }

    public function test_users_can_only_view_their_own_orders(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = new Order(['user_id' => $owner->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $order));
        $this->assertFalse(Gate::forUser($otherUser)->allows('view', $order));
        $this->assertFalse(Gate::forUser($owner)->allows('view', new Order()));
    }
}
