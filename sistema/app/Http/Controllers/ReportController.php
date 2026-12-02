<?php

namespace App\Http\Controllers;

use App\Exports\SalesExport;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Report;
use App\Models\Sale;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    // Tipos de venta: directa (en tienda) o comprobante de un pedido entregado
    const ORIGENES = [
        'directa' => 'Venta directa',
        'pedido' => 'Venta de pedido',
    ];

    // Reporte de ventas con rango de fechas y filtros por cliente, vendedor, categoría y origen
    public function sales(Request $request)
    {
        [$desde, $hasta, $ventas] = $this->filtrarVentas($request);

        // Resumen (se calcula sobre las ventas ya filtradas)
        $dePedidos = $ventas->whereNotNull('order_id');
        $resumen = [
            'cantidad' => $ventas->count(),
            'total' => $ventas->sum('total'),
            'igv' => $ventas->sum('igv'),
            'promedio' => $ventas->avg('total') ?? 0,
            'pedidos' => $dePedidos->sum('total'),
            'directas' => $ventas->sum('total') - $dePedidos->sum('total'),
        ];

        $grafico = $this->totalesDelPeriodo($ventas, $desde, $hasta);

        // ¿Qué vendedor vendió más en el periodo?
        $porVendedor = $ventas->groupBy(fn ($venta) => $venta->user->name)
            ->map(fn ($grupo) => round((float) $grupo->sum('total'), 2))
            ->sortDesc();

        // Listas para los filtros (solo las prendas se venden)
        $customers = Customer::orderBy('name')->get();
        $users = User::orderBy('name')->get();
        $categories = Category::where('type', 'prenda')->orderBy('name')->get();
        $origenes = self::ORIGENES;

        return view('principal.reports.sales', compact(
            'desde', 'hasta', 'ventas', 'resumen', 'grafico', 'porVendedor',
            'customers', 'users', 'categories', 'origenes'
        ));
    }

    // El mismo reporte en PDF (DomPDF): se abre en otra pestaña para verlo, imprimirlo o descargarlo
    public function salesPdf(Request $request)
    {
        [$desde, $hasta, $ventas] = $this->filtrarVentas($request);
        $dePedidos = $ventas->whereNotNull('order_id')->sum('total');

        $pdf = Pdf::loadView('principal.reports.sales-pdf', [
            'desde' => $desde,
            'hasta' => $hasta,
            'ventas' => $ventas,
            'filtros' => $this->nombresFiltros($request),
            'resumen' => [
                'cantidad' => $ventas->count(),
                'total' => $ventas->sum('total'),
                'igv' => $ventas->sum('igv'),
                'pedidos' => $dePedidos,
                'directas' => $ventas->sum('total') - $dePedidos,
            ],
        ])->setPaper('a4')
            // Guarda solo las letras usadas de la fuente: el PDF pesa mucho menos
            ->setOption('isFontSubsettingEnabled', true);

        return $pdf->stream($this->nombreArchivo($desde, $hasta, 'pdf'));
    }

    // El mismo reporte en Excel (Laravel Excel): se descarga como .xlsx
    public function salesExcel(Request $request)
    {
        [$desde, $hasta, $ventas] = $this->filtrarVentas($request);

        return Excel::download(new SalesExport($ventas), $this->nombreArchivo($desde, $hasta, 'xlsx'));
    }

    // Lo que se eligió en cada filtro, para mostrarlo en el PDF
    private function nombresFiltros(Request $request): array
    {
        return [
            'Cliente' => $request->customer_id ? Customer::find($request->customer_id)?->name : 'Todos',
            'Vendedor' => $request->user_id ? User::find($request->user_id)?->name : 'Todos',
            'Categoría' => $request->category_id ? Category::find($request->category_id)?->name : 'Todas',
            'Tipo de venta' => self::ORIGENES[$request->origin] ?? 'Todas',
        ];
    }

    // Ejemplo: reporte-ventas-01-12-2026-al-02-12-2026.pdf
    private function nombreArchivo(Carbon $desde, Carbon $hasta, string $extension): string
    {
        return 'reporte-ventas-' . $desde->format('d-m-Y') . '-al-' . $hasta->format('d-m-Y') . '.' . $extension;
    }

    // Valida los filtros y devuelve el periodo y las ventas encontradas
    private function filtrarVentas(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date|before_or_equal:today',
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'customer_id' => 'nullable|exists:customers,id',
            'user_id' => 'nullable|exists:users,id',
            'category_id' => 'nullable|exists:categories,id',
            'origin' => ['nullable', Rule::in(array_keys(self::ORIGENES))],
        ], [
            'from.before_or_equal' => 'La fecha desde no puede ser posterior a hoy.',
            'to.after_or_equal' => 'La fecha hasta debe ser igual o posterior a la fecha desde.',
        ]);

        // Si no se eligen fechas: desde el día 1 del mes hasta hoy
        $desde = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $hasta = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        // Cada when() aplica el filtro solo si se eligió algo
        $ventas = Sale::with(['customer', 'user', 'order'])
            ->whereBetween('date', [$desde, $hasta])
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            // Ventas que tienen al menos un producto de esa categoría
            ->when($request->category_id, fn ($q, $id) => $q->whereHas('details.product', fn ($p) => $p->where('category_id', $id)))
            ->when($request->origin === 'directa', fn ($q) => $q->whereNull('order_id'))
            ->when($request->origin === 'pedido', fn ($q) => $q->whereNotNull('order_id'))
            ->orderBy('date')
            ->get();

        return [$desde, $hasta, $ventas];
    }

    // Total vendido en el periodo: por día, o por mes si el rango es de más de dos meses.
    // Los días (o meses) sin ventas también aparecen, con 0
    private function totalesDelPeriodo(Collection $ventas, Carbon $desde, Carbon $hasta): array
    {
        $porMes = $desde->diffInDays($hasta) > 62;
        $clave = $porMes ? 'Y-m' : 'Y-m-d';
        $totales = $ventas->groupBy(fn ($venta) => $venta->date->format($clave))
            ->map(fn ($grupo) => $grupo->sum('total'));

        $periodo = CarbonPeriod::create(
            $porMes ? $desde->copy()->startOfMonth() : $desde->copy()->startOfDay(),
            $porMes ? '1 month' : '1 day',
            $hasta->copy()->startOfDay()
        );

        $labels = [];
        $data = [];
        foreach ($periodo as $fecha) {
            $labels[] = $porMes ? ucfirst($fecha->translatedFormat('M Y')) : $fecha->format('d/m');
            $data[] = round((float) ($totales[$fecha->format($clave)] ?? 0), 2);
        }

        return ['labels' => $labels, 'data' => $data, 'porMes' => $porMes];
    }

    // Listado de reportes con filtro por tipo y por usuario
    public function index(Request $request)
    {
        $reports = Report::with('user')
            ->when($request->type, fn ($query, $type) => $query->where('type', $type))
            ->when($request->user_id, fn ($query, $userId) => $query->where('user_id', $userId))
            ->latest('generated_date')
            ->latest('id')
            ->get();

        $tipos = Report::TIPOS;
        $users = User::orderBy('name')->get();

        return view('principal.reports.index', compact('reports', 'tipos', 'users'));
    }

    // Formulario para generar un reporte
    public function create()
    {
        return view('principal.reports.create', $this->datosFormulario());
    }

    // Guardar el reporte; si el contenido llega vacío lo arma generarReporte()
    public function store(Request $request)
    {
        // Usuario «genera» Reporte: el autor es quien inició sesión
        $report = new Report($this->validar($request) + ['user_id' => $request->user()->id]);
        $this->completarContenido($report);
        $report->save();

        return to_route('reports.show', $report)->with('ok', 'Reporte generado correctamente.');
    }

    // Ver el reporte
    public function show(Report $report)
    {
        $report->load('user');

        return view('principal.reports.show', compact('report'));
    }

    // Formulario para editar
    public function edit(Report $report)
    {
        return view('principal.reports.edit', array_merge($this->datosFormulario(), compact('report')));
    }

    // Actualizar el reporte; si se borra el contenido se vuelve a generar con los datos actuales
    public function update(Request $request, Report $report)
    {
        $report->fill($this->validar($request));
        $this->completarContenido($report);
        $report->save();

        return to_route('reports.show', $report)->with('ok', 'Reporte actualizado correctamente.');
    }

    // Eliminar reporte
    public function destroy(Report $report)
    {
        $report->delete();

        return to_route('reports.index')->with('ok', 'Reporte eliminado correctamente.');
    }

    private function datosFormulario(): array
    {
        return [
            'tipos' => Report::TIPOS,
        ];
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(Report::TIPOS)],
            'generated_date' => 'required|date',
            'content' => 'nullable|max:5000',
        ]);
    }

    private function completarContenido(Report $report): void
    {
        if (blank($report->content)) {
            $report->content = $report->generarReporte();
        }
    }
}
