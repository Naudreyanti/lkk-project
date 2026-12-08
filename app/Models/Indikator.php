<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indikator extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'indikators';

    protected $primaryKey = 'id_indikator';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_program',
        'id_kegiatan',
        'id_sub_kegiatan',
        'nama_indikator',
        'deskripsi',
        'output',
        'penanggung_jawab',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(
            Program::class,
            'id_program',
            'id_program'
        );
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(
            Kegiatan::class,
            'id_kegiatan',
            'id_kegiatan'
        );
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(
            SubKegiatan::class,
            'id_sub_kegiatan',
            'id_sub_kegiatan'
        );
    }

    public function targetKinerjas(): HasMany
    {
        return $this->hasMany(
            TargetKinerja::class,
            'id_indikator',
            'id_indikator'
        );
    }
}