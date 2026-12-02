<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Production;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Resumen del día: lo que hay que atender en pedidos, taller, almacén y cobros,
    // y los gráficos que responden las preguntas de la dueña sobre el negocio
    public function index(Request $request): View
    {
        $activos = Order::whereIn('status', ['pendiente', 'en_produccion', 'terminado']);

        $resumen = [
            'pedidos' => (clone $activos)->count(),
            'listos' => Order::where('status', 'terminado')->count(),
            'produccion' => Production::where('status', 'en_proceso')->count(),
            'porIniciar' => Production::where('status', 'pendiente')->count(),
            'stockBajo' => Inventory::whereColumn('current_stock', '<=', 'minimum_stock')->count(),
            // Saldo que todavía deben los clientes en pedidos no entregados
            'porCobrar' => (clone $activos)->withSum('payments', 'amount')->get()
                ->sum(fn ($o) => max(0, (float) $o->total - (float) $o->payments_sum_amount)),
        ];

        // Cada gráfico se arma solo si el rol del usuario puede ver ese módulo
        $user = $request->user();
        $graficos = [
            'ventas' => $user->can('modulo', 'ventas') ? $this->ventasDeLaSemana() : null,
            'pedidos' => $user->can('modulo', 'seguimiento') ? $this->pedidosPorEtapa() : null,
            'prendas' => $user->can('modulo', 'seguimiento') ? $this->prendasMasPedidas() : null,
            'produccion' => $user->can('modulo', 'produccion') ? $this->produccionPorEtapa() : null,
        ];

        return view('principal.dashboard.index', compact('resumen', 'graficos'));
    }

    // ¿Cómo van las ventas esta semana? Total vendido por día en los últimos 7 días
    private function ventasDeLaSemana(): array
    {
        $desde = today()->subDays(6);

        // SUM y GROUP BY: un total por cada día que tuvo ventas
        $porDia = Sale::where('date', '>=', $desde)
            ->selectRaw('DATE(date) as dia, SUM(total) as total')
            ->groupBy('dia')
            ->pluck('total', 'dia');

        // Los días sin ventas también aparecen, con 0
        $dias = [];
        $totales = [];
        for ($dia = $desde->copy(); $dia->lte(today()); $dia->addDay()) {
            $dias[] = ucfirst($dia->translatedFormat('D d'));
            $totales[] = round((float) ($porDia[$dia->toDateString()] ?? 0), 2);
        }

        return [
            'labels' => $dias,
            'data' => $totales,
            'semana' => array_sum($totales),
            'hoy' => end($totales),
        ];
    }

    // ¿En qué etapa están los pedidos? Cantidad de pedidos por estado
    private function pedidosPorEtapa(): array
    {
        $porEstado = Order::selectRaw('status, COUNT(*) as cantidad')
            ->groupBy('status')
            ->pluck('cantidad', 'status');

        return [
            'labels' => array_values(Order::ESTADOS),
            'data' => collect(Order::ESTADOS)->keys()->map(fn ($estado) => (int) ($porEstado[$estado] ?? 0))->all(),
            'total' => (int) $porEstado->sum(),
        ];
    }

    // ¿Qué prendas nos piden más? Unidades pedidas por tipo de prenda, top 5.
    // JOIN con productos porque una prenda del catálogo toma su tipo del producto
    private function prendasMasPedidas(): array
    {
        $prendas = DB::table('order_details')
            ->leftJoin('products', 'products.id', '=', 'order_details.product_id')
            ->selectRaw('COALESCE(order_details.garment_type, products.garment_type, products.name) as prenda, SUM(order_details.quantity) as unidades')
            ->groupBy('prenda')
            ->orderByDesc('unidades')
            ->limit(5)
            ->pluck('unidades', 'prenda');

        return [
            'labels' => $prendas->keys()->map(fn ($prenda) => $prenda ?? 'Prenda personalizada')->all(),
            'data' => $prendas->values()->map(fn ($unidades) => (int) $unidades)->all(),
        ];
    }

    // ¿Dónde se acumula el trabajo en el taller? Trabajos en proceso por etapa
    private function produccionPorEtapa(): array
    {
        $porEtapa = Production::where('status', 'en_proceso')
            ->selectRaw('stage, COUNT(*) as cantidad')
            ->groupBy('stage')
            ->pluck('cantidad', 'stage');

        return [
            'labels' => array_values(Production::ETAPAS),
            'data' => collect(Production::ETAPAS)->keys()->map(fn ($etapa) => (int) ($porEtapa[$etapa] ?? 0))->all(),
            'total' => (int) $porEtapa->sum(),
        ];
    }
}
