<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_avatar_url_does_not_expose_the_user_id()
    {
        config(['services.avatars.url' => 'https://avatars.example.test']);

        $user = User::factory()->create();

        $this->assertMatchesRegularExpression(
            '#^https://avatars\.example\.test/[0-9a-f]{32}\?vibe=stealth$#',
            $user->avatar,
        );
        $this->assertStringNotContainsString('/' . $user->id . '?', $user->avatar);
    }

    public function test_avatar_is_stable_per_user_and_unique_between_users()
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->assertSame($first->avatar, $first->fresh()->avatar);
        $this->assertNotSame($first->avatar, $second->avatar);
    }
}
