<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Prendas del catálogo (se venden) e insumos del taller, cada uno con su inventario.
     * El stock inicial es el de antes de las ventas: SaleSeeder lo descuenta al vender.
     */
    public function run(): void
    {
        // [categoría, nombre, tipo de prenda o insumo, precio, unidad, stock inicial, stock mínimo]
        $products = [
            ['Prendas', 'Camiseta deportiva Dry-fit', 'Camiseta deportiva', 35.00, 'unidad', 45, 10],
            ['Prendas', 'Short deportivo con franja', 'Short deportivo', 25.00, 'unidad', 40, 10],
            ['Prendas', 'Conjunto de fútbol (camiseta y short)', 'Conjunto de fútbol', 65.00, 'unidad', 24, 6],
            ['Prendas', 'Buzo deportivo completo', 'Buzo deportivo', 95.00, 'unidad', 14, 5],
            ['Prendas', 'Casaca cortaviento', 'Casaca cortaviento', 80.00, 'unidad', 8, 5],
            ['Prendas', 'Polo deportivo piqué', 'Polo deportivo', 30.00, 'unidad', 30, 8],
            ['Telas', 'Tela Dry-fit azul marino', 'Tela', 15.50, 'metro', 85, 30],
            ['Telas', 'Tela microfibra blanca', 'Tela', 12.00, 'metro', 18, 25],
            ['Telas', 'Tela piqué gris', 'Tela', 14.00, 'metro', 40, 20],
            ['Hilos', 'Hilo poliéster blanco', 'Hilo', 8.00, 'cono', 24, 10],
            ['Hilos', 'Hilo poliéster negro', 'Hilo', 8.00, 'cono', 9, 10],
            ['Accesorios', 'Elástico de 3 cm', 'Elástico', 22.00, 'rollo', 6, 3],
            ['Accesorios', 'Cierre de casaca 60 cm', 'Cierre', 2.50, 'unidad', 60, 20],
            ['Estampado', 'Vinil textil blanco', 'Vinil', 18.00, 'metro', 3, 5],
            ['Estampado', 'Papel para sublimación', 'Papel', 45.00, 'paquete', 4, 2],
        ];

        foreach ($products as [$category, $name, $type, $price, $unit, $stock, $minimum]) {
            // firstOrCreate: si el producto ya existe no se toca, así no se pierde el stock que dejaron las ventas
            $product = Product::firstOrCreate(['name' => $name], [
                'category_id' => Category::where('name', $category)->value('id'),
                'garment_type' => $type,
                'price' => $price,
                'quantity' => $stock,
                'unit' => $unit,
                'status' => 'activo',
            ]);

            // Inventario 0..1: el stock del inventario es el mismo del producto
            $product->inventory()->firstOrCreate([], [
                'current_stock' => $stock,
                'minimum_stock' => $minimum,
                'last_update' => today(),
            ]);
        }
    }
}
