<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignSystemPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function pages(): array
    {
        return [
            'ringkasan' => ['/design-system', 'DesignSystem/Index'],
            'fondasi' => ['/design-system/fondasi', 'DesignSystem/Fondasi'],
            'komponen' => ['/design-system/komponen', 'DesignSystem/Komponen'],
            'pola' => ['/design-system/pola', 'DesignSystem/Pola'],
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/design-system')->assertRedirect('/login');
        $this->get('/design-system/fondasi')->assertRedirect('/login');
        $this->get('/design-system/komponen')->assertRedirect('/login');
        $this->get('/design-system/pola')->assertRedirect('/login');
    }

    #[DataProvider('pages')]
    public function test_design_system_page_renders_expected_inertia_component(
        string $url,
        string $component,
    ): void {
        $response = $this->actingAs(User::factory()->create())->get($url);

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component($component));
    }
}
