<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TargetKinerja extends Model
{
    use HasUuids;

    protected $table = 'target_kinerja';

    protected $primaryKey = 'id_target_kinerja';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_indikator',
        'id_satuan',
        'tahun',
        'kode_rekening',
        'target_volume',
        'target_anggaran',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'target_volume' => 'decimal:2',
            'target_anggaran' => 'decimal:2',
        ];
    }

    /**
     * Relasi ke Indikator.
     */
    public function indikator(): BelongsTo
    {
        return $this->belongsTo(
            Indikator::class,
            'id_indikator',
            'id_indikator'
        );
    }

    /**
     * Relasi ke Master Satuan.
     */
    public function satuan(): BelongsTo
    {
        return $this->belongsTo(
            Satuan::class,
            'id_satuan',
            'id_satuan'
        );
    }

    /**
     * Satu Target Kinerja dapat memiliki banyak Realisasi
     * untuk periode yang berbeda.
     */
    public function realisasi(): HasMany
    {
        return $this->hasMany(
            Realisasi::class,
            'id_target_kinerja',
            'id_target_kinerja'
        );
    }
}