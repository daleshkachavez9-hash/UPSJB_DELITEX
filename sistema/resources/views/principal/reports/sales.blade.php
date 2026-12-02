@extends('template.administrador')

@section('title', 'REPORTE DE VENTAS')
@section('name_section', 'REPORTE DE VENTAS')
@section('description', 'Ventas por rango de fechas, cliente, vendedor, categoría y tipo de venta')
@section('item_section', 'Inicio')
@section('route_section', route('reports.sales'))
@section('section', 'Reporte de ventas')
@section('module', 'Principal')

@section('content')
@include('partials.alerts')

{{-- Filtros por GET: quedan en la URL y se pueden compartir o volver a abrir --}}
<div class="card mb-4">
  <div class="module-head">
    <span class="module-icon soft-rosa"><i class="bi bi-graph-up-arrow"></i></span>
    <div>
      <h3>Reporte de ventas</h3>
      <p>Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ $resumen['cantidad'] }} {{ $resumen['cantidad'] === 1 ? 'venta' : 'ventas' }}</p>
    </div>
    {{-- PDF y Excel usan los mismos filtros que se ven en pantalla (request()->query()) --}}
    <div class="d-flex flex-wrap gap-2 ms-auto">
      <a href="{{ route('reports.sales.pdf', request()->query()) }}" target="_blank" rel="noopener" class="btn btn-export-pdf">
        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
      </a>
      <a href="{{ route('reports.sales.excel', request()->query()) }}" class="btn btn-export-excel">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Excel
      </a>
      <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Reportes guardados
      </a>
    </div>
  </div>

  <div class="card-body">
    <form action="{{ route('reports.sales') }}" method="GET" class="row g-3 align-items-end" novalidate>
      <div class="col-6 col-md-4 col-xl-2">
        <label for="from" class="form-label">Desde</label>
        <input type="date" name="from" id="from" max="{{ today()->toDateString() }}"
               class="form-control @error('from') is-invalid @enderror"
               value="{{ old('from', request('from', $desde->toDateString())) }}">
        @error('from') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-6 col-md-4 col-xl-2">
        <label for="to" class="form-label">Hasta</label>
        <input type="date" name="to" id="to"
               class="form-control @error('to') is-invalid @enderror"
               value="{{ old('to', request('to', $hasta->toDateString())) }}">
        @error('to') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-12 col-md-8 col-xl-4">
        <label for="customer_label" class="form-label">Cliente</label>
        {{-- Con muchos clientes una lista sería eterna: se busca por DNI o RUC, o por nombre, en la ventana Buscar --}}
        @php($clienteElegido = $customers->firstWhere('id', (int) request('customer_id')))
        <div class="input-group has-validation">
          <input type="text" id="customer_label" readonly placeholder="Todos"
                 class="form-control bg-white @error('customer_id') is-invalid @enderror"
                 value="{{ $clienteElegido?->name }}" title="{{ $clienteElegido ? $clienteElegido->name . ' - ' . $clienteElegido->documento() : 'Todos los clientes' }}"
                 data-bs-toggle="modal" data-bs-target="#modalCliente" role="button">
          <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCliente" title="Buscar cliente" aria-label="Buscar cliente">
            <i class="bi bi-search"></i>
          </button>
          <button type="button" class="btn btn-outline-secondary {{ $clienteElegido ? '' : 'd-none' }}" id="quitarCliente" title="Todos los clientes" aria-label="Quitar el cliente elegido">
            <i class="bi bi-x-lg"></i>
          </button>
          @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <input type="hidden" name="customer_id" id="customer_id" value="{{ $clienteElegido?->id }}">
      </div>
      <div class="col-12 col-md-4 col-xl-2">
        <label for="user_id" class="form-label">Vendedor</label>
        <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror">
          <option value="">Todos</option>
          @foreach ($users as $user)
            <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
          @endforeach
        </select>
        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-12 col-md-4 col-xl-2">
        <label for="category_id" class="form-label">Categoría</label>
        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
          <option value="">Todas</option>
          @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
          @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-12 col-md-4 col-xl-2">
        <label for="origin" class="form-label">Tipo de venta</label>
        <select name="origin" id="origin" class="form-select @error('origin') is-invalid @enderror">
          <option value="">Todas</option>
          @foreach ($origenes as $valor => $texto)
            <option value="{{ $valor }}" @selected(request('origin') === $valor)>{{ $texto }}</option>
          @endforeach
        </select>
        @error('origin') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>
      <div class="col-12 col-md col-xl d-flex flex-wrap gap-2 justify-content-end">
        <a href="{{ route('reports.sales') }}" class="btn btn-outline-secondary">
          <i class="bi bi-x-lg me-1"></i> Limpiar filtros
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-funnel me-1"></i> Aplicar filtros
        </button>
      </div>
    </form>
  </div>
</div>

{{-- Resumen del periodo --}}
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body">
        <span class="stat-icon soft-rosa"><i class="bi bi-cash-stack"></i></span>
        <div>
          <div class="stat-value">S/ {{ number_format($resumen['total'], 2) }}</div>
          <div class="stat-label">Total vendido</div>
          <div class="stat-foot text-muted">IGV incluido</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body">
        <span class="stat-icon soft-lavanda"><i class="bi bi-receipt"></i></span>
        <div>
          <div class="stat-value">{{ $resumen['cantidad'] }}</div>
          <div class="stat-label">Ventas registradas</div>
          <div class="stat-foot text-muted">Promedio S/ {{ number_format($resumen['promedio'], 2) }} por venta</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body">
        <span class="stat-icon soft-azul"><i class="bi bi-clipboard-check"></i></span>
        <div>
          <div class="stat-value">S/ {{ number_format($resumen['pedidos'], 2) }}</div>
          <div class="stat-label">De pedidos</div>
          <div class="stat-foot text-muted">Directas: S/ {{ number_format($resumen['directas'], 2) }}</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-3">
    <div class="card stat-card">
      <div class="card-body">
        <span class="stat-icon soft-salvia"><i class="bi bi-percent"></i></span>
        <div>
          <div class="stat-value">S/ {{ number_format($resumen['igv'], 2) }}</div>
          <div class="stat-label">IGV (18 %)</div>
          <div class="stat-foot text-muted">Base: S/ {{ number_format($resumen['total'] - $resumen['igv'], 2) }}</div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Gráficos del periodo --}}
<div class="row g-3 mb-4">
  <div class="col-12 col-xl-8">
    <div class="card chart-card">
      <div class="card-body">
        <div class="chart-head">
          <span class="chart-icon soft-rosa"><i class="bi bi-bar-chart-line"></i></span>
          <div>
            <h4 class="chart-title">Total vendido por {{ $grafico['porMes'] ? 'mes' : 'día' }}</h4>
            <p class="chart-sub">¿Qué {{ $grafico['porMes'] ? 'meses' : 'días' }} se vendió más en el periodo?</p>
          </div>
        </div>
        @if ($resumen['cantidad'])
          <div class="chart-box">
            <canvas id="graficoPeriodo" aria-label="Total vendido por {{ $grafico['porMes'] ? 'mes' : 'día' }}" role="img"></canvas>
          </div>
        @else
          <div class="chart-vacio">
            <i class="bi bi-search"></i>
            <span>No hay ventas con estos filtros.</span>
          </div>
        @endif
      </div>
    </div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="card chart-card">
      <div class="card-body">
        <div class="chart-head">
          <span class="chart-icon soft-lavanda"><i class="bi bi-person-badge"></i></span>
          <div>
            <h4 class="chart-title">Ventas por vendedor</h4>
            <p class="chart-sub">¿Quién vendió más en el periodo?</p>
          </div>
        </div>
        @if ($porVendedor->isNotEmpty())
          <div class="chart-box">
            <canvas id="graficoVendedores" aria-label="Total vendido por cada vendedor" role="img"></canvas>
          </div>
        @else
          <div class="chart-vacio">
            <i class="bi bi-person"></i>
            <span>Sin ventas para comparar.</span>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>

{{-- Detalle de las ventas encontradas --}}
<div class="card">
  <div class="module-head">
    <span class="module-icon soft-azul"><i class="bi bi-list-ul"></i></span>
    <div>
      <h3>Ventas del periodo</h3>
      <p>Ordenadas de la más antigua a la más reciente</p>
    </div>
  </div>
  <div class="card-body px-0 pb-0">
    <div class="table-responsive">
      <table class="table table-hover table-delitex">
        <thead>
          <tr>
            <th class="text-center">Nº</th>
            <th class="text-center">Fecha</th>
            <th>Cliente</th>
            <th>Vendedor</th>
            <th>Tipo</th>
            <th class="text-end">IGV</th>
            <th class="text-end">Total</th>
            <th class="text-end">Detalle</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($ventas as $venta)
            <tr>
              <td class="text-center">{{ $loop->iteration }}</td>
              <td class="text-center">{{ $venta->date->format('d/m/Y H:i') }}</td>
              <td>
                {{ $venta->customer->name }}
                <small class="d-block text-muted">{{ $venta->customer->documento() }}</small>
              </td>
              <td>{{ $venta->user->name }}</td>
              <td>
                @if ($venta->order)
                  <span class="badge soft-azul">Pedido Nº {{ str_pad($venta->order->id, 6, '0', STR_PAD_LEFT) }}</span>
                @else
                  <span class="badge soft-rosa">Venta directa</span>
                @endif
              </td>
              <td class="text-end">S/ {{ number_format($venta->igv, 2) }}</td>
              <td class="text-end fw-semibold">S/ {{ number_format($venta->total, 2) }}</td>
              <td class="text-end">
                @can('modulo', 'ventas')
                  <a href="{{ route('sales.show', $venta) }}" class="btn btn-light btn-sm" title="Ver detalle de la venta" aria-label="Ver detalle de la venta">
                    <i class="bi bi-eye"></i>
                  </a>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted py-4">No se encontraron ventas con estos filtros.</td>
            </tr>
          @endforelse
        </tbody>
        @if ($ventas->isNotEmpty())
          <tfoot>
            <tr class="fw-bold">
              <td colspan="5" class="text-end">Totales</td>
              <td class="text-end">S/ {{ number_format($resumen['igv'], 2) }}</td>
              <td class="text-end">S/ {{ number_format($resumen['total'], 2) }}</td>
              <td></td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>
</div>
{{-- Ventana para buscar al cliente (la misma de pedidos y ventas) --}}
@include('partials.modal-buscar', [
  'id' => 'modalCliente',
  'titulo' => 'Buscar cliente',
  'placeholder' => 'Escriba el DNI o RUC, o el nombre del cliente',
  'columnas' => ['Documento', 'Nombre', 'Teléfono'],
  'filas' => $customers->map(fn ($c) => [
    'id' => $c->id,
    'texto' => $c->document_number . ' ' . $c->name,
    'celdas' => [$c->documento(), $c->name, $c->phone ?? '—'],
    'datos' => ['label' => $c->name, 'documento' => $c->documento()],
  ])->all(),
])
@endsection

@push('scripts')
<script src="{{ asset('js/buscador.js') }}"></script>
<script>
  // Cliente elegido en la ventana: se guarda su id para filtrar y se muestra su nombre
  const etiquetaCliente = document.getElementById('customer_label');
  const idCliente = document.getElementById('customer_id');
  const quitarCliente = document.getElementById('quitarCliente');

  document.getElementById('modalCliente').addEventListener('buscador:elegido', e => {
    idCliente.value = e.detail.id;
    etiquetaCliente.value = e.detail.label;
    etiquetaCliente.title = e.detail.label + ' - ' + e.detail.documento;
    quitarCliente.classList.remove('d-none');
  });

  // La ✕ vuelve a "Todos los clientes"
  quitarCliente.addEventListener('click', () => {
    idCliente.value = '';
    etiquetaCliente.value = '';
    etiquetaCliente.title = 'Todos los clientes';
    quitarCliente.classList.add('d-none');
  });
</script>
{{-- Chart.js está dentro del proyecto (public/js), así funciona sin internet --}}
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
{{-- Colores y estilo común de los gráficos de DELITEX --}}
<script src="{{ asset('js/graficos.js') }}"></script>
<script>
  @if ($resumen['cantidad'])
    // Barras: total vendido en cada día (o mes) del periodo
    new Chart(document.getElementById('graficoPeriodo'), {
      type: 'bar',
      data: {
        labels: @json($grafico['labels']),
        datasets: [{
          label: 'Vendido',
          data: @json($grafico['data']),
          backgroundColor: colores.rosa,
          hoverBackgroundColor: colores.rosaFuerte,
          borderRadius: 6,
          borderSkipped: false,
          maxBarThickness: 38,
        }],
      },
      options: {
        scales: {
          x: { ...ejeEtiquetas, ticks: { maxRotation: 0, autoSkipPadding: 10 } },
          y: ejeValores({ callback: solesCorto, maxTicksLimit: 6 }),
        },
        plugins: { tooltip: { callbacks: { label: (item) => ' ' + soles.format(item.parsed.y) } } },
      },
    });
  @endif

  @if ($porVendedor->isNotEmpty())
    // Barras horizontales: comparar lo que vendió cada vendedor
    new Chart(document.getElementById('graficoVendedores'), {
      type: 'bar',
      data: {
        labels: @json($porVendedor->keys()),
        datasets: [{
          label: 'Vendido',
          data: @json($porVendedor->values()),
          backgroundColor: colores.lavanda,
          hoverBackgroundColor: colores.lavandaFuerte,
          borderRadius: 8,
          borderSkipped: false,
          maxBarThickness: 30,
        }],
      },
      options: {
        indexAxis: 'y',
        scales: {
          x: ejeValores({ callback: solesCorto, maxTicksLimit: 4 }),
          y: ejeEtiquetas,
        },
        plugins: { tooltip: { callbacks: { label: (item) => ' ' + soles.format(item.parsed.x) } } },
      },
    });
  @endif
</script>
@endpush
