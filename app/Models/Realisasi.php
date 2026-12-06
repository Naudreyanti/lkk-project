<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Realisasi extends Model
{
    use HasUuids;

    protected $table = 'realisasi';

    protected $primaryKey = 'id_realisasi';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_target_kinerja',
        'id_periode',
        'id_penginput',
        'realisasi_volume',
        'permasalahan',
        'upaya_tindak_lanjut',
    ];

    protected $casts = [
        'realisasi_volume' => 'decimal:2',
    ];

    public function targetKinerja(): BelongsTo
    {
        return $this->belongsTo(
            TargetKinerja::class,
            'id_target_kinerja',
            'id_target_kinerja'
        );
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(
            Periode::class,
            'id_periode',
            'id_periode'
        );
    }

    public function penginput(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'id_penginput',
            'id'
        )->withTrashed();
    }
}