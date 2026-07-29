<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Blood Bag Inventory Unit Model
 * Modernized with foreign key relationships to Donor (User), Hospital, and BloodBank.
 */
class BloodBag extends Model
{
    use HasFactory;

    protected $table = 'blood_bags';

    protected $fillable = [
        'blood_group',
        'date_taken',
        'date_collected',
        'quantity',
        'available',
        'donor_id',
        'hospital_id',
        'blood_bank_id',
    ];

    protected function casts(): array
    {
        return [
            'date_taken' => 'date',
            'date_collected' => 'date',
            'quantity' => 'decimal:2',
            'available' => 'boolean',
        ];
    }

    public function donor()
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function hospital()
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function bloodBank()
    {
        return $this->belongsTo(BloodBank::class, 'blood_bank_id');
    }
}
