<aside class="app-sidebar" id="sidebar" aria-label="Menú principal">
  <a href="{{ route('dashboard.index') }}" class="sidebar-brand">
    <img class="brand-logo" src="{{ asset('images/logo-emblema.svg') }}" alt="Logo DELITEX">
    <span class="brand-name">DELITEX</span>
    <span class="brand-sub">Confecciones deportivas</span>
  </a>

  {{-- Cada enlace aparece solo si el rol del usuario tiene permitido ese módulo --}}
  <nav class="sidebar-nav">
    <p class="nav-section">Principal</p>
    <a href="{{ route('dashboard.index') }}"
       class="sidebar-link {{ request()->is('/') ? 'active' : null }}"
       aria-current="{{ request()->is('/') ? 'page' : null }}">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>
    @can('modulo', 'reportes')
      @php($enReporteVentas = request()->routeIs('reports.sales'))
      <a href="{{ route('reports.sales') }}"
         class="sidebar-link {{ $enReporteVentas ? 'active' : null }}"
         aria-current="{{ $enReporteVentas ? 'page' : null }}">
        <i class="bi bi-graph-up-arrow"></i> Reporte de ventas
      </a>
      <a href="{{ route('reports.index') }}"
         class="sidebar-link {{ request()->is(['reports*']) && ! $enReporteVentas ? 'active' : null }}"
         aria-current="{{ request()->is(['reports*']) && ! $enReporteVentas ? 'page' : null }}">
        <i class="bi bi-file-earmark-bar-graph"></i> Reportes guardados
      </a>
    @endcan

    <p class="nav-section">Gestión</p>
    @can('modulo', 'clientes')
      <a href="{{ route('customers.index') }}"
         class="sidebar-link {{ request()->is(['customers*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['customers*']) ? 'page' : null }}">
        <i class="bi bi-people"></i> Clientes
      </a>
    @endcan
    {{-- Quien registra pedidos ve "Pedidos"; quien solo los consulta ve "Seguimiento de pedidos" (búsqueda por Nº, DNI o RUC) --}}
    @can('modulo', 'pedidos')
      <a href="{{ route('orders.index') }}"
         class="sidebar-link {{ request()->is(['orders*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['orders*']) ? 'page' : null }}">
        <i class="bi bi-clipboard-check"></i> Pedidos
      </a>
    @elsecan('modulo', 'seguimiento')
      <a href="{{ route('orders.index') }}"
         class="sidebar-link {{ request()->is(['orders*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['orders*']) ? 'page' : null }}">
        <i class="bi bi-signpost-split"></i> Seguimiento de pedidos
      </a>
    @endcan
    @can('modulo', 'ventas')
      <a href="{{ route('sales.index') }}"
         class="sidebar-link {{ request()->is(['sales*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['sales*']) ? 'page' : null }}">
        <i class="bi bi-cart3"></i> Ventas
      </a>
    @endcan
    @can('modulo', 'produccion')
      <a href="{{ route('productions.index') }}"
         class="sidebar-link {{ request()->is(['productions*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['productions*']) ? 'page' : null }}">
        <i class="bi bi-scissors"></i> Producción
      </a>
    @endcan
    @can('modulo', 'productos')
      <a href="{{ route('products.index') }}"
         class="sidebar-link {{ request()->is(['products*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['products*']) ? 'page' : null }}">
        <i class="bi bi-boxes"></i> Productos
      </a>
    @endcan
    @can('modulo', 'inventario')
      <a href="{{ route('inventories.index') }}"
         class="sidebar-link {{ request()->is(['inventories*']) && !request()->boolean('alerts') ? 'active' : null }}"
         aria-current="{{ request()->is(['inventories*']) && !request()->boolean('alerts') ? 'page' : null }}">
        <i class="bi bi-box-seam"></i> Inventario
      </a>
      <a href="{{ route('inventories.index', ['alerts' => 1]) }}"
         class="sidebar-link {{ request()->is(['inventories']) && request()->boolean('alerts') ? 'active' : null }}"
         aria-current="{{ request()->is(['inventories']) && request()->boolean('alerts') ? 'page' : null }}">
        <i class="bi bi-exclamation-triangle"></i> Alertas de stock
      </a>
    @endcan
    @can('modulo', 'pagos')
      <a href="{{ route('payments.index') }}"
         class="sidebar-link {{ request()->is(['payments*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['payments*']) ? 'page' : null }}">
        <i class="bi bi-cash-coin"></i> Pagos
      </a>
    @endcan
    @can('modulo', 'entregas')
      <a href="{{ route('deliveries.index') }}"
         class="sidebar-link {{ request()->is(['deliveries*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['deliveries*']) ? 'page' : null }}">
        <i class="bi bi-truck"></i> Entregas
      </a>
    @endcan

    @if (auth()->user()->puede('roles') || auth()->user()->puede('usuarios') || auth()->user()->puede('categorias'))
      <p class="nav-section">Configuraciones</p>
    @endif
    @can('modulo', 'roles')
      <a href="{{ route('roles.index') }}"
         class="sidebar-link {{ request()->is(['roles*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['roles*']) ? 'page' : null }}">
        <i class="bi bi-shield-check"></i> Roles
      </a>
    @endcan
    @can('modulo', 'usuarios')
      <a href="{{ route('users.index') }}"
         class="sidebar-link {{ request()->is(['users*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['users*']) ? 'page' : null }}">
        <i class="bi bi-person-gear"></i> Usuarios
      </a>
    @endcan
    @can('modulo', 'categorias')
      <a href="{{ route('categories.index') }}"
         class="sidebar-link {{ request()->is(['categories*']) ? 'active' : null }}"
         aria-current="{{ request()->is(['categories*']) ? 'page' : null }}">
        <i class="bi bi-tags"></i> Categorías
      </a>
    @endcan
  </nav>

  <div class="sidebar-user dropup">
    <button class="user-card dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
      {{-- Datos del usuario que inició sesión --}}
      <span class="avatar soft-rosa">{{ auth()->user()->iniciales() }}</span>
      <span class="user-info">
        <span class="user-name d-block text-truncate">{{ auth()->user()->name }}</span>
        <span class="user-email d-block text-truncate">{{ auth()->user()->email }}</span>
      </span>
      <i class="bi bi-chevron-expand"></i>
    </button>
    <ul class="dropdown-menu">
      <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Mi perfil</a></li>
      <li><a class="dropdown-item" href="{{ route('profile.edit') }}#password"><i class="bi bi-key"></i> Cambiar contraseña</a></li>
      <li><hr class="dropdown-divider"></li>
      <li>
        <button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#logoutModal">
          <i class="bi bi-box-arrow-right"></i> Cerrar sesión
        </button>
      </li>
    </ul>
  </div>
  {{-- El menú recuerda hasta dónde se había bajado: al abrir otra pantalla no vuelve arriba.
       Va al final del menú (y no en app.js) para que se acomode con su alto real, antes de que la pantalla se dibuje. --}}
  <script>
    (() => {
      const menu = document.querySelector('.sidebar-nav');
      const guardado = sessionStorage.getItem('delitex-menu-scroll');
      if (guardado !== null) {
        menu.scrollTop = Number(guardado);
      }
      // Si la opción de la pantalla actual quedó fuera de vista, se muestra
      menu.querySelector('.sidebar-link.active')?.scrollIntoView({ block: 'nearest' });
      const guardar = () => sessionStorage.setItem('delitex-menu-scroll', menu.scrollTop);
      menu.addEventListener('click', guardar);
      window.addEventListener('pagehide', guardar);
    })();
  </script>
</aside>
