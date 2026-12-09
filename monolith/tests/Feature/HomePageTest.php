<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_renders_the_inertia_home_component(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_root_template_uses_indonesian_document_and_brand_title(): void
    {
        $response = $this->get('/');

        $response->assertSee('<html lang="id">', false);
        $response->assertSee('<title>Sagara Denim</title>', false);
        $response->assertSee('id="app"', false);
        $response->assertSee('favicon.svg', false);
    }
}
