<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = ['session_id', 'user_id', 'owner_key', 'varian_produk_id', 'qty'];

    protected function casts(): array
    {
        return ['qty' => 'integer'];
    }

    public static function keyForUser(int $userId): string
    {
        return 'user:'.$userId;
    }

    public static function keyForSession(string $sessionId): string
    {
        return 'session:'.$sessionId;
    }

    public function varian(): BelongsTo
    {
        return $this->belongsTo(VarianProduk::class, 'varian_produk_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
