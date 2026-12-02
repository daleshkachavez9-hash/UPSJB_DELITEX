<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Pedidos personalizados de ejemplo en todas sus etapas, con sus pagos, producción y entrega.
     * Las fechas se cuentan desde hoy (días atrás) para que el dashboard y los reportes siempre tengan datos.
     * Se respetan las reglas del sistema: solo se entrega lo terminado y pagado, y la venta sale del pedido entregado.
     */
    public function run(): void
    {
        // Si ya hay pedidos no se vuelven a crear (así db:seed se puede ejecutar más de una vez)
        if (Order::exists()) {
            return;
        }

        $confeccionista = User::where('email', 'jorge.taipe@delitex.pe')->value('id');
        $vendedora = User::where('email', 'lucia.rojas@delitex.pe')->value('id');

        foreach ($this->pedidos() as $datos) {
            $fecha = today()->subDays($datos['dias']);

            $order = Order::create([
                'customer_id' => Customer::where('name', $datos['cliente'])->value('id'),
                'order_date' => $fecha,
                'status' => $datos['estado'],
                'total' => 0,
                'description' => $datos['descripcion'],
            ]);

            // Una fila por talla, como se registra en el formulario (así se arma el cuadro de tallas de la ficha)
            foreach ($datos['prendas'] as $prenda) {
                $productId = isset($prenda['producto']) ? Product::where('name', $prenda['producto'])->value('id') : null;
                foreach ($prenda['tallas'] as $talla => $cantidad) {
                    $order->details()->create([
                        'product_id' => $productId,
                        'garment_type' => $productId ? null : $prenda['prenda'],
                        'quantity' => $cantidad,
                        'size' => $talla,
                        'color' => $prenda['color'],
                        'fabric' => $prenda['tela'],
                        'print_type' => $prenda['estampado'],
                        'print_detail' => $prenda['detalle'] ?? null,
                        'notes' => $prenda['notas'] ?? null,
                        'unit_price' => $prenda['precio'],
                        'subtotal' => round($prenda['precio'] * $cantidad, 2),
                    ]);
                }
            }
            $order->calcularTotal();
            $order->save();

            // Pagos: adelantos y el pago que cancela el saldo ('resto')
            foreach ($datos['pagos'] as [$dias, $monto, $tipo]) {
                $pagado = (float) $order->payments()->sum('amount');
                $order->payments()->create([
                    'amount' => $monto === 'resto' ? round($order->total - $pagado, 2) : $monto,
                    'payment_date' => today()->subDays($dias),
                    'payment_type' => $tipo,
                    'status' => 'adelanto',
                ]);
            }
            // Marca cada pago como adelanto o cancelación según lo acumulado
            $order->actualizarEstadoPagos();

            if ($produccion = $datos['produccion'] ?? null) {
                $order->productions()->create([
                    'user_id' => $confeccionista,
                    'stage' => $produccion['etapa'],
                    'status' => $produccion['estado'],
                    'start_date' => isset($produccion['inicio']) ? today()->subDays($produccion['inicio']) : null,
                    'end_date' => isset($produccion['fin']) ? today()->subDays($produccion['fin']) : null,
                    'observation' => $produccion['nota'] ?? null,
                ]);
            }

            if ($entrega = $datos['entrega'] ?? null) {
                $order->delivery()->create([
                    'delivery_date' => today()->subDays($entrega['dias']),
                    'status' => $entrega['estado'],
                    'observation' => $entrega['nota'] ?? null,
                ]);
            }

            // Pedido entregado: se emite su comprobante (venta originada por el pedido, sin descontar stock)
            if ($order->status === 'entregado') {
                $sale = Sale::create([
                    'customer_id' => $order->customer_id,
                    'user_id' => $vendedora,
                    'order_id' => $order->id,
                    'date' => today()->subDays($entrega['dias'])->setTime(17, 30),
                    'total' => 0,
                    'igv' => 0,
                ]);
                foreach ($order->details as $detail) {
                    $sale->details()->create([
                        'product_id' => $detail->product_id,
                        'quantity' => $detail->quantity,
                        'unit_price' => $detail->unit_price,
                        'subtotal' => $detail->subtotal,
                    ]);
                }
                $sale->calcularTotal();
                $sale->save();
            }
        }
    }

    private function pedidos(): array
    {
        return [
            // Entregados (con su venta)
            [
                'cliente' => 'Club Deportivo Los Halcones', 'dias' => 45, 'estado' => 'entregado',
                'descripcion' => 'Buzos de presentación para la delegación del club.',
                'prendas' => [
                    ['prenda' => 'Buzo deportivo', 'tallas' => ['M' => 8, 'L' => 7, 'XL' => 3], 'color' => 'Azul marino', 'tela' => 'Microfibra',
                        'estampado' => 'Logo / escudo en el pecho', 'detalle' => 'Escudo del club bordado', 'precio' => 95],
                ],
                'pagos' => [[45, 800, 'Transferencia'], [31, 'resto', 'Transferencia']],
                'produccion' => ['etapa' => 'control_calidad', 'estado' => 'terminado', 'inicio' => 43, 'fin' => 33],
                'entrega' => ['dias' => 30, 'estado' => 'entregado', 'nota' => 'Recogió el delegado del club.'],
            ],
            [
                'cliente' => 'Lucero Fernández Quispe', 'dias' => 35, 'estado' => 'entregado',
                'descripcion' => 'Shorts para el equipo de vóley del barrio.',
                'prendas' => [
                    ['prenda' => 'Short deportivo', 'tallas' => ['S' => 4, 'M' => 6], 'color' => 'Negro con franja fucsia', 'tela' => 'Dry-fit',
                        'estampado' => 'Sin estampado', 'precio' => 25],
                ],
                'pagos' => [[35, 'resto', 'Yape']],
                'produccion' => ['etapa' => 'control_calidad', 'estado' => 'terminado', 'inicio' => 33, 'fin' => 30],
                'entrega' => ['dias' => 28, 'estado' => 'entregado'],
            ],
            [
                'cliente' => 'Club Deportivo Los Halcones', 'dias' => 24, 'estado' => 'entregado',
                'descripcion' => 'Uniformes de la categoría sub-17 para el campeonato regional.',
                'prendas' => [
                    ['prenda' => 'Conjunto de fútbol', 'tallas' => ['S' => 4, 'M' => 8, 'L' => 6, 'XL' => 2], 'color' => 'Azul y blanco', 'tela' => 'Dry-fit',
                        'estampado' => 'Nombre y número en la espalda', 'detalle' => 'Números del 1 al 20 y escudo del club', 'precio' => 65],
                ],
                'pagos' => [[24, 650, 'Transferencia'], [9, 'resto', 'Transferencia']],
                'produccion' => ['etapa' => 'control_calidad', 'estado' => 'terminado', 'inicio' => 22, 'fin' => 10],
                'entrega' => ['dias' => 8, 'estado' => 'entregado', 'nota' => 'Se entregó en la sede del club.'],
            ],
            [
                'cliente' => 'I.E. San Martín de Porres', 'dias' => 16, 'estado' => 'entregado',
                'descripcion' => 'Uniforme de educación física para 5.° de secundaria.',
                'prendas' => [
                    ['producto' => 'Polo deportivo piqué', 'tallas' => ['12' => 10, '14' => 12, '16' => 8], 'color' => 'Blanco con cuello azul', 'tela' => 'Piqué',
                        'estampado' => 'Logo / escudo en el pecho', 'detalle' => 'Insignia del colegio', 'precio' => 30],
                    ['prenda' => 'Short deportivo', 'tallas' => ['12' => 10, '14' => 12, '16' => 8], 'color' => 'Azul marino', 'tela' => 'Dry-fit',
                        'estampado' => 'Sin estampado', 'precio' => 25],
                ],
                'pagos' => [[16, 800, 'Transferencia'], [3, 'resto', 'Transferencia']],
                'produccion' => ['etapa' => 'control_calidad', 'estado' => 'terminado', 'inicio' => 14, 'fin' => 4],
                'entrega' => ['dias' => 2, 'estado' => 'entregado', 'nota' => 'Recibió la coordinadora de educación física.'],
            ],

            // Terminado: espera el pago del saldo para entregarse
            [
                'cliente' => 'Academia de Vóley Las Águilas', 'dias' => 10, 'estado' => 'terminado',
                'descripcion' => 'Camisetas sublimadas para el torneo interescolar.',
                'prendas' => [
                    ['prenda' => 'Camiseta deportiva', 'tallas' => ['S' => 6, 'M' => 6, 'L' => 3], 'color' => 'Celeste y amarillo', 'tela' => 'Microfibra',
                        'estampado' => 'Sublimado completo', 'detalle' => 'Alas en los costados y número al frente', 'precio' => 45],
                ],
                'pagos' => [[10, 340, 'Yape']],
                'produccion' => ['etapa' => 'control_calidad', 'estado' => 'terminado', 'inicio' => 8, 'fin' => 1],
                'entrega' => ['dias' => -2, 'estado' => 'pendiente', 'nota' => 'Recoge la entrenadora en el taller al cancelar el saldo.'],
            ],

            // En producción, cada uno en una etapa distinta del taller
            [
                'cliente' => 'Agroexportadora del Sur S.A.C.', 'dias' => 7, 'estado' => 'en_produccion',
                'descripcion' => 'Casacas para el personal de campo.',
                'prendas' => [
                    ['prenda' => 'Casaca cortaviento', 'tallas' => ['M' => 10, 'L' => 10, 'XL' => 5], 'color' => 'Verde oliva', 'tela' => 'Microfibra',
                        'estampado' => 'Logo / escudo en el pecho', 'detalle' => 'Logo de la empresa en vinil blanco', 'precio' => 85],
                ],
                'pagos' => [[7, 1000, 'Transferencia']],
                'produccion' => ['etapa' => 'estampado', 'estado' => 'en_proceso', 'inicio' => 5,
                    'nota' => today()->subDays(3)->format('d/m/Y') . ' - Estampado o bordado: casacas cosidas, falta estampar el logo'],
            ],
            [
                'cliente' => 'Liga Distrital de Fútbol Pueblo Nuevo', 'dias' => 5, 'estado' => 'en_produccion',
                'descripcion' => 'Uniformes para la selección de la liga.',
                'prendas' => [
                    ['prenda' => 'Conjunto de fútbol', 'tallas' => ['M' => 10, 'L' => 12, 'XL' => 6], 'color' => 'Rojo y negro', 'tela' => 'Dry-fit',
                        'estampado' => 'Nombre y número en la espalda', 'detalle' => 'Apellido y número de cada jugador', 'precio' => 60],
                ],
                'pagos' => [[5, 800, 'Efectivo']],
                'produccion' => ['etapa' => 'confeccion', 'estado' => 'en_proceso', 'inicio' => 3],
            ],
            [
                'cliente' => 'Carlos Mendoza Ramos', 'dias' => 4, 'estado' => 'en_produccion',
                'descripcion' => 'Buzos de promoción 2026.',
                'prendas' => [
                    ['prenda' => 'Buzo deportivo', 'tallas' => ['M' => 6, 'L' => 6], 'color' => 'Azul marino con plomo', 'tela' => 'Dry-fit',
                        'estampado' => 'Nombre y número en la espalda', 'detalle' => 'Promoción 2026 y apellido', 'precio' => 90],
                ],
                'pagos' => [[4, 500, 'Plin']],
                'produccion' => ['etapa' => 'corte', 'estado' => 'en_proceso', 'inicio' => 2],
            ],

            // Pendientes: uno con su trabajo asignado por iniciar y otro recién registrado
            [
                'cliente' => 'Rosa Huamán Torres', 'dias' => 2, 'estado' => 'pendiente',
                'descripcion' => 'Camisetas para el equipo de fulbito del barrio.',
                'prendas' => [
                    ['prenda' => 'Camiseta deportiva', 'tallas' => ['M' => 6, 'L' => 5], 'color' => 'Blanco con verde', 'tela' => 'Dry-fit',
                        'estampado' => 'Nombre y número en la espalda', 'precio' => 40],
                ],
                'pagos' => [[2, 150, 'Yape']],
                'produccion' => ['etapa' => 'corte', 'estado' => 'pendiente'],
            ],
            [
                'cliente' => 'Miguel Ángel Paredes Soto', 'dias' => 1, 'estado' => 'pendiente',
                'descripcion' => 'Polos para los entrenadores del gimnasio.',
                'prendas' => [
                    ['prenda' => 'Polo deportivo', 'tallas' => ['L' => 8], 'color' => 'Negro', 'tela' => 'Piqué',
                        'estampado' => 'Logo / escudo en el pecho', 'detalle' => 'Logo del gimnasio', 'precio' => 35],
                ],
                'pagos' => [],
            ],
        ];
    }
}
