<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable([
    'coach_data_access',
    'country_code',
    'dob',
    'email',
    'gender',
    'google_id',
    'height_inches',
    'name',
    'password',
    'timezone',
])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
#[Appends([
    'avatar',
    'has_password',
    'has_weight_goal',
])]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    public $rememberTokenName = false;

    protected function casts(): array
    {
        return [
            'coach_data_access' => 'boolean',
            'dob' => 'date:Y-m-d',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function nutritionEntries()
    {
        return $this->hasMany(NutritionEntry::class);
    }

    public function weightEntries()
    {
        return $this->hasMany(WeightEntry::class);
    }

    /**
     * The user's weight right now: their most recent weight entry, falling back to the
     * weight they started their goal at. This is the single source of truth for
     * "current weight".
     */
    public function currentWeight(): ?float
    {
        $latest = $this->weightEntries()->latest('date')->value('weight');

        if ($latest !== null) {
            return (float) $latest;
        }

        return $this->weightGoal?->start_weight !== null ? (float) $this->weightGoal->start_weight : null;
    }

    public function weightGoal()
    {
        return $this->hasOne(WeightGoal::class)->chaperone();
    }

    /**
     * Generated avatar URL. Seeded with a keyed hash of the user id so the avatar
     * service never sees internal ids, and the seed can't be reversed or guessed.
     */
    public function getAvatarAttribute(): string
    {
        $seed = substr(hash_hmac('sha256', 'avatar:' . $this->id, config('app.key')), 0, 32);

        return rtrim(config('services.avatars.url'), '/') . '/' . $seed . '?vibe=stealth';
    }

    public function getAgeAttribute()
    {
        return $this->dob?->age;
    }

    public function isMinor(): bool
    {
        return $this->age !== null && $this->age < 18;
    }

    public function getHasPasswordAttribute()
    {
        return ! is_null($this->password);
    }

    public function getHasWeightGoalAttribute()
    {
        return $this->weightGoal !== null;
    }

    public function hasCompletedProfile()
    {
        return collect([
            $this->dob,
            $this->height_inches,
            $this->country_code,
            $this->timezone,
            $this->gender,
        ])->every(fn($value) => ! empty($value));
    }

    public function hasCompletedSetup()
    {
        return $this->hasCompletedProfile() && $this->has_weight_goal;
    }
}
