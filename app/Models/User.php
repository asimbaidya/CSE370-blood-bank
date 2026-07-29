<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Enterprise User Entity Model
 * Handles blood donors and blood recipients with Argon2id / Bcrypt password hashing.
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'email',
        'password',
        'first_name',
        'last_name',
        'sex',
        'date_of_birth',
        'blood_group',
        'image',
        'last_donated',
        'last_received',
        'phone',
        'latitude',
        'longitude',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'last_donated' => 'date',
            'last_received' => 'date',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'password' => 'hashed',
        ];
    }

    public function searchesRequested()
    {
        return $this->hasMany(Search::class, 'request_by');
    }

    public function searchesResolved()
    {
        return $this->hasMany(Search::class, 'resolve_by');
    }

    public function bloodBagsDonated()
    {
        return $this->hasMany(BloodBag::class, 'donor_id');
    }
}
