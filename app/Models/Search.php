<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Blood Search Request Entity Model
 * Modernized with boolean resolution status and timestamp with timezone support.
 */
class Search extends Model
{
    use HasFactory;

    protected $table = 'searches';

    protected $fillable = [
        'content',
        'blood_group',
        'search_status',
        'request_time',
        'resolve_time',
        'request_by',
        'resolve_by',
    ];

    protected function casts(): array
    {
        return [
            'search_status' => 'boolean',
            'request_time' => 'datetime',
            'resolve_time' => 'datetime',
        ];
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'request_by');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolve_by');
    }
}
