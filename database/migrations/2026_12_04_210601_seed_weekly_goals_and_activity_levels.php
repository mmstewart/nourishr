<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reference data the app can't run without. Kept in a migration (not a seeder)
     * so it exists in every environment, tests included. upsert() makes it safe to
     * run on databases that already have these rows.
     */
    public function up(): void
    {
        // Store the multiplier as a number. Postgres needs USING to convert existing text values.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE activity_levels ALTER COLUMN multiplier TYPE numeric(4, 3) USING multiplier::numeric(4, 3)');
        } else {
            Schema::table('activity_levels', function (Blueprint $table) {
                $table->decimal('multiplier', 4, 3)->change();
            });
        }

        DB::table('weekly_goals')->upsert([
            ['id' => 1, 'name' => 'Lose 0.5 lbs per week', 'daily_calorie_adjustment' => -250],
            ['id' => 2, 'name' => 'Lose 1 lb per week', 'daily_calorie_adjustment' => -500],
            ['id' => 3, 'name' => 'Lose 1.5 lbs per week', 'daily_calorie_adjustment' => -750],
            ['id' => 4, 'name' => 'Lose 2 lbs per week', 'daily_calorie_adjustment' => -1000],
            ['id' => 5, 'name' => 'Maintain weight', 'daily_calorie_adjustment' => 0],
            ['id' => 6, 'name' => 'Gain 0.5 lbs per week', 'daily_calorie_adjustment' => 250],
            ['id' => 7, 'name' => 'Gain 1 lb per week', 'daily_calorie_adjustment' => 500],
        ], ['id'], ['name', 'daily_calorie_adjustment']);

        DB::table('activity_levels')->upsert([
            ['id' => 1, 'name' => 'Sedentary', 'multiplier' => 1.2],
            ['id' => 2, 'name' => 'Light Activity', 'multiplier' => 1.375],
            ['id' => 3, 'name' => 'Moderate Activity', 'multiplier' => 1.55],
            ['id' => 4, 'name' => 'Very Active', 'multiplier' => 1.725],
            ['id' => 5, 'name' => 'Extra Active', 'multiplier' => 1.9],
        ], ['id'], ['name', 'multiplier']);

        // Inserting explicit ids doesn't advance Postgres sequences; sync them so
        // any future insert without an id doesn't collide with these rows.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval('weekly_goals_id_seq', (SELECT MAX(id) FROM weekly_goals))");
            DB::statement("SELECT setval('activity_levels_id_seq', (SELECT MAX(id) FROM activity_levels))");
        }
    }

    public function down(): void
    {
        // Reference data stays; other tables' foreign keys depend on it.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE activity_levels ALTER COLUMN multiplier TYPE varchar(255) USING multiplier::varchar');
        } else {
            Schema::table('activity_levels', function (Blueprint $table) {
                $table->string('multiplier')->change();
            });
        }
    }
};
