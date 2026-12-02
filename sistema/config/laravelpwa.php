<?php

// Configuración de la PWA (paquete silviolleite/laravelpwa).
// Con esto el sistema se puede instalar como aplicación en la PC o en el celular.
return [
    'name' => 'DELITEX',
    'manifest' => [
        // Nombre que se ve al instalar la aplicación y debajo del ícono
        'name' => 'DELITEX Confecciones deportivas',
        'short_name' => 'DELITEX',
        'start_url' => '/',
        // Colores de DELITEX: fondo crema y barra del color del menú lateral
        'background_color' => '#F8F5F0',
        'theme_color' => '#526681',
        'display' => 'standalone',
        'orientation' => 'any',
        'status_bar' => 'default',
        // Íconos hechos con el logo de DELITEX (public/images/icons)
        'icons' => [
            '72x72' => [
                'path' => '/images/icons/icon-72x72.png',
                'purpose' => 'any',
            ],
            '96x96' => [
                'path' => '/images/icons/icon-96x96.png',
                'purpose' => 'any',
            ],
            '128x128' => [
                'path' => '/images/icons/icon-128x128.png',
                'purpose' => 'any',
            ],
            '144x144' => [
                'path' => '/images/icons/icon-144x144.png',
                'purpose' => 'any',
            ],
            '152x152' => [
                'path' => '/images/icons/icon-152x152.png',
                'purpose' => 'any',
            ],
            '192x192' => [
                'path' => '/images/icons/icon-192x192.png',
                'purpose' => 'any',
            ],
            '384x384' => [
                'path' => '/images/icons/icon-384x384.png',
                'purpose' => 'any',
            ],
            '512x512' => [
                'path' => '/images/icons/icon-512x512.png',
                'purpose' => 'any',
            ],
        ],
        // Pantallas de carga (iPhone y iPad) con el logo al centro
        'splash' => [
            '640x1136' => '/images/icons/splash-640x1136.png',
            '750x1334' => '/images/icons/splash-750x1334.png',
            '828x1792' => '/images/icons/splash-828x1792.png',
            '1125x2436' => '/images/icons/splash-1125x2436.png',
            '1242x2208' => '/images/icons/splash-1242x2208.png',
            '1242x2688' => '/images/icons/splash-1242x2688.png',
            '1536x2048' => '/images/icons/splash-1536x2048.png',
            '1668x2224' => '/images/icons/splash-1668x2224.png',
            '1668x2388' => '/images/icons/splash-1668x2388.png',
            '2048x2732' => '/images/icons/splash-2048x2732.png',
        ],
        // Accesos directos al mantener presionado (o clic derecho en) el ícono de la aplicación
        'shortcuts' => [
            [
                'name' => 'Nuevo pedido',
                'description' => 'Registrar un pedido personalizado',
                'url' => '/orders/create',
                'icons' => [
                    'src' => '/images/icons/icon-96x96.png',
                    'purpose' => 'any',
                ],
            ],
            [
                'name' => 'Seguimiento de pedidos',
                'description' => 'Ver en qué etapa está cada pedido',
                'url' => '/orders',
                'icons' => [
                    'src' => '/images/icons/icon-96x96.png',
                    'purpose' => 'any',
                ],
            ],
            [
                'name' => 'Producción',
                'description' => 'Trabajos del taller por etapa',
                'url' => '/productions',
                'icons' => [
                    'src' => '/images/icons/icon-96x96.png',
                    'purpose' => 'any',
                ],
            ],
            [
                'name' => 'Reporte de ventas',
                'description' => 'Ver y descargar el reporte de ventas',
                'url' => '/reports/sales',
                'icons' => [
                    'src' => '/images/icons/icon-96x96.png',
                    'purpose' => 'any',
                ],
            ],
        ],
        'custom' => [
            'lang' => 'es-PE',
            'description' => 'Sistema de gestión de pedidos, producción, inventario y ventas de DELITEX',
        ],
    ],
];
