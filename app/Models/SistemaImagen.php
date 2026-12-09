<?php

namespace App\Models;

use App\Models\Concerns\RegistraCambios;
use App\Support\Imagenes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SistemaImagen extends Model
{
    use RegistraCambios;

    protected $table = 'sistema_imagenes';

    public const TIPOS = [
        'sistema' => 'Sistema',
        'tienda' => 'Tienda en línea',
    ];

    protected $fillable = ['sistema_id', 'tipo', 'ruta', 'titulo', 'orden'];

    public function sistema(): BelongsTo
    {
        return $this->belongsTo(Sistema::class);
    }

    public function url(): ?string
    {
        return Imagenes::url($this->ruta);
    }
}
