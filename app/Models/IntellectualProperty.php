<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class IntellectualProperty extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'application_number',
        'application_date',
        'creator',
        'rights_holder',
        'ip_type',
        'recordation_number',
        'title',
        'first_published_at',
        'protection_period',
        'type_details',
        'sinta_category',
        'imported_from_sinta',
        'sinta_status',
        'publication_number',
        'registration_number',
        'publication_date',
        'reception_date',
        'registration_date',
    ];

    protected $casts = [
        'application_date' => 'date',
        'first_published_at' => 'date',
        'publication_date' => 'date',
        'reception_date' => 'date',
        'registration_date' => 'date',
        'type_details' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
