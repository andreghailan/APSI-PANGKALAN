<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jatah extends Model
{
    public const BELUM = 'belum_diambil';
    public const SEBAGIAN = 'sebagian_diambil';
    public const SELESAI = 'sudah_diambil';
    public const BATAL = 'dibatalkan';

    public const LABEL = [
        self::BELUM => 'Belum diambil',
        self::SEBAGIAN => 'Sebagian diambil',
        self::SELESAI => 'Sudah diambil',
        self::BATAL => 'Dibatalkan',
    ];

    protected $table = 'jatah';

    protected $fillable = [
        'nama_pemesan', 'telepon_pemesan', 'nama_pengambil', 'telepon_pengambil',
        'jumlah_jatah', 'sisa_jatah', 'status', 'tanggal', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'jumlah_jatah' => 'integer',
            'sisa_jatah' => 'integer',
        ];
    }

    public function penjualan(): HasMany
    {
        return $this->hasMany(Penjualan::class);
    }

    /** Jatah yang masih berjalan (belum/sebagian diambil). */
    public function scopeBerjalan(Builder $query): Builder
    {
        return $query->whereIn('status', [self::BELUM, self::SEBAGIAN]);
    }

    /** FR-09: cari per pelanggan (nama pemesan, nama pengambil, atau telepon). */
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $like = '%'.$kata.'%';
            $q->where('nama_pemesan', 'like', $like)
                ->orWhere('nama_pengambil', 'like', $like)
                ->orWhere('telepon_pemesan', 'like', $like)
                ->orWhere('telepon_pengambil', 'like', $like);
        });
    }

    public function getKodeAttribute(): string
    {
        return 'JT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function getJumlahDiambilAttribute(): int
    {
        return $this->jumlah_jatah - $this->sisa_jatah;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }

    /** Pemesan berbeda dengan pengambil -> sumber utama miskomunikasi (T-02). */
    public function getBedaOrangAttribute(): bool
    {
        return mb_strtolower(trim($this->nama_pemesan)) !== mb_strtolower(trim($this->nama_pengambil));
    }

    public function getBisaDiambilAttribute(): bool
    {
        return in_array($this->status, [self::BELUM, self::SEBAGIAN], true) && $this->sisa_jatah > 0;
    }
}
