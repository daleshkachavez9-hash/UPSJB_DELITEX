// Service worker de DELITEX (PWA).
// Guarda en la caché los estilos, scripts, letras e imágenes del sistema para que carguen rápido,
// y muestra la página "Sin conexión" cuando no hay internet.
// Las pantallas (pedidos, ventas, pagos...) siempre se piden al servidor para que los datos estén al día.

// Si se cambia la lista de archivos, subir la versión (delitex-v2, delitex-v3...)
const CACHE = 'delitex-v3';

const ARCHIVOS = [
    '/offline',
    '/css/custom.css',
    '/css/bootstrap-icons.min.css',
    '/css/fonts/bootstrap-icons.woff2',
    '/fonts/nunito-latin.woff2',
    '/js/bootstrap.bundle.min.js',
    '/js/app.js',
    '/js/buscador.js',
    '/js/chart.umd.min.js',
    '/js/graficos.js',
    '/images/favicon.svg',
    '/images/logo-emblema.svg',
    '/images/logo-delitex.svg',
    '/images/icons/icon-192x192.png',
    '/images/icons/icon-512x512.png',
];

// Al instalar: se guardan los archivos en la caché
self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ARCHIVOS)));
});

// Al activar: se borran las cachés de versiones anteriores
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((nombres) => Promise.all(
                nombres.filter((nombre) => nombre !== CACHE).map((nombre) => caches.delete(nombre))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const peticion = event.request;
    const url = new URL(peticion.url);

    // Formularios (POST, PUT, DELETE) y archivos de otros sitios van directo, sin caché
    if (peticion.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Pantallas del sistema: primero el servidor; si no hay conexión, la página "Sin conexión"
    if (peticion.mode === 'navigate') {
        event.respondWith(fetch(peticion).catch(() => caches.match('/offline')));
        return;
    }

    // Estilos, scripts, letras e imágenes: se usan desde la caché y se actualizan por detrás
    if (/^\/(css|js|fonts|images)\//.test(url.pathname)) {
        event.respondWith(
            caches.open(CACHE).then((cache) => cache.match(peticion).then((guardado) => {
                const nuevo = fetch(peticion).then((respuesta) => {
                    if (respuesta.ok) {
                        cache.put(peticion, respuesta.clone());
                    }
                    return respuesta;
                }).catch(() => guardado);

                return guardado || nuevo;
            }))
        );
    }
});
