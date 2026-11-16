<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periode extends Model
{
    use HasUuids;

    protected $table = 'periodes';

    protected $primaryKey = 'id_periode';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'tahun',
        'bulan',
        'nama_periode',
        'status',
        'opened_at',
        'locked_at',
        'locked_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'opened_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function pengunci(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by', 'id');
    }

    public function realisasi(): HasMany
    {
        return $this->hasMany(Realisasi::class, 'id_periode', 'id_periode');
    }
}