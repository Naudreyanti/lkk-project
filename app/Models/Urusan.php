<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Urusan extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'urusans';

    protected $primaryKey = 'id_urusan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_urusan',
        'nama_urusan',
        'deskripsi',
    ];

    public function programs(): HasMany
    {
        return $this->hasMany(
            Program::class,
            'id_urusan',
            'id_urusan'
        );
    }
}