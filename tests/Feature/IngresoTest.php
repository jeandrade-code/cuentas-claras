<?php

namespace Tests\Feature;

use App\Models\Ingreso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngresoTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_puede_registrar_un_ingreso_adicional()
    {
        $user = User::factory()->create(['rol' => 'estandar']);

        $response = $this->actingAs($user)->post(route('ingresos.store'), [
            'monto' => 500000,
            'fecha' => now()->toDateString(),
            'fuente' => 'freelance',
            'descripcion' => 'Diseño de logo',
        ]);

        $response->assertRedirect(route('panel'));
        $this->assertDatabaseHas('ingresos', [
            'user_id' => $user->id,
            'monto' => 500000,
            'descripcion' => 'Diseño de logo',
        ]);
    }

    public function test_admin_no_puede_registrar_ingreso_adicional()
    {
        $admin = User::factory()->create(['rol' => 'administrador']);

        $response = $this->actingAs($admin)->post(route('ingresos.store'), [
            'monto' => 500000,
            'fecha' => now()->toDateString(),
        ]);

        $response->assertForbidden();
    }

    public function test_usuario_no_puede_eliminar_ingreso_de_otro()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $ingreso = Ingreso::create([
            'user_id' => $user1->id,
            'monto' => 100000,
            'fecha' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user2)->delete(route('ingresos.destroy', $ingreso));

        $response->assertForbidden();
        $this->assertDatabaseHas('ingresos', ['id' => $ingreso->id]);
    }
}