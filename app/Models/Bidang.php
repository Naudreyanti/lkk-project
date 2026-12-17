<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bidang extends Model
{
    protected $fillable = [
        'nama_bidang',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(
            User::class,
            'bidang_id',
            'id'
        );
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(
            Program::class,
            'bidang_program',
            'id_bidang',
            'id_program',
            'id',
            'id_program'
        )->withTimestamps();
    }

    public function subKegiatans(): BelongsToMany
    {
        return $this->belongsToMany(
            SubKegiatan::class,
            'bidang_sub_kegiatan',
            'id_bidang',
            'id_sub_kegiatan',
            'id',
            'id_sub_kegiatan'
        )->withTimestamps();
    }

    /**
     * Relasi ke Target Kinerja yang menjadi tanggung jawab Bidang.
     */
    public function targetKinerja(): HasMany
    {
        return $this->hasMany(
            TargetKinerja::class,
            'bidang_id',
            'id'
        );
    }
}