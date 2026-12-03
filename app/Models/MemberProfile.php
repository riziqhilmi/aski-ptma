<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'account_type',
        'sentra_status',
        'sentra_institution_name',
        'phone',
        'address',
        'institution_name',
        'responsible_name',
        'responsible_position',
        'avatar_path',
    ];

    protected $appends = ['completion_status', 'avatar_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (blank($this->avatar_path)) {
            return null;
        }

        return '/storage/' . ltrim($this->avatar_path, '/');
    }

    public function isComplete(): bool
    {
        if (! in_array($this->account_type, ['individual', 'institution'], true) || blank($this->phone) || blank($this->address)) {
            return false;
        }

        if ($this->account_type === 'individual') {
            return true;
        }

        if (
            blank($this->institution_name) ||
            blank($this->responsible_name) ||
            ! in_array($this->sentra_status, ['mandiri', 'lppm', 'lembaga_lain'], true)
        ) {
            return false;
        }

        if ($this->sentra_status === 'lembaga_lain' && blank($this->sentra_institution_name)) {
            return false;
        }

        return true;
    }

    public function getCompletionStatusAttribute(): string
    {
        return $this->isComplete() ? 'lengkap' : 'belum lengkap';
    }
}