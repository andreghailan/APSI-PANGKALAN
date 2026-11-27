<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    public const AKTIF = 'aktif';
    public const BATAL = 'dibatalkan';

    protected $table = 'penjualan';

    protected $fillable = [
        'tanggal', 'nama_pembeli', 'jumlah_tabung', 'harga_satuan', 'total_harga',
        'keterangan', 'jatah_id', 'status', 'dibatalkan_pada', 'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'dibatalkan_pada' => 'datetime',
            'jumlah_tabung' => 'integer',
            'harga_satuan' => 'integer',
            'total_harga' => 'integer',
        ];
    }

    public function jatah(): BelongsTo
    {
        return $this->belongsTo(Jatah::class);
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(StokMutasi::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', self::AKTIF);
    }

    /** FR-03: pencarian nama pembeli / keterangan / kode transaksi. */
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $like = '%'.$kata.'%';
            $q->where('nama_pembeli', 'like', $like)->orWhere('keterangan', 'like', $like);

            if (preg_match('/^(?:trx-?)?0*(\d+)$/i', $kata, $m)) {
                $q->orWhere('id', (int) $m[1]);
            }
        });
    }

    public function scopeAntara(Builder $query, $dari, $sampai): Builder
    {
        return $query
            ->when($dari, fn (Builder $q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn (Builder $q) => $q->whereDate('tanggal', '<=', $sampai));
    }

    public function getKodeAttribute(): string
    {
        return 'TRX-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getDibatalkanAttribute(): bool
    {
        return $this->status === self::BATAL;
    }
}
