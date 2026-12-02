# DELITEX Confecciones · Sistema web

Sistema web para la gestión y control de pedidos, producción e inventario de DELITEX Confecciones, empresa dedicada a la confección de ropa deportiva personalizada.

Desarrollado con Laravel 13, PHP 8.3 y MySQL 8.4 sobre el entorno local de Laragon.

## Requisitos

- Laragon Full con PHP 8.3 o superior, MySQL 8.4, Composer 2 y Node.js 22.
- Extensiones de PHP activas: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd` e `intl` (`zip` y `gd` las usan los reportes en Excel y PDF). En Laragon se activan desde Menú → PHP → Extensions.

## Instalación

Los comandos se ejecutan en la terminal de Laragon, dentro de la carpeta `sistema`:

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Crear la base de datos `delitex` y ejecutar las migraciones con los datos iniciales:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS delitex CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed
php artisan storage:link
```

`storage:link` crea el acceso directo `public/storage`, necesario para ver las imágenes de los productos. Se ejecuta una vez en cada PC, porque ese acceso directo no se sube a GitHub.

Los datos iniciales crean los roles, las categorías de productos y datos de ejemplo para probar el sistema: clientes, productos con su inventario, pedidos en todas sus etapas (con pagos, producción y entrega) y ventas del último mes. Las fechas se cuentan desde el día en que se ejecuta el seeder, así el dashboard siempre muestra la semana actual.

También se crea un usuario de prueba por rol, todos con la contraseña `delitex123`:

| Rol | Correo |
|---|---|
| Dueña | maria.quispe@delitex.pe |
| Administradora | lucia.rojas@delitex.pe |
| Confeccionista | jorge.taipe@delitex.pe |

Encender el servidor y abrir `http://127.0.0.1:8000`:

```bash
php artisan serve
```

Todo el sistema pide iniciar sesión. Se ingresa con el correo o el DNI y la contraseña; cada usuario puede cambiar sus datos y su contraseña desde **Mi perfil** (menú del usuario, abajo a la izquierda).

## Módulos

| Grupo | Módulos |
|---|---|
| Principal | Dashboard con resumen y gráficos, Reporte de ventas con filtros (PDF y Excel) y Reportes guardados de ventas, pedidos, pagos, inventario y producción |
| Gestión | Clientes, Pedidos (con su seguimiento), Ventas, Producción, Productos, Inventario y alertas de stock, Pagos y Entregas |
| Configuraciones | Roles, Usuarios, Categorías y Mi perfil |

Flujo de un pedido personalizado: se registra el pedido con sus prendas (tipo, talla, color, tela y estampado) y, si el cliente la envía, una imagen de referencia → se imprime su **Ficha de producción** para el taller → se envía a producción y avanza por etapas (corte, confección, estampado o bordado, acabado y control de calidad) → se registran los pagos → se confirma la entrega cuando está pagado → se genera su venta (comprobante), sin volver a cobrar.

Las ventas directas de prendas del catálogo se registran en Ventas y descuentan el stock del producto y de su inventario. Los insumos (telas, hilos, accesorios) son de uso del taller y no se venden.

## Dashboard y reportes

El dashboard muestra las tarjetas de resumen (pedidos activos, producción, stock bajo y saldo por cobrar) y cuatro gráficos hechos con **Chart.js**, cada uno según los módulos que tenga el rol:

| Gráfico | Pregunta que responde | Tipo |
|---|---|---|
| Ventas de los últimos 7 días | ¿Cómo van las ventas esta semana? | Líneas |
| Pedidos por etapa | ¿En qué etapa están los pedidos? | Dona |
| Prendas más pedidas | ¿Qué prendas nos piden más? | Barras |
| Trabajos en el taller | ¿En qué etapa se acumula el trabajo? | Barras |

El **Reporte de ventas** (menú Principal) filtra por rango de fechas, cliente, vendedor, categoría y tipo de venta (directa o de pedido). Muestra el resumen del periodo, el total por día, las ventas por vendedor y el detalle con totales. Con los mismos filtros se descarga en **PDF** (barryvdh/laravel-dompdf) y en **Excel** (maatwebsite/excel).

Chart.js, Bootstrap, los íconos y la letra están guardados dentro del proyecto (`public/js`, `public/css` y `public/fonts`), así el sistema se ve completo aunque no haya internet.

## Aplicación instalable (PWA)

Con el paquete silviolleite/laravelpwa el sistema se puede instalar como aplicación en la PC o en el celular, con el logo de DELITEX y accesos directos a Nuevo pedido, Seguimiento, Producción y Reporte de ventas. Para instalarlo se abre en Chrome o Edge desde `http://127.0.0.1:8000` y se usa el botón **Instalar** de la barra de direcciones (los navegadores solo lo permiten en `localhost`, `127.0.0.1` o con https).

Si se pierde la conexión, se muestra la página **Sin conexión**. La configuración está en `config/laravelpwa.php` y el service worker en `public/serviceworker.js`.

## Pruebas

```bash
php artisan test
```

Comprueban el login, los gráficos del dashboard por rol, los filtros del reporte de ventas, la descarga en PDF y Excel y que cada rol solo entre a lo que le corresponde. Usan una base temporal en memoria, así que no tocan la base `delitex`.

## Permisos por rol

Cada rol tiene marcados los módulos a los que puede entrar (Configuraciones → Roles). El menú y el dashboard muestran solo esos módulos, y si alguien escribe la dirección de otro, el sistema responde «Sin permiso».

| Rol | Módulos |
|---|---|
| Dueña | Todos |
| Administradora | Todos menos Roles |
| Confeccionista | Seguimiento de pedidos (solo consulta), Producción, Productos e Inventario |

Un usuario solo puede asignar roles con los mismos permisos que el suyo o menos, no puede cambiar su propio rol ni eliminarse, y nadie puede quitarle a su propio rol el acceso a Roles.

Después de cada Pull se ejecuta `composer install` (por si hay paquetes nuevos) y, si hay migraciones nuevas, `php artisan migrate` (o `php artisan migrate:fresh --seed` para reconstruir la base desde cero con los datos de ejemplo).

## Estructura principal

| Carpeta | Contenido |
|---|---|
| `database/migrations` | Tablas creadas por niveles a partir del diagrama de clases |
| `database/seeders` | Roles, usuarios de prueba con contraseña, categorías y datos de ejemplo (clientes, productos, pedidos y ventas) |
| `lang/es` | Mensajes de validación en español |
| `app/Models` | Modelos Eloquent con sus relaciones y los métodos del diagrama de clases |
| `app/Http/Controllers` | Controladores del sistema |
| `resources/views/template` | Plantilla padre `administrador.blade.php` |
| `resources/views/partials` | Menú lateral, encabezado, mensajes y modal de cierre de sesión |
| `app/Exports` | Hoja de Excel del reporte de ventas |
| `resources/views/principal` | Dashboard, reporte de ventas (pantalla y PDF) y reportes guardados |
| `resources/views/vendor/laravelpwa` | Página «Sin conexión» de la PWA |
| `config/laravelpwa.php` | Nombre, colores, íconos y accesos directos de la aplicación instalable |
| `public` | Estilos, letra, íconos, Bootstrap, Chart.js (`js/graficos.js` con los colores de los gráficos) y el service worker |
| `tests/Feature` | Pruebas del login, el dashboard y el reporte de ventas |

La revisión del diagrama de clases y el orden de creación de las tablas se encuentran en `doc/uml/DCLASS/Revision_diagrama_clases.md`.
