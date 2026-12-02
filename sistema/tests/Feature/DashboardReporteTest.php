<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReporteTest extends TestCase
{
    use RefreshDatabase;

    // Cada prueba empieza con la base llena por los seeders (roles, usuarios y datos de ejemplo)
    protected $seed = true;

    private function usuario(string $correo): User
    {
        return User::where('email', $correo)->firstOrFail();
    }

    public function test_el_dashboard_muestra_los_graficos_de_la_duena(): void
    {
        $this->actingAs($this->usuario('maria.quispe@delitex.pe'))
            ->get('/')
            ->assertOk()
            ->assertSee('graficoVentas')
            ->assertSee('graficoPedidos')
            ->assertSee('graficoPrendas')
            ->assertSee('graficoProduccion');
    }

    public function test_la_confeccionista_no_ve_el_grafico_de_ventas(): void
    {
        $this->actingAs($this->usuario('jorge.taipe@delitex.pe'))
            ->get('/')
            ->assertOk()
            ->assertDontSee('graficoVentas')
            ->assertSee('graficoProduccion');
    }

    public function test_el_reporte_de_ventas_filtra_por_tipo_de_venta(): void
    {
        $this->actingAs($this->usuario('lucia.rojas@delitex.pe'))
            ->get(route('reports.sales', ['from' => today()->subDays(60)->toDateString(), 'origin' => 'pedido']))
            ->assertOk()
            ->assertSee('Pedido Nº')
            ->assertDontSee('badge soft-rosa">Venta directa', false);
    }

    public function test_el_rango_de_fechas_invertido_muestra_el_error(): void
    {
        $this->actingAs($this->usuario('lucia.rojas@delitex.pe'))
            ->get(route('reports.sales', ['from' => today()->toDateString(), 'to' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('to');
    }

    public function test_el_reporte_se_exporta_a_pdf_y_excel(): void
    {
        $user = $this->usuario('maria.quispe@delitex.pe');

        $this->actingAs($user)->get(route('reports.sales.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->get(route('reports.sales.excel'))
            ->assertOk()
            ->assertDownload();
    }

    public function test_la_confeccionista_no_entra_a_los_reportes(): void
    {
        $user = $this->usuario('jorge.taipe@delitex.pe');

        $this->actingAs($user)->get(route('reports.sales'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.sales.pdf'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.sales.excel'))->assertForbidden();
    }
}
