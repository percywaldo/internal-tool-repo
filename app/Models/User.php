<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\AdminSections;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'accessible_sections',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'is_active' => 'boolean',
            'accessible_sections' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            if (auth()->id() === $user->id) {
                throw ValidationException::withMessages([
                    'user' => 'You cannot delete your own account.',
                ]);
            }

            if (! $user->is_active || $user->role !== 'admin') {
                return;
            }

            $hasAnotherActiveAdmin = User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->exists();

            if (! $hasAnotherActiveAdmin) {
                throw ValidationException::withMessages([
                    'user' => 'You cannot delete the last active admin user.',
                ]);
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->role === 'admin';
    }

    public function canAccessSection(string $section): bool
    {
        if (! $this->is_active || $this->role !== 'admin') {
            return false;
        }

        $accessibleSections = $this->accessible_sections;

        if (is_array($accessibleSections) && $accessibleSections !== []) {
            return in_array($section, $accessibleSections, true);
        }

        if ($accessibleSections === []) {
            return false;
        }

        // Backward compatibility: existing users without explicit sections keep full access.
        return true;
    }

    /**
     * @return array<int, string>
     */
    public static function defaultSections(): array
    {
        return AdminSections::all();
    }
}
