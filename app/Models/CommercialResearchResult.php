<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialResearchResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'research_year',
        'researchers',
        'institution_unit',
        'summary',
        'funding_source',
        'commercial_potential',
    ];

    protected $casts = [
        'research_year' => 'integer',
    ];

    protected $hidden = [
        'commercial_potential',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
