<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kegiatan extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'kegiatans';

    protected $primaryKey = 'id_kegiatan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_program',
        'kode_kegiatan',
        'nama_kegiatan',
        'deskripsi',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(
            Program::class,
            'id_program',
            'id_program'
        );
    }

    public function subKegiatans(): HasMany
    {
        return $this->hasMany(
            SubKegiatan::class,
            'id_kegiatan',
            'id_kegiatan'
        );
    }

    public function indikator(): HasOne
    {
        return $this->hasOne(
            Indikator::class,
            'id_kegiatan',
            'id_kegiatan'
        );
    }
}