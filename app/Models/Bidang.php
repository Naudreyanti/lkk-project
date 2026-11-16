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
        return $this->hasMany(User::class);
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
}