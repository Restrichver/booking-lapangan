<?php

namespace Tests\Feature\Member;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_member_dashboard(): void
    {
        $this->get(route('member.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_gets_a_member_profile_when_missing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('member.dashboard'))
            ->assertOk();

        $this->assertDatabaseHas('members', [
            'user_id' => $user->id,
            'email' => $user->email,
            'membership_type' => 'regular',
        ]);
    }

    public function test_existing_unlinked_member_is_attached_by_matching_email(): void
    {
        $user = User::factory()->create();
        $member = Member::query()->create([
            'user_id' => null,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '081234567890',
            'membership_type' => 'regular',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('member.dashboard'))
            ->assertOk();

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseCount('members', 1);
    }
}
