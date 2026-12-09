<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignSystemPagesTest extends TestCase
{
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

    #[DataProvider('pages')]
    public function test_design_system_page_renders_expected_inertia_component(
        string $url,
        string $component,
    ): void {
        $response = $this->get($url);

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component($component));
    }
}
