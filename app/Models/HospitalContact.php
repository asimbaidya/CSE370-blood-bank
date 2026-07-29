<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Hospital Contact Communication Medium Model
 */
class HospitalContact extends Model
{
    use HasFactory;

    protected $table = 'hospital_contacts';

    protected $fillable = [
        'hospital_id',
        'address',
        'medium',
    ];

    public function hospital()
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }
}
