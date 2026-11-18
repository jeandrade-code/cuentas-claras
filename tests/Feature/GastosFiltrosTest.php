<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GastosFiltrosTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtra_gastos_por_fecha_categoria_y_busqueda()
    {
        $user = User::factory()->create();
        $cat1 = Categoria::factory()->create(['user_id' => $user->id, 'nombre' => 'Transporte']);
        $cat2 = Categoria::factory()->create(['user_id' => $user->id, 'nombre' => 'Comida']);

        Gasto::create(['user_id' => $user->id, 'categoria_id' => $cat1->id, 'monto' => 10000, 'fecha' => '2026-11-01', 'descripcion' => 'Uber al trabajo']);
        Gasto::create(['user_id' => $user->id, 'categoria_id' => $cat1->id, 'monto' => 15000, 'fecha' => '2026-11-15', 'descripcion' => 'Taxi de regreso']);
        Gasto::create(['user_id' => $user->id, 'categoria_id' => $cat2->id, 'monto' => 20000, 'fecha' => '2026-11-20', 'descripcion' => 'Almuerzo']);

        // Filtro por Fecha
        $res1 = $this->actingAs($user)->get(route('gastos.index', ['desde' => '2026-11-10']));
        $res1->assertViewHas('gastos', fn($g) => $g->total() === 2);

        // Filtro por Categoría
        $res2 = $this->actingAs($user)->get(route('gastos.index', ['categoria_id' => $cat2->id]));
        $res2->assertViewHas('gastos', fn($g) => $g->total() === 1);

        // Filtro por Texto
        $res3 = $this->actingAs($user)->get(route('gastos.index', ['q' => 'Uber']));
        $res3->assertViewHas('gastos', fn($g) => $g->total() === 1);
    }
}