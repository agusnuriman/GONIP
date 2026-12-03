<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only wallet ledger. Saldo user = SUM(amount).
 * Update/delete diblokir di booted(): ini buku besar, bukan kantong yang bisa diedit.
 */
#[Fillable(['user_id', 'amount', 'type', 'reference', 'created_at'])]
class WalletEntry extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new \BadMethodCallException('WalletEntry bersifat append-only: update ditolak.');
        });
        static::deleting(function () {
            throw new \BadMethodCallException('WalletEntry bersifat append-only: delete ditolak.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function balanceFor(User $user): int
    {
        return (int) static::query()->where('user_id', $user->id)->sum('amount');
    }
}
