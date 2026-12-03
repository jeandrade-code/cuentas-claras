<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Los tres correos comparten el mismo diseño (logo, tarjeta, hero, footer y modo oscuro).
 * Renderizarlos de verdad detecta errores de Blade o de variables faltantes que
 * Notification::fake() no ve.
 */
class CorreosTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_tres_correos_se_renderizan_con_el_mismo_diseno(): void
    {
        $usuarios = [
            User::factory()->create(['nombre' => 'Ana']),
            User::factory()->familiar()->create(['nombre' => 'Beto']),
            User::factory()->administrador()->create(['nombre' => 'Admin']),
        ];

        foreach ($usuarios as $usuario) {
            $alerta = Mail::render('emails.alerta-seguridad', [
                'evento' => 'login.new_ip',
                'detalles' => ['fecha' => '2026-11-20 10:00', 'ip' => '1.2.3.4', 'user_agent' => 'Navegador'],
                'nombre' => $usuario->nombre,
                'rol' => $usuario->rol,
            ]);

            $cambio = Mail::render('emails.confirmar-cambio-correo', [
                'usuario' => $usuario,
                'nuevoCorreo' => 'nuevo@correo.com',
                'expiraEn' => '1 hora',
                'url' => 'https://cuentasclaras.test/confirmar',
            ]);

            $reset = Mail::render('emails.restablecer-contrasena', [
                'usuario' => $usuario,
                'correo' => $usuario->email,
                'expiraEn' => '30 minutos',
                'url' => 'https://cuentasclaras.test/restablecer',
            ]);

            foreach (['alerta' => $alerta, 'cambio' => $cambio, 'reset' => $reset] as $nombre => $html) {
                $this->assertStringContainsString('email-card', $html, "Falta la tarjeta en {$nombre}");
                $this->assertStringContainsString('logo-claro', $html, "Falta el logo claro en {$nombre}");
                $this->assertStringContainsString('logo-oscuro', $html, "Falta el logo oscuro en {$nombre}");
                $this->assertStringContainsString('email-footer', $html, "Falta el footer en {$nombre}");
                $this->assertStringContainsString('prefers-color-scheme', $html, "Falta el modo oscuro en {$nombre}");
                $this->assertStringNotContainsString('material-symbols', $html, "Quedó el diseño viejo en {$nombre}");
            }

            $this->assertStringContainsString('Nuevo inicio de sesión', $alerta);
        }
    }
}
