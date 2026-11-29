<?php

declare(strict_types=1);

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AdministradorModel extends Model
{
    protected $table = 'administradores';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'nombre_completo',
    ];

    protected $casts = [
        'id' => 'integer',
        'usuario_id' => 'integer',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}