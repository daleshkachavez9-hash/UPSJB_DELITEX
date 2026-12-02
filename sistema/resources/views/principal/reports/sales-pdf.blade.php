<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reporte de ventas - DELITEX</title>
  {{-- DomPDF solo entiende CSS sencillo: tablas, colores y posiciones fijas (sin flex ni grid) --}}
  <style>
    @page { margin: 115px 36px 60px 36px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #3A4659; }

    header { position: fixed; top: -95px; left: 0; right: 0; height: 75px; border-bottom: 3px solid #9BBDE0; }
    header .logo { position: absolute; top: 4px; left: 0; width: 58px; height: 58px; }
    header .marca { position: absolute; top: 10px; left: 70px; }
    header .nombre { font-size: 20px; font-weight: bold; color: #2B3A52; letter-spacing: 2px; }
    header .lema { font-size: 9px; color: #526681; }
    header .generado { position: absolute; top: 12px; right: 0; text-align: right; font-size: 9px; color: #526681; }

    footer { position: fixed; bottom: -42px; left: 0; right: 0; height: 24px; border-top: 1px solid #DCD6CC; padding-top: 6px; font-size: 8.5px; color: #526681; }
    footer .pagina { position: absolute; right: 0; top: 6px; }
    footer .pagina:after { content: counter(page); }

    h1 { font-size: 15px; color: #2B3A52; margin: 0 0 2px 0; }
    .periodo { color: #526681; margin-bottom: 12px; }

    .filtros { width: 100%; border-collapse: collapse; margin-bottom: 14px; background: #F8F5F0; }
    .filtros td { padding: 5px 8px; width: 25%; }
    .filtros .etiqueta { display: block; font-size: 8px; color: #526681; text-transform: uppercase; }
    .filtros .valor { font-weight: bold; color: #2B3A52; }

    .resumen { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
    .resumen td { width: 25%; padding: 0 4px; vertical-align: top; }
    .resumen td:first-child { padding-left: 0; }
    .resumen td:last-child { padding-right: 0; }
    .resumen .caja { padding: 8px 10px; border-radius: 6px; }
    .resumen .titulo { font-size: 8px; text-transform: uppercase; letter-spacing: .5px; }
    .resumen .monto { font-size: 14px; font-weight: bold; color: #2B3A52; margin-top: 2px; }
    .resumen .nota { font-size: 8px; color: #526681; }
    .rosa { background: #F3DDE1; } .rosa .titulo { color: #8F3A4D; }
    .lavanda { background: #E8E0F4; } .lavanda .titulo { color: #5A4682; }
    .azul { background: #DCE8F5; } .azul .titulo { color: #24476E; }
    .salvia { background: #DDEDE5; } .salvia .titulo { color: #2E6A4E; }

    .detalle { width: 100%; border-collapse: collapse; }
    .detalle th { background: #2B3A52; color: #fff; padding: 6px 5px; font-size: 8.5px; text-transform: uppercase; text-align: left; }
    .detalle td { padding: 5px; border-bottom: 1px solid #EEE8DF; vertical-align: top; }
    .detalle tbody tr:nth-child(even) td { background: #FBF9F6; }
    .detalle tfoot td { font-weight: bold; color: #2B3A52; border-top: 2px solid #2B3A52; border-bottom: none; background: #E8E0F4; }
    .detalle .doc { display: block; font-size: 8px; color: #526681; }
    .etiqueta-tipo { font-size: 8px; padding: 1px 5px; border-radius: 6px; }
    .tipo-pedido { background: #DCE8F5; color: #24476E; }
    .tipo-directa { background: #F3DDE1; color: #8F3A4D; }
    .der { text-align: right; } .detalle th.der { text-align: right; }
    .cen { text-align: center; } .detalle th.cen { text-align: center; }
    .vacio { text-align: center; color: #526681; padding: 18px; }
  </style>
</head>
<body>
  <header>
    {{-- El logo va incrustado (base64). DomPDF no dibuja degradados de SVG (salen negros),
         por eso aquí se cambian por un color sólido de la misma paleta --}}
    @php
      $logo = str_replace(
          ['url(#dxAro)', 'url(#dxPolo)', 'url(#dxHilo)'],
          ['#B9CDE6', '#9BBDE0', '#E2BC74'],
          file_get_contents(public_path('images/logo-emblema.svg'))
      );
    @endphp
    <img class="logo" src="data:image/svg+xml;base64,{{ base64_encode($logo) }}" alt="DELITEX">
    <div class="marca">
      <div class="nombre">DELITEX</div>
      <div class="lema">Confecciones deportivas</div>
    </div>
    <div class="generado">
      Generado el {{ now()->format('d/m/Y H:i') }}<br>
      por {{ auth()->user()->name }}
    </div>
  </header>

  <footer>
    DELITEX Confecciones deportivas · Reporte de ventas
    <span class="pagina">Página </span>
  </footer>

  <h1>Reporte de ventas</h1>
  <div class="periodo">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</div>

  {{-- Filtros con los que se generó el reporte --}}
  <table class="filtros">
    <tr>
      @foreach ($filtros as $nombre => $valor)
        <td><span class="etiqueta">{{ $nombre }}</span><span class="valor">{{ $valor }}</span></td>
      @endforeach
    </tr>
  </table>

  <table class="resumen">
    <tr>
      <td><div class="caja rosa">
        <div class="titulo">Total vendido</div>
        <div class="monto">S/ {{ number_format($resumen['total'], 2) }}</div>
        <div class="nota">IGV incluido</div>
      </div></td>
      <td><div class="caja lavanda">
        <div class="titulo">Ventas</div>
        <div class="monto">{{ $resumen['cantidad'] }}</div>
        <div class="nota">Promedio S/ {{ number_format($resumen['cantidad'] ? $resumen['total'] / $resumen['cantidad'] : 0, 2) }}</div>
      </div></td>
      <td><div class="caja azul">
        <div class="titulo">De pedidos</div>
        <div class="monto">S/ {{ number_format($resumen['pedidos'], 2) }}</div>
        <div class="nota">Directas: S/ {{ number_format($resumen['directas'], 2) }}</div>
      </div></td>
      <td><div class="caja salvia">
        <div class="titulo">IGV (18 %)</div>
        <div class="monto">S/ {{ number_format($resumen['igv'], 2) }}</div>
        <div class="nota">Base: S/ {{ number_format($resumen['total'] - $resumen['igv'], 2) }}</div>
      </div></td>
    </tr>
  </table>

  <table class="detalle">
    <thead>
      <tr>
        <th class="cen">N°</th>
        <th>Fecha</th>
        <th>Cliente</th>
        <th>Vendedor</th>
        <th>Tipo</th>
        <th class="der">IGV</th>
        <th class="der">Total</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($ventas as $venta)
        <tr>
          <td class="cen">{{ $loop->iteration }}</td>
          <td>{{ $venta->date->format('d/m/Y H:i') }}</td>
          <td>{{ $venta->customer->name }}<span class="doc">{{ $venta->customer->documento() }}</span></td>
          <td>{{ $venta->user->name }}</td>
          <td>
            @if ($venta->order)
              <span class="etiqueta-tipo tipo-pedido">Pedido N° {{ str_pad($venta->order->id, 6, '0', STR_PAD_LEFT) }}</span>
            @else
              <span class="etiqueta-tipo tipo-directa">Venta directa</span>
            @endif
          </td>
          <td class="der">S/ {{ number_format($venta->igv, 2) }}</td>
          <td class="der">S/ {{ number_format($venta->total, 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="7" class="vacio">No se encontraron ventas con estos filtros.</td>
        </tr>
      @endforelse
    </tbody>
    @if ($ventas->isNotEmpty())
      <tfoot>
        <tr>
          <td colspan="5" class="der">Totales</td>
          <td class="der">S/ {{ number_format($resumen['igv'], 2) }}</td>
          <td class="der">S/ {{ number_format($resumen['total'], 2) }}</td>
        </tr>
      </tfoot>
    @endif
  </table>
</body>
</html>
