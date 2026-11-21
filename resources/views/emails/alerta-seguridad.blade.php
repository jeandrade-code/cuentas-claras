@php
    // =====================================================================
    // 1. COLORES SEGÚN EL ROL (alineado con theme.css bloque 10)
    // =====================================================================
    $rol        = $rol ?? 'estandar';
    $isFamiliar = $rol === 'familiar';
    $isAdmin    = $rol === 'administrador';

    // Claro
    $colorMarca = '#059669';
    $iconBg     = '#059669';
    $iconBgSoft = '#a7f3d0';
    $iconFg     = '#ffffff';
    $textMain   = '#0f172a';
    $textAccent = '#059669';
    $textMuted  = '#64748b';

    // Oscuro
    $colorMarcaDark = '#6eddb2';
    $iconBgSoftDark = '#103127';

    if ($isFamiliar) {
        $colorMarca     = '#4648d4';
        $iconBg         = '#4648d4';
        $iconBgSoft     = '#c0c1ff';
        $textAccent     = '#4648d4';

        $colorMarcaDark = '#c1c2ff';
        $iconBgSoftDark = '#232370';
    } elseif ($isAdmin) {
        $colorMarca     = '#2563eb';
        $iconBg         = '#2563eb';
        $iconBgSoft     = '#bfdbfe';
        $textAccent     = '#2563eb';

        $colorMarcaDark = '#93b4ff';
        $iconBgSoftDark = '#1e3a8a';
    }

    // =====================================================================
    // 2. CONTENIDO SEGÚN EL EVENTO
    // =====================================================================
    $config = [
        'password.changed' => [
            'titulo'  => 'Tu contraseña fue cambiada',
            'mensaje' => 'La contraseña de tu cuenta de Cuentas Claras se cambió correctamente. Si fuiste tú, no necesitas hacer nada.',
        ],
        'email.changed' => [
            'titulo'  => 'Tu correo cambió',
            'mensaje' => 'El correo asociado a tu cuenta de Cuentas Claras se actualizó. Este aviso llega a tu correo ANTERIOR como medida de seguridad.',
        ],
        'account.suspended' => [
            'titulo'  => 'Tu cuenta fue suspendida',
            'mensaje' => 'Un administrador suspendió tu cuenta de Cuentas Claras. No podrás iniciar sesión hasta que se reactive.',
        ],
        'login.new_ip' => [
            'titulo'  => 'Nuevo inicio de sesión',
            'mensaje' => 'Detectamos un inicio de sesión desde una IP nueva en tu cuenta de Cuentas Claras.',
        ],
        'login.blocked' => [
            'titulo'  => 'Intentos de inicio de sesión bloqueados',
            'mensaje' => 'Detectamos varios intentos fallidos de inicio de sesión en tu cuenta. Por seguridad, el acceso quedó bloqueado temporalmente.',
        ],
    ];
    $info = $config[$evento] ?? [
        'titulo'  => 'Alerta de seguridad',
        'mensaje' => 'Ocurrió un evento de seguridad en tu cuenta de Cuentas Claras.',
    ];

    $etiquetas = [
        'fecha'        => 'Fecha',
        'ip'           => 'Dirección IP',
        'user_agent'   => 'Navegador',
        'correo_nuevo' => 'Nuevo correo',
        'intentos'     => 'Intentos fallidos',
    ];

    $filas = collect($detalles ?? [])
        ->filter(fn ($valor) => ! is_null($valor) && $valor !== '')
        ->map(fn ($valor, $clave) => [
            'etiqueta' => $etiquetas[$clave] ?? ucfirst(str_replace('_', ' ', $clave)),
            'valor'    => $valor,
        ])
        ->values();

    $preheader = $info['mensaje'];
    $url       = route('login');

    // =====================================================================
    // 3. LOGO (mismo que los demás correos)
    // =====================================================================
    $svgTemplate = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 48" fill="none">
        <rect x="2" y="6" width="36" height="36" rx="10" fill="%s"/>
        <path d="M12 24C12 18.4772 16.4772 14 22 14C25.5 14 28.5 15.8 30.2 18.5" stroke="%s" stroke-width="3" stroke-linecap="round"/>
        <path d="M28 24C28 29.5228 23.5228 34 18 34C14.5 34 11.5 32.2 9.8 29.5" stroke="%s" stroke-width="3" stroke-linecap="round"/>
        <circle cx="20" cy="24" r="3" fill="%s"/>
        <text x="48" y="27" font-family="Helvetica, Arial, sans-serif" font-size="19" font-weight="700" fill="%s">Cuentas<tspan fill="%s">Claras</tspan></text>
        <text x="48" y="38" font-family="Helvetica, Arial, sans-serif" font-size="9" font-weight="600" fill="%s" letter-spacing="1">FINANZAS PERSONALES</text>
    </svg>';

    $svgClaro = sprintf($svgTemplate, $iconBg, $iconFg, $iconBgSoft, $iconFg, $textMain, $textAccent, $textMuted);
    $logoClaroUrl = $message->embedData($svgClaro, 'logo-claro.svg', 'image/svg+xml');

    $textMainDark  = '#e3e6ea';
    $textMutedDark = '#b8bfc7';
    $svgOscuro = sprintf($svgTemplate, $iconBg, $iconFg, $iconBgSoft, $iconFg, $textMainDark, $colorMarcaDark, $textMutedDark);
    $logoOscuroUrl = $message->embedData($svgOscuro, 'logo-oscuro.svg', 'image/svg+xml');

    // =====================================================================
    // 4. HERO: escudo con check (alerta de seguridad), 56x56
    // =====================================================================
    $heroTemplate = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 56 56" fill="none">
        <rect width="56" height="56" rx="14" fill="%s"/>
        <path d="M28 12 L41 17 V27 C41 35 35 41 28 44 C21 41 15 35 15 27 V17 Z" fill="none" stroke="%s" stroke-width="2" stroke-linejoin="round"/>
        <path d="M22 28 L26.5 32.5 L34.5 24" stroke="%s" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>';

    $heroClaroSvg  = sprintf($heroTemplate, $iconBgSoft, $iconBg, $iconBg);
    $heroClaroUrl  = $message->embedData($heroClaroSvg, 'hero-claro.svg', 'image/svg+xml');

    $heroOscuroSvg = sprintf($heroTemplate, $iconBgSoftDark, $colorMarcaDark, $colorMarcaDark);
    $heroOscuroUrl = $message->embedData($heroOscuroSvg, 'hero-oscuro.svg', 'image/svg+xml');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $info['titulo'] }} — Cuentas Claras</title>
    <style>
        @media (prefers-color-scheme: dark) {
            .email-body          { background-color: #0f1216 !important; }
            .email-card          { background-color: #14181d !important; border-color: #24292f !important; }
            .email-text-main     { color: #e3e6ea !important; }
            .email-text-muted    { color: #b8bfc7 !important; }
            .email-footer        { background-color: #0a0d10 !important; border-color: #24292f !important; }
            .email-divider       { border-color: #24292f !important; }
            .email-highlight     { background-color: #181d23 !important; border-color: #24292f !important; }
            .email-fallback      { background-color: #0a0d10 !important; border-color: #343b42 !important; }
            .email-fallback-text { color: #b8bfc7 !important; }
            .email-fallback-link { color: {{ $colorMarcaDark }} !important; }

            .logo-claro { display: none !important; }
            .logo-oscuro { display: block !important; }
            .hero-claro { display: none !important; }
            .hero-oscuro { display: block !important; }
        }
    </style>
</head>
<body class="email-body" style="margin:0; padding:0; background-color:#f8f9ff; font-family:'Helvetica Neue',Helvetica,Arial,sans-serif; -webkit-font-smoothing:antialiased;">

    {{-- Preheader --}}
    <div style="display:none; font-size:1px; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden; mso-hide:all;">
        {{ $preheader }}
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:transparent; padding:40px 20px;">
        <tr>
            <td align="center">
                <table class="email-card" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="max-width:600px; background-color:#ffffff; border-radius:20px; overflow:hidden;
                              box-shadow:0 8px 24px rgba(15,23,42,0.08); border:1px solid #e2e8f0;">

                    {{-- Barra superior de marca --}}
                    <tr>
                        <td style="height:6px; background-color:{{ $colorMarca }}; line-height:6px; font-size:1px;">&nbsp;</td>
                    </tr>

                    {{-- Logo --}}
                    <tr>
                        <td align="center" style="padding:32px 20px 24px 20px;">
                            <img src="{{ $logoClaroUrl }}" alt="Cuentas Claras" class="logo-claro"
                                 style="height:48px; width:auto; display:block; margin:0 auto;">
                            <img src="{{ $logoOscuroUrl }}" alt="Cuentas Claras" class="logo-oscuro"
                                 style="height:48px; width:auto; display:none; margin:0 auto;">
                        </td>
                    </tr>

                    {{-- Contenido --}}
                    <tr>
                        <td style="padding:0 40px 32px 40px;">

                            {{-- Hero --}}
                            <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 20px auto;">
                                <tr>
                                    <td align="center">
                                        <img src="{{ $heroClaroUrl }}" alt="" class="hero-claro" width="56" height="56"
                                             style="display:block; width:56px; height:56px; margin:0 auto;">
                                        <img src="{{ $heroOscuroUrl }}" alt="" class="hero-oscuro" width="56" height="56"
                                             style="display:none; width:56px; height:56px; margin:0 auto;">
                                    </td>
                                </tr>
                            </table>

                            {{-- Título --}}
                            <h1 class="email-text-main"
                                style="margin:0 0 12px 0; font-size:24px; font-weight:700; line-height:1.3;
                                       color:{{ $textMain }}; text-align:center; letter-spacing:-0.01em;">
                                {{ $info['titulo'] }}
                            </h1>

                            {{-- Saludo y mensaje --}}
                            <p class="email-text-main"
                               style="margin:0 0 24px 0; font-size:15px; line-height:1.6; color:#3d4a42; text-align:center;">
                                @if(!empty($nombre))
                                    Hola, <strong style="color:{{ $textMain }};">{{ $nombre }}</strong>.
                                @else
                                    Hola.
                                @endif
                                {{ $info['mensaje'] }}
                            </p>

                            {{-- Detalles del evento --}}
                            @if($filas->isNotEmpty())
                                <table class="email-highlight" cellpadding="0" cellspacing="0" border="0" width="100%"
                                       style="background-color:#f8f9ff; border:1px solid #e2e8f0; border-radius:12px; margin:0 0 28px 0;">
                                    @foreach($filas as $fila)
                                        <tr>
                                            <td class="email-divider" width="42%"
                                                style="padding:12px 20px; font-size:11px; font-weight:600; letter-spacing:0.5px;
                                                       text-transform:uppercase; color:{{ $textMuted }}; vertical-align:top;
                                                       border-top:{{ $loop->first ? '0' : '1px solid #e2e8f0' }};">
                                                {{ $fila['etiqueta'] }}
                                            </td>
                                            <td class="email-text-main"
                                                style="padding:12px 20px; font-size:14px; font-weight:600; color:{{ $textMain }};
                                                       word-break:break-all; text-align:right; vertical-align:top;
                                                       border-top:{{ $loop->first ? '0' : '1px solid #e2e8f0' }};">
                                                {{ $fila['valor'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            {{-- CTA --}}
                            <table cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 12px auto;">
                                <tr>
                                    <td align="center" style="border-radius:10px; background-color:{{ $colorMarca }};">
                                        <a href="{{ $url }}"
                                           style="display:inline-block; padding:14px 36px; background-color:{{ $colorMarca }};
                                                  color:#ffffff; text-decoration:none; border-radius:10px; font-weight:600;
                                                  font-size:16px; font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;
                                                  box-shadow:0 4px 12px -2px rgba(0,0,0,0.15);">
                                            Ir a Cuentas Claras
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p class="email-text-muted"
                               style="margin:0 0 28px 0; font-size:13px; color:{{ $textMuted }}; text-align:center;">
                                Revisa tu cuenta y tus accesos recientes desde Ajustes → Perfil.
                            </p>

                            {{-- Fallback --}}
                            <table class="email-fallback" cellpadding="0" cellspacing="0" border="0" width="100%"
                                   style="background-color:#f8f9ff; border:1px dashed #cbd5e1; border-radius:10px; margin:0 0 24px 0;">
                                <tr>
                                    <td style="padding:14px 18px;">
                                        <p class="email-fallback-text"
                                           style="margin:0 0 6px 0; font-size:12px; color:{{ $textMuted }};">
                                            Si el botón no funciona, copia y pega este enlace en tu navegador:
                                        </p>
                                        <p class="email-fallback-link"
                                           style="margin:0; font-size:12px; line-height:1.5; word-break:break-all;
                                                  color:{{ $colorMarca }}; font-weight:500;">
                                            {{ $url }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            {{-- Divisor --}}
                            <table cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 20px 0;">
                                <tr>
                                    <td class="email-divider" style="border-top:1px solid #e2e8f0; font-size:1px; line-height:1px;">&nbsp;</td>
                                </tr>
                            </table>

                            {{-- Nota de seguridad --}}
                            <p class="email-text-muted"
                               style="margin:0; font-size:13px; line-height:1.6; color:{{ $textMuted }}; text-align:center;">
                                <strong style="color:#3d4a42;">¿No reconoces esta actividad?</strong>
                                Cambia tu contraseña de inmediato y revisa los accesos recientes desde Ajustes → Perfil.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="email-footer" align="center"
                            style="padding:24px 40px; background-color:#f8f9ff; border-top:1px solid #e2e8f0;
                                   color:{{ $textMuted }}; font-size:12px;">
                            <p class="email-text-muted" style="margin:0 0 6px 0; font-size:12px;">
                                Este es un correo automático, por favor no respondas.
                            </p>
                            <p class="email-text-muted" style="margin:0; font-size:12px;">
                                &copy; {{ date('Y') }} Cuentas Claras. Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>
                </table>

                {{-- Nota legal fuera de la tarjeta --}}
                <p class="email-text-muted"
                   style="margin:20px auto 0 auto; max-width:500px; font-size:11px; line-height:1.5;
                          color:#94a3b8; text-align:center;">
                    Recibes este correo porque ocurrió un evento de seguridad en tu cuenta de Cuentas Claras.
                    Si no reconoces esta actividad, protege tu cuenta de inmediato.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
