<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Maps Laravel's login system onto the existing `users` table
 * (password column is `password_hash`, no updated_at, no remember token).
 */
class User extends Authenticatable
{
    protected $table = 'users';
    const UPDATED_AT = null;
    protected $guarded = [];
    protected $hidden = ['password_hash'];
    protected $casts = ['email_verified_at' => 'datetime'];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }
}
