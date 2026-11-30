<?php

namespace App\Models;

use App\Enums\LcarsTheme;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $padd_token
 * @property string|null $ai_url
 * @property string|null $ai_model
 * @property string|null $ai_api_key
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'padd_token', 'ai_api_key', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The ID of the user who may administer the application.
     */
    public const ADMIN_ID = 1;

    /**
     * Give every new user a secret PADD token and delete the images of deleted users.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->padd_token ??= Str::random(40);
        });

        static::deleted(function (User $user): void {
            Handout::deleteImagesOf($user);
        });
    }

    /**
     * Get the handout currently shown on the PADD.
     */
    public function activeHandout(): ?Handout
    {
        return $this->handouts()->where('is_active', true)->first();
    }

    /**
     * Get the theme of the handout created last.
     */
    public function latestTheme(): LcarsTheme
    {
        return $this->handouts()->latest('id')->first()->theme ?? LcarsTheme::Classic;
    }

    /**
     * Determine whether the user is the administrator.
     */
    public function isAdmin(): bool
    {
        return $this->id === self::ADMIN_ID;
    }

    /**
     * Determine whether the user has set up an AI service.
     */
    public function hasAiSettings(): bool
    {
        return filled($this->ai_url) && $this->aiModels() !== [] && filled($this->ai_api_key);
    }

    /**
     * Get the AI models in the order they are tried.
     *
     * @return list<string>
     */
    public function aiModels(): array
    {
        return self::splitAiModels($this->ai_model);
    }

    /**
     * Split a comma-separated list of AI models.
     *
     * @return list<string>
     */
    public static function splitAiModels(?string $models): array
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', (string) $models)),
            fn (string $model): bool => $model !== '',
        ));
    }

    /**
     * Get the handouts owned by the user.
     *
     * @return HasMany<Handout, $this>
     */
    public function handouts(): HasMany
    {
        return $this->hasMany(Handout::class);
    }

    /**
     * Get the starships owned by the user.
     *
     * @return HasMany<Starship, $this>
     */
    public function starships(): HasMany
    {
        return $this->hasMany(Starship::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ai_api_key' => 'encrypted',
        ];
    }
}
