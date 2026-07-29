<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Hospital Entity Model representing registered healthcare institutions.
 */
class Hospital extends Authenticatable
{
    use HasFactory;

    protected $table = 'hospitals';

    protected $fillable = [
        'email',
        'password',
        'name',
        'address',
        'phone',
        'image',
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
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'password' => 'hashed',
        ];
    }

    public function bloodBags()
    {
        return $this->hasMany(BloodBag::class, 'hospital_id');
    }

    public function contacts()
    {
        return $this->hasMany(HospitalContact::class, 'hospital_id');
    }
}
