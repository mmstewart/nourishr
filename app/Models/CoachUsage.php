<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static Builder<static> todayFor(User $user)
 */
#[Fillable([
    'input_tokens',
    'model',
    'output_tokens',
    'provider',
    'user_id',
])]
class CoachUsage extends Model
{
    use HasFactory;

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Usage since midnight in the user's own timezone, so the daily cap
     * resets at their midnight rather than the server's.
     */
    #[Scope]
    protected function todayFor(Builder $query, User $user): void
    {
        $startOfDay = now($user->timezone ?: config('app.timezone'))
            ->startOfDay()
            ->setTimezone(config('app.timezone'));

        $query->where('user_id', $user->id)->where('created_at', '>=', $startOfDay);
    }
}
