<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Enums\UserRole;
use Tests\TestCase;

class DomainEnumTest extends TestCase
{
    public function test_enum_values_match_the_source_application(): void
    {
        $this->assertSame(
            ['admin', 'operator', 'qc'],
            array_map(fn (UserRole $role) => $role->value, UserRole::cases()),
        );
        $this->assertSame(
            ['menunggu', 'cutting', 'jahit', 'finishing', 'qc', 'selesai', 'dibatalkan'],
            array_map(fn (OrderStatus $status) => $status->value, OrderStatus::cases()),
        );
        $this->assertSame(
            ['tinggi', 'normal', 'rendah'],
            array_map(fn (Priority $priority) => $priority->value, Priority::cases()),
        );
        $this->assertSame(
            ['masuk', 'keluar', 'penyesuaian'],
            array_map(fn (StockMovementType $type) => $type->value, StockMovementType::cases()),
        );
        $this->assertSame(
            ['habis', 'kritis', 'menipis', 'aman'],
            array_map(fn (StockStatus $status) => $status->value, StockStatus::cases()),
        );
    }

    public function test_stock_status_thresholds_match_the_source_application(): void
    {
        $this->assertSame(StockStatus::Habis, StockStatus::fromStock(0, 10));
        $this->assertSame(StockStatus::Habis, StockStatus::fromStock(-1, 10));
        $this->assertSame(StockStatus::Kritis, StockStatus::fromStock(5, 10));
        $this->assertSame(StockStatus::Menipis, StockStatus::fromStock(9, 10));
        $this->assertSame(StockStatus::Aman, StockStatus::fromStock(10, 10));
        $this->assertSame(StockStatus::Aman, StockStatus::fromStock(1, 0));
    }
}
