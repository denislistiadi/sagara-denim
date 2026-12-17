<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_terminal_statuses_are_recognized(): void
    {
        $this->assertTrue(OrderStatus::Selesai->isTerminal());
        $this->assertTrue(OrderStatus::Dibatalkan->isTerminal());

        foreach (OrderStatus::activeStages() as $stage) {
            $this->assertFalse($stage->isTerminal());
        }

        $this->assertFalse(OrderStatus::Menunggu->isTerminal());
        $this->assertFalse(OrderStatus::Cutting->isTerminal());
        $this->assertFalse(OrderStatus::Jahit->isTerminal());
        $this->assertFalse(OrderStatus::Finishing->isTerminal());
        $this->assertFalse(OrderStatus::Qc->isTerminal());
    }

    public function test_active_stages_exclude_waiting_and_terminal_statuses(): void
    {
        $this->assertSame(
            [
                OrderStatus::Cutting,
                OrderStatus::Jahit,
                OrderStatus::Finishing,
                OrderStatus::Qc,
            ],
            OrderStatus::activeStages(),
        );
    }
}
