<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Current weight is derived from the latest weight entry (User::currentWeight()),
     * so the stored copy on the goal is no longer read or written.
     */
    public function up(): void
    {
        Schema::table('weight_goals', function (Blueprint $table) {
            $table->dropColumn('current_weight');
        });
    }

    public function down(): void
    {
        Schema::table('weight_goals', function (Blueprint $table) {
            $table->decimal('current_weight', 5, 2)->nullable()->after('start_weight');
        });

        // Restore from the latest weight entry, falling back to the starting weight.
        DB::table('weight_goals')->update([
            'current_weight' => DB::raw(
                'COALESCE((SELECT weight FROM weight_entries WHERE weight_entries.user_id = weight_goals.user_id ORDER BY date DESC LIMIT 1), start_weight)'
            ),
        ]);
    }
};
