<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokMutasi extends Model
{
    public const AWAL = 'stok_awal';
    public const PENERIMAAN = 'penerimaan';
    public const PENJUALAN = 'penjualan';
    public const KOREKSI = 'koreksi_penjualan';
    public const PEMBATALAN = 'pembatalan_penjualan';
    public const PENYESUAIAN = 'penyesuaian';

    public const LABEL = [
        self::AWAL => 'Stok awal',
        self::PENERIMAAN => 'Penerimaan gas',
        self::PENJUALAN => 'Penjualan',
        self::KOREKSI => 'Koreksi penjualan',
        self::PEMBATALAN => 'Pembatalan penjualan',
        self::PENYESUAIAN => 'Penyesuaian stok',
    ];

    protected $table = 'stok_mutasi';

    protected $fillable = ['tanggal', 'jenis', 'jumlah', 'stok_sesudah', 'keterangan', 'penjualan_id', 'user_id'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah' => 'integer',
            'stok_sesudah' => 'integer',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }
}
