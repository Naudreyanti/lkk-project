<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    use HasUuids;

    protected $table = 'satuans';

    protected $primaryKey = 'id_satuan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nama_satuan',
    ];

    public function targetKinerjas(): HasMany
    {
        return $this->hasMany(
            TargetKinerja::class,
            'id_satuan',
            'id_satuan'
        );
    }
}