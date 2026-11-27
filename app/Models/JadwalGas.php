<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JadwalGas extends Model
{
    public const TERJADWAL = 'terjadwal';
    public const TERTUNDA = 'tertunda';
    public const TIBA = 'tiba';
    public const BATAL = 'dibatalkan';

    public const LABEL = [
        self::TERJADWAL => 'Terjadwal',
        self::TERTUNDA => 'Tertunda',
        self::TIBA => 'Sudah tiba',
        self::BATAL => 'Dibatalkan',
    ];

    protected $table = 'jadwal_gas';

    protected $fillable = ['tanggal_estimasi', 'jam_estimasi', 'perkiraan_jumlah', 'status', 'sumber_info', 'catatan'];

    protected function casts(): array
    {
        return [
            'tanggal_estimasi' => 'date:Y-m-d',
            'perkiraan_jumlah' => 'integer',
        ];
    }

    /** Jadwal yang masih ditunggu pelanggan: hari ini ke depan, belum tiba/dibatalkan. */
    public function scopeMendatang(Builder $query): Builder
    {
        return $query->whereDate('tanggal_estimasi', '>=', today())
            ->whereIn('status', [self::TERJADWAL, self::TERTUNDA])
            ->orderBy('tanggal_estimasi')
            ->orderBy('jam_estimasi');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }

    public function getJamAttribute(): ?string
    {
        return $this->jam_estimasi ? substr((string) $this->jam_estimasi, 0, 5) : null;
    }
}
