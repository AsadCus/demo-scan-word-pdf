<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $fillable = ['username', 'password', 'setup_token', 'setup_expires_at'];

    protected $hidden = ['password', 'remember_token', 'setup_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'setup_expires_at' => 'datetime'];
    }
}
