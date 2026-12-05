<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the constraints and indexes the original migrations left out.
     */
    public function up(): void
    {
        Schema::table('weight_entries', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'date']); // also serves as the lookup index
        });

        Schema::table('nutrition_entries', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'date']);
        });

        Schema::table('weight_goals', function (Blueprint $table) {
            $table->bigInteger('user_id')->change(); // was integer; match users.id
        });

        Schema::table('weight_goals', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique('user_id'); // one goal per user
            $table->foreign('weekly_goal_id')->references('id')->on('weekly_goals')->restrictOnDelete();
            $table->foreign('activity_level_id')->references('id')->on('activity_levels')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('weight_goals', function (Blueprint $table) {
            $table->dropForeign(['activity_level_id']);
            $table->dropForeign(['weekly_goal_id']);
            $table->dropUnique(['user_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('weight_goals', function (Blueprint $table) {
            $table->integer('user_id')->change();
        });

        Schema::table('nutrition_entries', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'date']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('weight_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
            $table->dropForeign(['user_id']);
        });
    }
};
