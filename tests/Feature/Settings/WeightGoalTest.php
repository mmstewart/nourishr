<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeightGoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_weight_goal_settings_screen_can_be_rendered()
    {
        $user = User::factory()->completed()->create();

        $response = $this->actingAs($user)->get(route('weight-goal.edit'));

        $response->assertStatus(200)
            ->assertInertia(
                fn($page) => $page
                    ->component('settings/WeightGoal')
                    ->has('weeklyGoals')
                    ->has('activityLevels')
            );
    }

    public function test_weight_goals_can_be_updated()
    {
        $this->seed();

        $user = User::factory()->create();

        $user->weightGoal()->create([
            'weekly_goal_id' => 1,
            'activity_level_id' => 1,
            'start_weight' => 200,
            'current_weight' => 200,
            'goal_weight' => 180,
            'start_date' => now(),
        ]);

        $response = $this->actingAs($user)->put(route('weight-goal.update'), [
            'weekly_goal_id' => 2,
            'activity_level_id' => 4,
            'goal_weight' => 165,
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('weight_goals', [
            'user_id' => $user->id,
            'goal_weight' => 165,
            'weekly_goal_id' => 2,
        ]);
    }

    public function test_weight_goals_require_valid_data()
    {
        $user = User::factory()->completed()->create();

        $response = $this->actingAs($user)->put(route('weight-goal.update'), [
            'goal_weight' => 1000,
        ]);

        $response->assertSessionHasErrors(['goal_weight']);
    }

    public function test_calorie_targets_use_the_latest_logged_weight()
    {
        $this->seed();

        $user = User::factory()->completed()->create();

        $user->weightGoal()->create([
            'weekly_goal_id' => 5,
            'activity_level_id' => 1,
            'start_weight' => 200,
            'current_weight' => 200,
            'goal_weight' => 180,
            'start_date' => now()->subWeek(),
        ]);

        $startingBmr = $user->weightGoal()->first()->bmr;

        $user->weightEntries()->create(['date' => now()->subWeek()->format('Y-m-d'), 'weight' => 200]);
        $user->weightEntries()->create(['date' => now()->format('Y-m-d'), 'weight' => 180]);

        $this->assertSame(180.0, $user->currentWeight());

        // 20 lbs lighter is ~9.07 kg, and Mifflin-St Jeor weights that at 10 kcal/kg.
        $this->assertEqualsWithDelta($startingBmr - 91, $user->weightGoal()->first()->bmr, 1);
    }

    public function test_current_weight_falls_back_to_start_weight_without_entries()
    {
        $user = User::factory()->completed()->create();

        $user->weightGoal()->create([
            'weekly_goal_id' => 1,
            'activity_level_id' => 1,
            'start_weight' => 200,
            'current_weight' => 200,
            'goal_weight' => 180,
            'start_date' => now(),
        ]);

        $this->assertSame(200.0, $user->fresh()->currentWeight());
    }

    public function test_minors_cannot_set_a_goal_below_their_latest_weight()
    {
        $this->seed();

        $teen = User::factory()->completed()->create(['dob' => now()->subYears(15)->format('Y-m-d')]);

        $teen->weightGoal()->create([
            'weekly_goal_id' => 5,
            'activity_level_id' => 1,
            'start_weight' => 150,
            'current_weight' => 150,
            'goal_weight' => 150,
            'start_date' => now(),
        ]);

        $teen->weightEntries()->create(['date' => now()->format('Y-m-d'), 'weight' => 155]);

        $this->actingAs($teen)->put(route('weight-goal.update'), [
            'weekly_goal_id' => 5,
            'activity_level_id' => 1,
            'goal_weight' => 152,
        ])->assertSessionHasErrors('goal_weight');
    }
}
