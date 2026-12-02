{{-- Página que muestra la aplicación cuando no hay internet (la entrega el service worker desde la caché).
     Solo usa archivos guardados en la caché: nada se carga de internet --}}
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#526681">
  <title>Sin conexión | DELITEX Confecciones</title>
  <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
  <style>
    .offline-logo { width: 96px; height: 96px; margin: 0 auto 1.25rem; display: block; }
    .offline-pasos { text-align: left; color: #526681; font-size: .92rem; margin: 0 auto 1.5rem; max-width: 330px; padding-left: 1.1rem; }
    .offline-pasos li { margin-bottom: .3rem; }
  </style>
</head>
<body>
  <main class="auth-page">
    <div class="card auth-card" style="max-width: 520px;">
      <div class="auth-form text-center">
        <img class="offline-logo" src="{{ asset('images/logo-emblema.svg') }}" alt="DELITEX">
        <h1>Sin conexión</h1>
        <p class="auth-sub mb-3">No pudimos comunicarnos con el sistema. Los pedidos, pagos y ventas se guardan en el servidor, así que hace falta conexión para verlos o registrarlos.</p>
        <ul class="offline-pasos">
          <li>Revisa que la PC o el celular tenga internet o esté en la red del taller.</li>
          <li>Si el sistema corre en Laragon, verifica que esté iniciado.</li>
        </ul>
        <button type="button" class="btn btn-primary" onclick="location.reload()">Volver a intentar</button>
      </div>
    </div>
  </main>
</body>
</html>
