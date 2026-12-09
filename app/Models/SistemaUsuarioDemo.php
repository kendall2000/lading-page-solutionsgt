<?php

namespace App\Models;

use App\Models\Concerns\RegistraCambios;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SistemaUsuarioDemo extends Model
{
    use RegistraCambios;

    protected $table = 'sistema_usuarios_demo';

    protected $fillable = [
        'sistema_id', 'rol', 'usuario', 'clave', 'descripcion', 'orden', 'visible',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'visible' => 'boolean',
        ];
    }

    public function sistema(): BelongsTo
    {
        return $this->belongsTo(Sistema::class);
    }
}
