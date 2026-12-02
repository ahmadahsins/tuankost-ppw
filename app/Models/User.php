<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const LEVEL_USER = 'user';

    public const LEVEL_ADMIN = 'admin';

    protected $fillable = ['name', 'email', 'password'];

    protected $attributes = ['level' => self::LEVEL_USER];

    protected $hidden = ['password', 'remember_token'];

    public function isAdmin(): bool
    {
        return $this->level === self::LEVEL_ADMIN;
    }

    protected function casts(): array
    {
        return ['password' => 'hashed', 'email_verified_at' => 'datetime'];
    }
}
