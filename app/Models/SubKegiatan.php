<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubKegiatan extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'sub_kegiatans';

    protected $primaryKey = 'id_sub_kegiatan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_kegiatan',
        'kode_sub_kegiatan',
        'nama_sub_kegiatan',
        'deskripsi',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(
            Kegiatan::class,
            'id_kegiatan',
            'id_kegiatan'
        );
    }

    public function indikator(): HasOne
    {
        return $this->hasOne(
            Indikator::class,
            'id_sub_kegiatan',
            'id_sub_kegiatan'
        );
    }

    public function bidangs(): BelongsToMany
    {
        return $this->belongsToMany(
            Bidang::class,
            'bidang_sub_kegiatan',
            'id_sub_kegiatan',
            'id_bidang',
            'id_sub_kegiatan',
            'id'
        )->withTimestamps();
    }
}