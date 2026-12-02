<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Sin iniciar sesión, el sistema manda al login
    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    // La pantalla de inicio de sesión carga para cualquiera
    public function test_la_pantalla_de_login_carga(): void
    {
        $this->get('/login')->assertOk()->assertSee('DELITEX');
    }
}
