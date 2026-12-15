<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $qc;

    private Customer $customer;

    private Product $product;

    private Product $secondProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser('Admin Produksi', 'admin@sagara.test', UserRole::Admin);
        $this->operator = $this->makeUser('Raka Pratama', 'operator@sagara.test', UserRole::Operator);
        $this->qc = $this->makeUser('QC Produksi', 'qc@sagara.test', UserRole::Qc);

        $this->customer = Customer::create([
            'code' => 'CUST-DENIM',
            'name' => 'Toko Denim Jaya',
            'is_active' => true,
        ]);
        $this->product = Product::create([
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
            'size' => '32',
            'color' => 'Indigo',
            'is_active' => true,
        ]);
        $this->secondProduct = Product::create([
            'code' => 'MDL-STRAIGHT-34',
            'name' => 'Jeans Straight',
            'size' => '34',
            'color' => 'Blue',
            'is_active' => true,
        ]);
    }

    public function test_operator_forward_flow_and_timestamps(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder(quantity: 20);

        $started = $this->transition($orderId, 'menunggu', 'cutting');
        $started->assertOk();
        $this->assertSame('cutting', $started->json('status'));
        $this->assertNotNull($started->json('started_at'));
        $this->assertSame(
            $this->operator->id,
            $started->json('status_history.0.changed_by.id'),
        );

        foreach ([
            ['cutting', 'jahit', 20],
            ['jahit', 'finishing', 20],
            ['finishing', 'qc', 20],
        ] as [$stage, $nextStage, $output]) {
            $logged = $this->addLog($orderId, $output);
            $logged->assertCreated();
            $logs = $logged->json('production_logs');
            $this->assertSame($stage, end($logs)['stage']);
            $this->transition($orderId, $stage, $nextStage)->assertOk();
        }

        $beforeFinish = $this->getJson("/perintah-produksi/{$orderId}");
        $beforeFinish->assertOk();
        $this->assertSame('qc', $beforeFinish->json('status'));
        $this->assertNull($beforeFinish->json('completed_at'));
        $this->assertSame(0, $beforeFinish->json('progress'));

        $this->transition($orderId, 'qc', 'selesai')->assertForbidden();

        $this->actingAs($this->qc);
        $this->addLog($orderId, 20)->assertCreated();

        $finished = $this->transition($orderId, 'qc', 'selesai');
        $finished->assertOk();
        $this->assertSame('selesai', $finished->json('status'));
        $this->assertNotNull($finished->json('completed_at'));
        $this->assertSame(100, $finished->json('progress'));
        $this->assertSame(
            ['menunggu', 'cutting', 'jahit', 'finishing', 'qc', 'selesai'],
            array_column($finished->json('status_history'), 'to_status'),
        );
    }

    public function test_transition_requires_current_stage_log(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder();
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $blocked = $this->transition($orderId, 'cutting', 'jahit');
        $blocked->assertConflict();
        $this->assertStringContainsString(
            'Catat minimal satu log tahap Cutting',
            $blocked->json('detail'),
        );

        $this->addLog($orderId, 20)->assertCreated();
        $this->transition($orderId, 'cutting', 'jahit')->assertOk();
    }

    public function test_invalid_and_stale_transitions(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder();

        $invalid = $this->transition($orderId, 'menunggu', 'jahit');
        $invalid->assertConflict();
        $this->assertStringContainsString('tidak diizinkan', $invalid->json('detail'));

        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();
        $stale = $this->transition($orderId, 'menunggu', 'cutting');
        $stale->assertConflict();
        $this->assertSame(
            'Status perintah sudah berubah. Muat ulang data.',
            $stale->json('detail'),
        );
    }

    public function test_qc_rework_requires_notes_and_log(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->advanceToQc(quantity: 20);

        $this->actingAs($this->qc);
        $missingLog = $this->transition($orderId, 'qc', 'jahit', notes: 'Rework');
        $missingLog->assertConflict();
        $this->assertStringContainsString('log tahap QC', $missingLog->json('detail'));

        $this->addLog($orderId, 10, 10)->assertCreated();

        $missingNotes = $this->transition($orderId, 'qc', 'jahit');
        $missingNotes->assertStatus(422);
        $this->assertStringContainsString('Alasan wajib diisi', $missingNotes->json('detail'));

        $reworked = $this->transition($orderId, 'qc', 'jahit', notes: 'Jahitan miring.');
        $reworked->assertOk();
        $this->assertSame('jahit', $reworked->json('status'));
        $this->assertSame('Jahitan miring.', $reworked->json('status_history.5.notes'));

        $reset = $this->getJson("/perintah-produksi/{$orderId}");
        $this->assertSame(0, $reset->json('progress'));
        $this->assertSame(10, $reset->json('workflow_summary.stage_input'));

        $this->actingAs($this->operator);
        $this->addLog($orderId, 5)->assertCreated();
        $progressed = $this->getJson("/perintah-produksi/{$orderId}");
        $this->assertSame(50, $progressed->json('progress'));
    }

    public function test_qc_can_rework_to_finishing(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->advanceToQc(quantity: 20);

        $this->actingAs($this->qc);
        $this->addLog($orderId, 10, 10)->assertCreated();
        $reworked = $this->transition(
            $orderId,
            'qc',
            'finishing',
            notes: 'Perbaikan finishing.',
        );

        $reworked->assertOk();
        $this->assertSame('finishing', $reworked->json('status'));
        $this->assertSame(10, $reworked->json('workflow_summary.stage_input'));
    }

    public function test_cancel_rules(): void
    {
        $this->actingAs($this->operator);
        $waitingId = $this->createOrder();

        $missingReason = $this->transition($waitingId, 'menunggu', 'dibatalkan');
        $missingReason->assertStatus(422);

        $cancelled = $this->transition(
            $waitingId,
            'menunggu',
            'dibatalkan',
            notes: 'Salah input.',
        );
        $cancelled->assertOk();
        $this->assertSame('dibatalkan', $cancelled->json('status'));

        $activeId = $this->createOrder();
        $this->transition($activeId, 'menunggu', 'cutting')->assertOk();
        $this->transition(
            $activeId,
            'cutting',
            'dibatalkan',
            notes: 'Batal.',
        )->assertForbidden();

        $this->actingAs($this->admin);
        $this->transition(
            $activeId,
            'cutting',
            'dibatalkan',
            notes: 'Batal oleh admin.',
        )->assertOk();
    }

    public function test_transition_role_matrix(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder();
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();
        $this->addLog($orderId, 20)->assertCreated();
        $this->transition($orderId, 'cutting', 'jahit')->assertOk();

        $this->actingAs($this->qc);
        $forbidden = $this->transition($orderId, 'jahit', 'finishing');
        $forbidden->assertForbidden();
        $this->assertSame(
            'Anda tidak memiliki akses untuk aksi ini.',
            $forbidden->json('detail'),
        );
    }

    public function test_log_validation(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder(quantity: 20);
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $this->addLog($orderId, 0, 0)->assertStatus(422);

        $tomorrow = Carbon::now()->addDay()->toDateString();
        $future = $this->addLog($orderId, 5, logDate: $tomorrow);
        $future->assertStatus(422);
        $this->assertStringContainsString('melewati hari ini', $future->json('detail'));

        $over = $this->addLog($orderId, 21);
        $over->assertStatus(422);
        $this->assertStringContainsString('melebihi sisa', $over->json('detail'));

        $rejectHere = $this->addLog($orderId, 5, 3);
        $rejectHere->assertStatus(422);
        $this->assertStringContainsString(
            'Reject hanya dapat dicatat pada tahap QC',
            $rejectHere->json('detail'),
        );

        $first = $this->addLog($orderId, 5, 0, 1);
        $first->assertCreated();
        $this->assertSame(
            $this->operator->id,
            $first->json('production_logs.0.created_by.id'),
        );
        $this->assertSame(1, $first->json('production_logs.0.scrap_qty'));
        $this->assertSame(25, $first->json('progress'));

        $second = $this->addLog($orderId, 14);
        $second->assertCreated();
        $this->assertSame(95, $second->json('progress'));

        $this->addLog($orderId, 1)->assertStatus(422);
    }

    public function test_transition_requires_full_stage_accounting(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder(quantity: 20);
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $this->addLog($orderId, 5)->assertCreated();

        $blocked = $this->transition($orderId, 'cutting', 'jahit');
        $blocked->assertConflict();
        $this->assertStringContainsString(
            'Akuntansi tahap Cutting belum lengkap',
            $blocked->json('detail'),
        );
        $this->assertStringContainsString('5 dari 20 pcs', $blocked->json('detail'));

        $this->addLog($orderId, 0, 0, 15)->assertCreated();
        $moved = $this->transition($orderId, 'cutting', 'jahit');
        $moved->assertOk();
        $this->assertSame(5, $moved->json('workflow_summary.stage_input'));
    }

    public function test_scrap_is_final_and_zero_input_stages_can_advance(): void
    {
        $this->actingAs($this->admin);
        $orderId = $this->createOrder(quantity: 10);
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $this->addLog($orderId, 0, 0, 10)->assertCreated();
        $this->transition($orderId, 'cutting', 'jahit')->assertOk();

        $atJahit = $this->getJson("/perintah-produksi/{$orderId}");
        $this->assertSame(0, $atJahit->json('workflow_summary.stage_input'));
        $this->assertFalse($atJahit->json('workflow_summary.stage_complete'));
        $this->assertSame(0, $atJahit->json('workflow_summary.final_output'));

        $this->transition($orderId, 'jahit', 'finishing')->assertOk();

        $blockedLog = $this->addLog($orderId, 1);
        $blockedLog->assertConflict();
        $this->assertStringContainsString('tidak memiliki input', $blockedLog->json('detail'));

        $this->transition($orderId, 'finishing', 'qc')->assertOk();
        $cannotComplete = $this->transition($orderId, 'qc', 'selesai');
        $cannotComplete->assertConflict();
        $this->assertStringContainsString(
            'Output final masih nol',
            $cannotComplete->json('detail'),
        );
    }

    public function test_completion_reconciles_loss_and_requires_reason(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->advanceToQc(quantity: 20);

        $this->actingAs($this->qc);
        $this->addLog($orderId, 15, 5)->assertCreated();

        $detail = $this->getJson("/perintah-produksi/{$orderId}");
        $this->assertSame(15, $detail->json('workflow_summary.final_output'));
        $this->assertSame(5, $detail->json('workflow_summary.final_loss'));

        $missingReason = $this->transition($orderId, 'qc', 'selesai');
        $missingReason->assertStatus(422);
        $this->assertStringContainsString('kehilangan 5 pcs', $missingReason->json('detail'));

        $finished = $this->transition(
            $orderId,
            'qc',
            'selesai',
            notes: '5 pcs reject tidak dapat diperbaiki.',
        );
        $finished->assertOk();
        $this->assertSame('selesai', $finished->json('status'));
        $this->assertSame(5, $finished->json('workflow_summary.final_loss'));
    }

    public function test_log_role_and_stage_rules(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder();
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $this->actingAs($this->qc);
        $this->addLog($orderId, 5)->assertForbidden();

        $this->actingAs($this->admin);
        $this->addLog($orderId, 20)->assertCreated();

        $cancelledId = $this->createOrder();
        $this->transition(
            $cancelledId,
            'menunggu',
            'dibatalkan',
            notes: 'Batal.',
        )->assertOk();

        $this->addLog($cancelledId, 5)->assertConflict();
    }

    public function test_update_and_archive_guards(): void
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder();

        $this->patchJson("/perintah-produksi/{$orderId}", ['priority' => 'tinggi'])
            ->assertOk();

        $this->patchJson("/perintah-produksi/{$orderId}", [
            'items' => [[
                'product_id' => $this->secondProduct->id,
                'quantity' => 15,
            ]],
        ])->assertOk();

        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        $this->patchJson("/perintah-produksi/{$orderId}", ['deadline' => '2026-12-01'])
            ->assertOk();

        $this->patchJson("/perintah-produksi/{$orderId}", [
            'items' => [[
                'product_id' => $this->product->id,
                'quantity' => 10,
            ]],
        ])->assertConflict();

        $this->deleteJson("/perintah-produksi/{$orderId}")->assertForbidden();

        $this->actingAs($this->admin);
        $this->deleteJson("/perintah-produksi/{$orderId}")->assertConflict();

        $this->transition(
            $orderId,
            'cutting',
            'dibatalkan',
            notes: 'Batal.',
        )->assertOk();

        $this->patchJson("/perintah-produksi/{$orderId}", ['priority' => 'rendah'])
            ->assertConflict();

        $this->deleteJson("/perintah-produksi/{$orderId}")->assertOk();
    }

    public function test_archived_order_cannot_transition_or_log(): void
    {
        $this->actingAs($this->admin);
        $order = $this->seedOrder(
            code: 'PRD-2612-900',
            status: OrderStatus::Selesai,
            quantity: 20,
        );

        $this->deleteJson("/perintah-produksi/{$order->id}")->assertOk();

        $this->transition((string) $order->id, 'selesai', 'dibatalkan')
            ->assertNotFound();
        $this->addLog((string) $order->id, 1)->assertNotFound();
    }

    public function test_new_endpoints_require_authentication(): void
    {
        $this->getJson('/antrean-produksi')->assertUnauthorized();

        $this->patchJson(
            '/perintah-produksi/00000000-0000-0000-0000-000000000000/status',
            ['expected_status' => 'menunggu', 'to_status' => 'cutting'],
        )->assertUnauthorized();

        $this->postJson(
            '/perintah-produksi/00000000-0000-0000-0000-000000000000/logs',
            ['output_qty' => 1, 'reject_qty' => 0],
        )->assertUnauthorized();
    }

    private function createOrder(int $quantity = 20, string $priority = 'normal'): string
    {
        $response = $this->postJson('/perintah-produksi', [
            'customer_id' => $this->customer->id,
            'pic_id' => null,
            'priority' => $priority,
            'deadline' => '2026-11-12',
            'notes' => null,
            'items' => [[
                'product_id' => $this->product->id,
                'quantity' => $quantity,
            ]],
        ]);

        $response->assertCreated();

        return $response->json('id');
    }

    private function transition(
        string $orderId,
        string $expected,
        string $target,
        ?string $notes = null,
    ): TestResponse {
        $payload = [
            'expected_status' => $expected,
            'to_status' => $target,
        ];

        if ($notes !== null) {
            $payload['notes'] = $notes;
        }

        return $this->patchJson(
            "/perintah-produksi/{$orderId}/status",
            $payload,
        );
    }

    private function addLog(
        string $orderId,
        int $outputQty,
        int $rejectQty = 0,
        int $scrapQty = 0,
        ?string $logDate = null,
    ): TestResponse {
        $payload = [
            'output_qty' => $outputQty,
            'reject_qty' => $rejectQty,
            'scrap_qty' => $scrapQty,
        ];

        if ($logDate !== null) {
            $payload['log_date'] = $logDate;
        }

        return $this->postJson(
            "/perintah-produksi/{$orderId}/logs",
            $payload,
        );
    }

    private function advanceToQc(int $quantity = 20): string
    {
        $this->actingAs($this->operator);
        $orderId = $this->createOrder(quantity: $quantity);
        $this->transition($orderId, 'menunggu', 'cutting')->assertOk();

        foreach ([
            ['cutting', 'jahit'],
            ['jahit', 'finishing'],
            ['finishing', 'qc'],
        ] as [$stage, $nextStage]) {
            $this->addLog($orderId, $quantity)->assertCreated();
            $this->transition($orderId, $stage, $nextStage)->assertOk();
        }

        return $orderId;
    }

    private function seedOrder(
        string $code,
        OrderStatus $status,
        int $quantity,
    ): ProductionOrder {
        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $this->customer->id,
            'pic_id' => $this->admin->id,
            'status' => $status,
            'priority' => Priority::Normal,
            'total_quantity' => $quantity,
        ]);

        ProductionOrderItem::create([
            'production_order_id' => $order->id,
            'product_id' => $this->product->id,
            'quantity' => $quantity,
        ]);

        return $order;
    }

    private function makeUser(string $name, string $email, UserRole $role): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'is_active' => true,
            'password' => 'KataSandi#2026',
        ]);
    }
}
