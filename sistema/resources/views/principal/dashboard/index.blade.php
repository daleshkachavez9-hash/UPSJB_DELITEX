@extends('template.administrador')

@section('title', 'Dashboard')
@section('name_section', 'Dashboard')
@section('description', 'Resumen de pedidos, producción, inventario y ventas del negocio.')
@section('item_section', 'Inicio')
@section('section', 'Dashboard')
@section('module', 'Principal')

@section('content')
{{-- Resumen con datos reales de la base de datos --}}
<div class="row g-3 mb-4">
  @can('modulo', 'seguimiento')
    <div class="col-12 col-sm-6 col-xl-3">
      <a href="{{ route('orders.index') }}" class="card stat-card text-decoration-none">
        <div class="card-body">
          <span class="stat-icon soft-lavanda"><i class="bi bi-clipboard-check"></i></span>
          <div>
            <div class="stat-value">{{ $resumen['pedidos'] }}</div>
            <div class="stat-label">Pedidos activos</div>
            <div class="stat-foot text-muted">{{ $resumen['listos'] }} listos para entregar</div>
          </div>
        </div>
      </a>
    </div>
  @endcan
  @can('modulo', 'produccion')
    <div class="col-12 col-sm-6 col-xl-3">
      <a href="{{ route('productions.index') }}" class="card stat-card text-decoration-none">
        <div class="card-body">
          <span class="stat-icon soft-azul"><i class="bi bi-scissors"></i></span>
          <div>
            <div class="stat-value">{{ $resumen['produccion'] }}</div>
            <div class="stat-label">Trabajos en producción</div>
            <div class="stat-foot text-muted">{{ $resumen['porIniciar'] }} por iniciar</div>
          </div>
        </div>
      </a>
    </div>
  @endcan
  @can('modulo', 'inventario')
    <div class="col-12 col-sm-6 col-xl-3">
      <a href="{{ route('inventories.index', ['alerts' => 1]) }}" class="card stat-card text-decoration-none">
        <div class="card-body">
          <span class="stat-icon soft-amarillo"><i class="bi bi-box-seam"></i></span>
          <div>
            <div class="stat-value">{{ $resumen['stockBajo'] }}</div>
            <div class="stat-label">Productos con stock bajo</div>
            <div class="stat-foot {{ $resumen['stockBajo'] ? 'text-danger' : 'text-muted' }}">{{ $resumen['stockBajo'] ? 'Revisar alertas de stock' : 'Todo en orden' }}</div>
          </div>
        </div>
      </a>
    </div>
  @endcan
  @can('modulo', 'pagos')
    <div class="col-12 col-sm-6 col-xl-3">
      <a href="{{ route('payments.index') }}" class="card stat-card text-decoration-none">
        <div class="card-body">
          <span class="stat-icon soft-rosa"><i class="bi bi-cash-coin"></i></span>
          <div>
            <div class="stat-value">S/ {{ number_format($resumen['porCobrar'], 2) }}</div>
            <div class="stat-label">Saldo por cobrar</div>
            <div class="stat-foot text-muted">De pedidos no entregados</div>
          </div>
        </div>
      </a>
    </div>
  @endcan
</div>

{{-- Gráficos (Chart.js): cada uno responde una pregunta del negocio y solo se muestra si el rol tiene ese módulo --}}
@php
  $conVentas = $graficos['ventas'] !== null;
  $hayGraficos = collect($graficos)->filter()->isNotEmpty();
@endphp
@if ($hayGraficos)
  <div class="section-bar">
    <h3>¿Cómo va el negocio?</h3>
  </div>
  <div class="row g-3 mb-4">
    @if ($graficos['ventas'])
      <div class="col-12 col-xl-8">
        <div class="card chart-card">
          <div class="card-body">
            <div class="chart-head">
              <span class="chart-icon soft-rosa"><i class="bi bi-graph-up-arrow"></i></span>
              <div>
                <h4 class="chart-title">Ventas de los últimos 7 días</h4>
                <p class="chart-sub">¿Cómo van las ventas esta semana?</p>
              </div>
              <div class="chart-kpis">
                <div>
                  <div class="chart-kpi-value">S/ {{ number_format($graficos['ventas']['hoy'], 2) }}</div>
                  <div class="chart-kpi-label">Hoy</div>
                </div>
                <div>
                  <div class="chart-kpi-value">S/ {{ number_format($graficos['ventas']['semana'], 2) }}</div>
                  <div class="chart-kpi-label">En la semana</div>
                </div>
              </div>
            </div>
            <div class="chart-box chart-box-lg">
              <canvas id="graficoVentas" aria-label="Total vendido por día en los últimos 7 días" role="img"></canvas>
            </div>
          </div>
        </div>
      </div>
    @endif

    @if ($graficos['pedidos'])
      <div class="col-12 {{ $conVentas ? 'col-xl-4' : 'col-lg-6 col-xl-4' }}">
        <div class="card chart-card">
          <div class="card-body">
            <div class="chart-head">
              <span class="chart-icon soft-azul"><i class="bi bi-clipboard-check"></i></span>
              <div>
                <h4 class="chart-title">Pedidos por etapa</h4>
                <p class="chart-sub">¿En qué etapa están los pedidos?</p>
              </div>
            </div>
            @if ($graficos['pedidos']['total'])
              <div class="chart-box chart-box-dona">
                <canvas id="graficoPedidos" aria-label="Cantidad de pedidos por etapa" role="img"></canvas>
                <div class="chart-centro">
                  <span class="chart-centro-valor">{{ $graficos['pedidos']['total'] }}</span>
                  <span class="chart-centro-texto">{{ $graficos['pedidos']['total'] === 1 ? 'pedido' : 'pedidos' }}</span>
                </div>
              </div>
              <ul class="chart-leyenda" id="leyendaPedidos"></ul>
            @else
              <div class="chart-vacio">
                <i class="bi bi-clipboard"></i>
                <span>Todavía no hay pedidos registrados.</span>
              </div>
            @endif
          </div>
        </div>
      </div>
    @endif

    @if ($graficos['prendas'])
      <div class="col-12 {{ $conVentas ? 'col-lg-6' : 'col-lg-6 col-xl-4' }}">
        <div class="card chart-card">
          <div class="card-body">
            <div class="chart-head">
              <span class="chart-icon soft-lavanda"><i class="bi bi-trophy"></i></span>
              <div>
                <h4 class="chart-title">Prendas más pedidas</h4>
                <p class="chart-sub">¿Qué prendas nos piden más? (unidades)</p>
              </div>
            </div>
            @if (count($graficos['prendas']['data']))
              <div class="chart-box">
                <canvas id="graficoPrendas" aria-label="Unidades pedidas por tipo de prenda" role="img"></canvas>
              </div>
            @else
              <div class="chart-vacio">
                <i class="bi bi-bag"></i>
                <span>Aún no hay prendas en los pedidos.</span>
              </div>
            @endif
          </div>
        </div>
      </div>
    @endif

    @if ($graficos['produccion'])
      <div class="col-12 {{ $conVentas ? 'col-lg-6' : 'col-xl-4' }}">
        <div class="card chart-card">
          <div class="card-body">
            <div class="chart-head">
              <span class="chart-icon soft-amarillo"><i class="bi bi-scissors"></i></span>
              <div>
                <h4 class="chart-title">Trabajos en el taller</h4>
                <p class="chart-sub">¿En qué etapa se acumula el trabajo?</p>
              </div>
            </div>
            @if ($graficos['produccion']['total'])
              <div class="chart-box">
                <canvas id="graficoProduccion" aria-label="Trabajos en proceso por etapa de producción" role="img"></canvas>
              </div>
            @else
              <div class="chart-vacio">
                <i class="bi bi-cup-hot"></i>
                <span>No hay trabajos en proceso en este momento.</span>
              </div>
            @endif
          </div>
        </div>
      </div>
    @endif
  </div>
@endif
@endsection

@if ($hayGraficos)
@push('scripts')
{{-- Chart.js está dentro del proyecto (public/js), así funciona sin internet --}}
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
{{-- Colores y estilo común de los gráficos de DELITEX --}}
<script src="{{ asset('js/graficos.js') }}"></script>
<script>
  @if ($graficos['ventas'])
    // Líneas: la tendencia de las ventas en el tiempo
    (() => {
      const lienzo = document.getElementById('graficoVentas');
      const relleno = lienzo.getContext('2d').createLinearGradient(0, 0, 0, lienzo.parentElement.clientHeight);
      relleno.addColorStop(0, 'rgba(155, 189, 224, 0.55)');
      relleno.addColorStop(1, 'rgba(155, 189, 224, 0)');

      new Chart(lienzo, {
        type: 'line',
        data: {
          labels: @json($graficos['ventas']['labels']),
          datasets: [{
            label: 'Vendido',
            data: @json($graficos['ventas']['data']),
            borderColor: colores.azulFuerte,
            backgroundColor: relleno,
            borderWidth: 3,
            fill: true,
            // monotone: la curva es suave pero nunca baja de 0
            cubicInterpolationMode: 'monotone',
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#fff',
            pointBorderColor: colores.azulFuerte,
            pointBorderWidth: 2,
          }],
        },
        options: {
          interaction: { mode: 'index', intersect: false },
          scales: {
            x: ejeEtiquetas,
            y: ejeValores({ callback: solesCorto, maxTicksLimit: 6 }),
          },
          plugins: {
            tooltip: { callbacks: { label: (item) => ' ' + soles.format(item.parsed.y) } },
          },
        },
      });
    })();
  @endif

  @if ($graficos['pedidos'] && $graficos['pedidos']['total'])
    // Dona: cómo se reparten los pedidos entre sus etapas
    (() => {
      const etapas = @json($graficos['pedidos']['labels']);
      const cantidades = @json($graficos['pedidos']['data']);
      // Mismo sentido que las etiquetas de estado: pendiente, en producción, terminado, entregado
      const tonos = [colores.lavanda, colores.amarillo, colores.azul, colores.salvia];

      new Chart(document.getElementById('graficoPedidos'), {
        type: 'doughnut',
        data: {
          labels: etapas,
          datasets: [{
            data: cantidades,
            backgroundColor: tonos,
            borderColor: '#fff',
            borderWidth: 3,
            hoverOffset: 6,
          }],
        },
        options: { cutout: '70%' },
      });

      // Leyenda propia, con la cantidad de cada etapa
      document.getElementById('leyendaPedidos').innerHTML = etapas.map((etapa, i) =>
        `<li><span class="chart-punto" style="background:${tonos[i]}"></span>${etapa}<strong>${cantidades[i]}</strong></li>`
      ).join('');
    })();
  @endif

  @if ($graficos['prendas'] && count($graficos['prendas']['data']))
    // Barras horizontales: comparar las prendas (top 5)
    new Chart(document.getElementById('graficoPrendas'), {
      type: 'bar',
      data: {
        labels: @json($graficos['prendas']['labels']),
        datasets: [{
          label: 'Unidades',
          data: @json($graficos['prendas']['data']),
          backgroundColor: colores.lavanda,
          hoverBackgroundColor: colores.lavandaFuerte,
          borderRadius: 8,
          borderSkipped: false,
          maxBarThickness: 26,
        }],
      },
      options: {
        indexAxis: 'y',
        scales: { x: ejeValores(), y: ejeEtiquetas },
        plugins: { tooltip: { callbacks: { label: (item) => ` ${item.parsed.x} unidades` } } },
      },
    });
  @endif

  @if ($graficos['produccion'] && $graficos['produccion']['total'])
    // Barras: trabajos en proceso en cada etapa del taller
    (() => {
      const trabajos = @json($graficos['produccion']['data']);
      // Los nombres largos se parten en dos líneas para que no salgan inclinados
      const etapasTaller = @json($graficos['produccion']['labels']).map((etapa) => {
        const palabras = etapa.split(' ');
        return palabras.length > 1 ? [palabras[0], palabras.slice(1).join(' ')] : etapa;
      });

      new Chart(document.getElementById('graficoProduccion'), {
        type: 'bar',
        data: {
          labels: etapasTaller,
          datasets: [{
            label: 'Trabajos',
            data: trabajos,
            backgroundColor: [colores.lavanda, colores.azul, colores.rosa, colores.amarillo, colores.salvia],
            borderRadius: 8,
            borderSkipped: false,
            maxBarThickness: 46,
          }],
        },
        options: {
          scales: {
            x: { ...ejeEtiquetas, ticks: { maxRotation: 0, autoSkip: false } },
            // Un poco de espacio arriba de la barra más alta
            y: { ...ejeValores(), suggestedMax: Math.max(...trabajos) + 1 },
          },
          plugins: { tooltip: { callbacks: {
            title: (items) => items[0].label.replace(',', ' '),
            label: (item) => ` ${item.parsed.y} ${item.parsed.y === 1 ? 'trabajo' : 'trabajos'}`,
          } } },
        },
      });
    })();
  @endif
</script>
@endpush
@endif
