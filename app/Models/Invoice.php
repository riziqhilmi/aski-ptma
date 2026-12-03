<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invoice extends Model
{
    public const UNPAID = 'unpaid';
    public const PAID = 'paid';
    protected $fillable = ['membership_application_id', 'user_id', 'membership_rate_id', 'number', 'amount', 'duration_months', 'issued_at', 'due_at', 'status'];
    protected $casts = ['amount' => 'decimal:2', 'issued_at' => 'date', 'due_at' => 'date'];

    protected static function booted(): void
    {
        static::creating(function (self $invoice): void {
            $invoice->public_token ??= bin2hex(random_bytes(32));
        });
    }

    public function getPublicUrlAttribute(): string
    {
        if (blank($this->public_token)) {
            $this->forceFill(['public_token' => bin2hex(random_bytes(32))])->saveQuietly();
        }

        return route('public.invoices.show', ['token' => $this->public_token]);
    }

    public function application(): BelongsTo { return $this->belongsTo(MembershipApplication::class, 'membership_application_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function rate(): BelongsTo { return $this->belongsTo(MembershipRate::class, 'membership_rate_id'); }
    public function payments() { return $this->hasMany(Payment::class)->latest(); }
    public function membership() { return $this->hasOne(Membership::class); }

    public static function statusLabels(): array
    {
        return [self::UNPAID => 'Belum dibayar', self::PAID => 'Dibayar'];
    }
}
