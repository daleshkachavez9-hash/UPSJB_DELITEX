{{-- Páginas de una lista: solo aparece si hay más de una página (15 registros por página) --}}
@if ($registros->hasPages())
  <div class="paginacion-delitex">
    {{ $registros->links() }}
  </div>
@endif
