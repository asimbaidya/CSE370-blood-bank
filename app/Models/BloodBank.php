<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Regional Blood Bank Entity Model managing centralized blood inventory.
 */
class BloodBank extends Model
{
    use HasFactory;

    protected $table = 'blood_banks';

    protected $fillable = [
        'name',
        'image',
        'address',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function bloodBags()
    {
        return $this->hasMany(BloodBag::class, 'blood_bank_id');
    }

    public function contacts()
    {
        return $this->hasMany(BloodBankContact::class, 'blood_bank_id');
    }
}
