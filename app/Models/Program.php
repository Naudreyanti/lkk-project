<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Program extends Model
{
    use HasUuids;

    protected $table = 'programs';

    protected $primaryKey = 'id_program';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_urusan',
        'kode_program',
        'nama_program',
        'deskripsi',
    ];

    public function urusan(): BelongsTo
    {
        return $this->belongsTo(
            Urusan::class,
            'id_urusan',
            'id_urusan'
        );
    }

    public function bidangs(): BelongsToMany
    {
        return $this->belongsToMany(
            Bidang::class,
            'bidang_program',
            'id_program',
            'id_bidang',
            'id_program',
            'id'
        )->withTimestamps();
    }

    public function kegiatans(): HasMany
    {
        return $this->hasMany(
            Kegiatan::class,
            'id_program',
            'id_program'
        );
    }

    public function indikator(): HasOne
    {
        return $this->hasOne(
            Indikator::class,
            'id_program',
            'id_program'
        );
    }
}