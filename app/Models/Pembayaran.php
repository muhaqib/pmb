<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $fillable = [
        'user_id',
        'jenis_pembayaran',
        'jumlah',
        'bukti_path',
        'status',
        'keterangan'
    ];

    public function scopeForPeriod(Builder $query, int $year): Builder
    {
        return $query->whereHas('user.pendaftaran', fn (Builder $registration) => $registration->forPeriod($year));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
