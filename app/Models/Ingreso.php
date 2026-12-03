<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUsuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ingreso extends Model
{
    use HasFactory, PerteneceAUsuario;

    protected $table = 'ingresos';

    protected $fillable = [
        'user_id',
        'monto',
        'fecha',
        'descripcion',
        'fuente',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'integer',
    ];

    public const FUENTES = [
        'freelance' => 'Freelance',
        'bono'      => 'Bono',
        'regalo'    => 'Regalo',
        'venta'     => 'Venta',
        'otro'      => 'Otro',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeDelPeriodo($query, int $anio, int $mes)
    {
        return $query
            ->whereYear('fecha', $anio)
            ->whereMonth('fecha', $mes);
    }
}