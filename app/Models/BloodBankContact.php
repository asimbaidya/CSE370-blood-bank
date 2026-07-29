<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Blood Bank Contact Communication Medium Model
 */
class BloodBankContact extends Model
{
    use HasFactory;

    protected $table = 'blood_bank_contacts';

    protected $fillable = [
        'blood_bank_id',
        'address',
        'medium',
    ];

    public function bloodBank()
    {
        return $this->belongsTo(BloodBank::class, 'blood_bank_id');
    }
}
