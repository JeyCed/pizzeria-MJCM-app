<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /** La raíz es la página pública: cualquiera la ve sin iniciar sesión. */
    public function test_root_is_the_public_site(): void
    {
        $this->get('/')->assertOk()->assertSee(config('pizzeria.name'));
    }
}
