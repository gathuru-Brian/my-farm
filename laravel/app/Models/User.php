<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'full_name',
        'username',
        'email',
        'social_provider',
        'social_provider_id',
        'phone',
        'profile_photo_path',
        'mpesa_account_type',
        'mpesa_business_number',
        'mpesa_account_number',
        'mpesa_account_name',
        'password_hash',
        'role',
        'status',
        'permissions',
        'is_super_admin',
        'terms_accepted_at',
        'terms_accepted_version',
        'permissions',
        'is_super_admin',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
        'terms_accepted_at',
        'terms_accepted_version',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
            'email' => 'string',
            'terms_accepted_at' => 'datetime',
            'permissions' => 'array',
            'is_super_admin' => 'boolean',
        ];
    }

    /** @var array<string, list<string>> */
    public const DEFAULT_PERMISSIONS = [
        'producer' => ['farms', 'inventory', 'orders', 'messages', 'analytics'],
        'customer' => ['ordering', 'reviews', 'favorites', 'messages', 'payments'],
    ];

    public function hasPermission(string $permission): bool
    {
        if ($this->is_super_admin || $this->role === 'administrator') {
            return true;
        }

        $permissions = $this->permissions ?? [];

        if ($this->role === 'admin' && $this->permissions === null) {
            return true;
        }

        if (array_key_exists($permission, $permissions)) {
            return (bool) $permissions[$permission];
        }

        if ($this->role === 'admin') {
            return false;
        }

        return in_array($permission, self::DEFAULT_PERMISSIONS[$this->role] ?? [], true);
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function hasLegacyPasswordHash(): bool
    {
        return str_starts_with($this->password_hash, 'scrypt:')
            || str_starts_with($this->password_hash, 'pbkdf2:');
    }

    public function farms(): HasMany
    {
        return $this->hasMany(Farm::class, 'producer_id');
    }

    public function customerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function customerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'customer_id');
    }

    public function producerConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'producer_id');
    }
}
