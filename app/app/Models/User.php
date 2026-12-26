<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    /**
     * Property: The attributes that are mass assignable
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'admin',
        'superadmin',
    ];

    /**
     * Property: The attributes that should be hidden for serialization
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Property: The attributes that should be cast
     */
    protected function casts(): array
    {
        return [
            'admin' => 'boolean',
            'superadmin' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Attribute: Get the username
     */
    public function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): string => $value ?: ($this->username ?: $this->email),
        );
    }

    /**
     * Determine if the user has full admin permissions
     */
    public function isSuperadmin(): bool
    {
        return $this->admin && $this->superadmin;
    }

    /**
     * Determine if the user has access to the admin panel
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->admin;
    }
}
