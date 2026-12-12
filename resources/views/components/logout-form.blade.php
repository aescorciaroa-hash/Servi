{{-- Formulario oculto para cerrar sesión (botones del menú y bloqueo por inactividad) --}}
@auth
    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
        @csrf
        <input type="hidden" name="reason" value="logout">
    </form>
@endauth
