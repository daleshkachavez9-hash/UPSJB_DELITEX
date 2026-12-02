<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Seeder;

class SaleSeeder extends Seeder
{
    /**
     * Ventas directas de prendas del catálogo en el último mes.
     * Cada venta descuenta el stock del producto y de su inventario, como en el formulario de ventas.
     */
    public function run(): void
    {
        // Si ya hay ventas directas no se vuelven a crear
        if (Sale::whereNull('order_id')->exists()) {
            return;
        }

        // [días atrás, hora, cliente, vendedor, [producto => cantidad]]
        $ventas = [
            [27, '10:20', 'Carlos Mendoza Ramos', 'lucia.rojas@delitex.pe', ['Camiseta deportiva Dry-fit' => 2, 'Short deportivo con franja' => 2]],
            [25, '16:05', 'Lucero Fernández Quispe', 'maria.quispe@delitex.pe', ['Polo deportivo piqué' => 3]],
            [22, '11:40', 'Miguel Ángel Paredes Soto', 'lucia.rojas@delitex.pe', ['Buzo deportivo completo' => 1]],
            [19, '09:30', 'Rosa Huamán Torres', 'lucia.rojas@delitex.pe', ['Camiseta deportiva Dry-fit' => 3, 'Short deportivo con franja' => 3]],
            [14, '17:15', 'Club Deportivo Los Halcones', 'maria.quispe@delitex.pe', ['Conjunto de fútbol (camiseta y short)' => 4]],
            [12, '12:00', 'Carlos Mendoza Ramos', 'lucia.rojas@delitex.pe', ['Casaca cortaviento' => 1]],
            [9, '10:45', 'Lucero Fernández Quispe', 'lucia.rojas@delitex.pe', ['Polo deportivo piqué' => 2, 'Short deportivo con franja' => 1]],
            [6, '15:20', 'Miguel Ángel Paredes Soto', 'maria.quispe@delitex.pe', ['Camiseta deportiva Dry-fit' => 2]],
            [5, '11:10', 'Rosa Huamán Torres', 'lucia.rojas@delitex.pe', ['Conjunto de fútbol (camiseta y short)' => 2, 'Short deportivo con franja' => 2]],
            [4, '18:30', 'Academia de Vóley Las Águilas', 'lucia.rojas@delitex.pe', ['Camiseta deportiva Dry-fit' => 4]],
            [3, '10:05', 'Carlos Mendoza Ramos', 'maria.quispe@delitex.pe', ['Casaca cortaviento' => 2, 'Buzo deportivo completo' => 1]],
            [2, '13:25', 'Lucero Fernández Quispe', 'lucia.rojas@delitex.pe', ['Polo deportivo piqué' => 2]],
            [1, '16:40', 'Miguel Ángel Paredes Soto', 'lucia.rojas@delitex.pe', ['Short deportivo con franja' => 3, 'Camiseta deportiva Dry-fit' => 1]],
            [0, '09:50', 'Rosa Huamán Torres', 'maria.quispe@delitex.pe', ['Casaca cortaviento' => 1, 'Buzo deportivo completo' => 1]],
        ];

        foreach ($ventas as [$dias, $hora, $cliente, $vendedor, $productos]) {
            $fecha = today()->subDays($dias)->setTimeFromTimeString($hora);

            $sale = Sale::create([
                'customer_id' => Customer::where('name', $cliente)->value('id'),
                'user_id' => User::where('email', $vendedor)->value('id'),
                // Una venta de hoy nunca queda con una hora que todavía no llega
                'date' => $fecha->isFuture() ? now() : $fecha,
                'total' => 0,
                'igv' => 0,
            ]);

            foreach ($productos as $nombre => $cantidad) {
                $product = Product::where('name', $nombre)->first();
                $sale->details()->create([
                    'product_id' => $product->id,
                    'quantity' => $cantidad,
                    'unit_price' => $product->price,
                    'subtotal' => round($product->price * $cantidad, 2),
                ]);
                // Descuenta del producto y de su inventario
                $product->ajustarStock(-$cantidad);
            }

            // Total e IGV (el precio ya incluye el 18 %)
            $sale->calcularTotal();
            $sale->save();
        }
    }
}
