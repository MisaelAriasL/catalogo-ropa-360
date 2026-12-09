@php
    // Color de la marca: el tema elegido en Ajustes (si no es válido, el primero de la lista).
    $temas = config('tienda.temas');
    $tema = in_array($ajustes['tema'] ?? null, $temas, true) ? $ajustes['tema'] : $temas[0];
    $marca = $ajustes['marca'];
@endphp
<!DOCTYPE html>
<html lang="es" data-tema="{{ $tema }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Acceso tienda — {{ $marca }}</title>
  <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,700;0,900;1,900&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Anton&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/styles.css') }}">
  <link rel="stylesheet" href="{{ asset('css/temas.css') }}">
  <style>
    body { min-height: 100vh; display: grid; place-items: center; padding: 24px; animation: none; }
    .fondo { position: fixed; inset: 0; z-index: -1; pointer-events: none;
      background:
        radial-gradient(circle at 50% 35%, color-mix(in srgb, var(--m-brillo) 26%, transparent), transparent 45%),
        radial-gradient(ellipse 80% 60% at 50% 115%, color-mix(in srgb, var(--m-brillo-2) 22%, transparent), transparent 70%),
        var(--m-fondo); }
    .fondo::before { content: ''; position: absolute; inset: 0;
      background-image: linear-gradient(to right, var(--linea) 1px, transparent 1px), linear-gradient(to bottom, var(--linea) 1px, transparent 1px);
      background-size: 72px 72px;
      -webkit-mask-image: radial-gradient(ellipse 60% 55% at 50% 45%, #000 20%, transparent 75%);
              mask-image: radial-gradient(ellipse 60% 55% at 50% 45%, #000 20%, transparent 75%); }
    .tarjeta-ingreso { width: min(420px, 100%); padding: 40px 32px 32px; border-radius: 26px; text-align: center;
      background: radial-gradient(circle at 50% 0%, color-mix(in srgb, var(--m-brillo) 22%, transparent), transparent 55%), var(--m-panel);
      border: 1px solid color-mix(in srgb, var(--m-brillo) 35%, transparent);
      box-shadow: 0 0 70px color-mix(in srgb, var(--m-brillo) 22%, transparent), 0 30px 80px rgba(0,0,0,.45); }
    .tarjeta-ingreso .logo .logo-texto { font-size: 34px; color: var(--m-texto); }
    .tarjeta-ingreso .logo-simbolo { width: 16px; height: 16px; margin-top: -14px; }
    .titulo { font-family: var(--titulo); font-weight: 400; font-size: 34px; letter-spacing: .02em; margin: 22px 0 4px; }
    .sub { color: var(--m-suave); margin-bottom: 26px; }
    form { display: grid; gap: 14px; text-align: left; }
    label { display: grid; gap: 6px; }
    input { width: 100%; padding: 13px 16px; border-radius: 12px; font-size: 14px; color: var(--m-texto);
      background: color-mix(in srgb, var(--m-fondo) 60%, transparent); border: 1px solid var(--linea); }
    input:focus-visible { outline: none; border-color: var(--m-brillo); box-shadow: 0 0 0 3px color-mix(in srgb, var(--m-brillo) 25%, transparent); }
    input[aria-invalid="true"] { border-color: #ff6b6b; }
    .recordar { display: flex; align-items: center; gap: 8px; color: var(--m-suave); }
    .recordar input { width: auto; }
    form .boton { margin-top: 6px; }
    .error-ingreso { padding: 10px 14px; border-radius: 12px; text-align: left; line-height: 1.4;
      color: #ffd6d6; background: rgba(255, 80, 80, .12); border: 1px solid rgba(255, 107, 107, .45); }
    .ayuda { margin-top: 18px; color: var(--m-suave); }
    .ayuda a { color: var(--m-detalle); text-decoration: underline; text-underline-offset: 3px; }
  </style>
</head>
<body>
  <div class="fondo" aria-hidden="true"></div>
  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="simbolo" viewBox="-12 -12 24 24">
      <rect x="-2" y="-12" width="4" height="24"/><rect x="-2" y="-12" width="4" height="24" transform="rotate(45)"/>
      <rect x="-2" y="-12" width="4" height="24" transform="rotate(90)"/><rect x="-2" y="-12" width="4" height="24" transform="rotate(135)"/>
    </symbol>
  </svg>

  <main class="tarjeta-ingreso">
    @if (! empty($ajustes['logo']))
      <img src="{{ asset('storage/'.$ajustes['logo']) }}" alt="{{ $marca }}" style="display:block;margin:0 auto;max-height:64px;max-width:80%;object-fit:contain">
    @else
      <span class="logo"><span class="logo-texto">{{ $marca }}</span><svg class="logo-simbolo" aria-hidden="true"><use href="#simbolo"/></svg></span>
    @endif
    <h1 class="titulo">Acceso tienda</h1>
    <p class="sub ui">Solo para el personal de la tienda</p>

    <form method="POST" action="{{ route('ingresar') }}" novalidate>
      @csrf

      @if ($errors->any())
        <p class="error-ingreso ui" id="error-ingreso" role="alert">{{ $errors->first() }}</p>
      @endif

      <label class="ui">Usuario o correo
        <input type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus
               @if ($errors->any()) aria-invalid="true" aria-describedby="error-ingreso" @endif>
      </label>
      <label class="ui">Contraseña
        <input type="password" name="password" autocomplete="current-password" required>
      </label>
      <label class="recordar ui"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Mantener la sesión en este equipo</label>
      <button class="boton boton-negro ui" type="submit">Ingresar</button>
    </form>

    <p class="ayuda">¿Olvidaste tu contraseña?
      @if ($soporteWhatsapp)
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $soporteWhatsapp) }}?text={{ rawurlencode('Hola, olvidé mi contraseña del panel de '.$marca.'.') }}" target="_blank" rel="noopener">Escribe al administrador</a>
      @else
        Escribe al administrador.
      @endif
    </p>
  </main>
</body>
</html>
