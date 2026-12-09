<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Stasiun extends Model
{
    use SoftDeletes;

    protected $table = 'stasiuns';
    protected $primaryKey = 'id_stasiun';

    protected $fillable = [
        'nama_stasiun',
        'alamat',
        'kota',
        'latitude',
        'longitude',
        'jam_operasional',
        'status',
    ];

    public function chargers()
    {
        return $this->hasMany(Charger::class, 'id_stasiun', 'id_stasiun');
    }

    public function konektors()
    {
        return $this->hasMany(Konektor::class, 'id_stasiun', 'id_stasiun');
    }

    public function operators()
    {
        return $this->hasMany(User::class, 'stasiun_id', 'id_stasiun')
            ->where('peran', 'Operator');
    }
}