<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Clientes de ejemplo: clubes, colegios y empresas (RUC) y personas (DNI).
     */
    public function run(): void
    {
        $customers = [
            ['name' => 'Club Deportivo Los Halcones', 'document_type' => 'RUC', 'document_number' => '20601234561', 'address' => 'Av. Los Libertadores 452, Ica', 'phone' => '956123401'],
            ['name' => 'I.E. San Martín de Porres', 'document_type' => 'RUC', 'document_number' => '20452318765', 'address' => 'Calle Lima 210, Chincha Alta', 'phone' => '056261450'],
            ['name' => 'Academia de Vóley Las Águilas', 'document_type' => 'RUC', 'document_number' => '20612457893', 'address' => 'Jr. Grau 118, Pisco', 'phone' => '987451236'],
            ['name' => 'Agroexportadora del Sur S.A.C.', 'document_type' => 'RUC', 'document_number' => '20534879012', 'address' => 'Panamericana Sur km 302, Ica', 'phone' => '056234789'],
            ['name' => 'Liga Distrital de Fútbol Pueblo Nuevo', 'document_type' => 'RUC', 'document_number' => '20498765431', 'address' => 'Av. San Martín 900, Pueblo Nuevo', 'phone' => '945612378'],
            ['name' => 'Carlos Mendoza Ramos', 'document_type' => 'DNI', 'document_number' => '41256789', 'address' => 'Urb. Santa Rosa Mz. B Lt. 4, Ica', 'phone' => '912345678'],
            ['name' => 'Rosa Huamán Torres', 'document_type' => 'DNI', 'document_number' => '45678123', 'address' => 'Calle Bolívar 77, Chincha Alta', 'phone' => '923456781'],
            ['name' => 'Miguel Ángel Paredes Soto', 'document_type' => 'DNI', 'document_number' => '72345619', 'address' => 'Av. Grau 345, Ica', 'phone' => '934567812'],
            ['name' => 'Lucero Fernández Quispe', 'document_type' => 'DNI', 'document_number' => '70981234', 'address' => 'Jr. Ayacucho 512, Pisco', 'phone' => '945678123'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(['document_number' => $customer['document_number']], $customer);
        }
    }
}
