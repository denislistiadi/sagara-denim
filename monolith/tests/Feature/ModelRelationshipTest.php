<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Priority;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Material;
use App\Models\OrderCodeSequence;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_models_use_uuid_primary_keys(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        $material = $this->createMaterial();
        $order = $this->createOrder($user, $customer);

        foreach ([$user, $customer, $product, $material, $order] as $model) {
            $this->assertTrue(
                Str::isUuid((string) $model->getKey()),
                class_basename($model).' tidak memakai UUID.',
            );
        }
    }

    public function test_enum_and_scalar_casts_are_applied(): void
    {
        $user = User::factory()->admin()->create();
        $material = $this->createMaterial();
        $order = $this->createOrder($user, null);

        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertSame(OrderStatus::Menunggu, $order->status);
        $this->assertSame(Priority::Normal, $order->priority);
        $this->assertSame(10, $order->total_quantity);
        $this->assertSame('2026-12-31', $order->deadline->format('Y-m-d'));
        $this->assertSame('10.50', $material->stock_qty);
        $this->assertSame('2.00', $material->minimum_stock);
        $this->assertTrue($material->is_active);

        $log = ProductionLog::create([
            'production_order_id' => $order->id,
            'stage' => OrderStatus::Cutting,
            'log_date' => '2026-12-01',
            'output_qty' => 5,
            'reject_qty' => 1,
            'scrap_qty' => 0,
            'created_by_id' => $user->id,
        ]);

        $this->assertSame(OrderStatus::Cutting, $log->stage);
        $this->assertSame('2026-12-01', $log->log_date->format('Y-m-d'));
        $this->assertSame(5, $log->output_qty);
        $this->assertSame(1, $log->reject_qty);
        $this->assertSame(0, $log->scrap_qty);
    }

    public function test_production_order_relations_can_be_traversed(): void
    {
        $user = User::factory()->qc()->create();
        $customer = $this->createCustomer();
        $product = $this->createProduct();
        $material = $this->createMaterial();
        $order = $this->createOrder($user, $customer);

        $item = $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 10,
        ]);

        $history = $order->statusHistory()->create([
            'from_status' => null,
            'to_status' => OrderStatus::Menunggu,
            'changed_by_id' => $user->id,
            'notes' => 'Perintah produksi dibuat.',
        ]);

        $log = $order->productionLogs()->create([
            'stage' => OrderStatus::Cutting,
            'log_date' => '2026-12-01',
            'output_qty' => 10,
            'created_by_id' => $user->id,
        ]);

        $movement = StockMovement::create([
            'material_id' => $material->id,
            'movement_type' => StockMovementType::Masuk,
            'quantity' => '5.00',
            'stock_before' => '10.50',
            'stock_after' => '15.50',
            'created_by_id' => $user->id,
        ]);

        $this->assertTrue($order->customer->is($customer));
        $this->assertTrue($order->pic->is($user));
        $this->assertTrue($order->createdBy->is($user));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertTrue($history->order->is($order));
        $this->assertTrue($history->changedBy->is($user));
        $this->assertTrue($log->order->is($order));
        $this->assertTrue($log->createdBy->is($user));
        $this->assertTrue($movement->material->is($material));
        $this->assertTrue($movement->createdBy->is($user));

        $this->assertTrue($customer->productionOrders->first()->is($order));
        $this->assertTrue($product->productionOrderItems->first()->is($item));
        $this->assertTrue($material->movements->first()->is($movement));
        $this->assertTrue($user->picProductionOrders->first()->is($order));
        $this->assertTrue($user->createdProductionOrders->first()->is($order));
        $this->assertTrue($user->orderStatusHistories->first()->is($history));
        $this->assertTrue($user->productionLogs->first()->is($log));
        $this->assertTrue($user->stockMovements->first()->is($movement));
    }

    public function test_production_order_uses_soft_deletes(): void
    {
        $order = $this->createOrder(User::factory()->create(), null);

        $order->delete();

        $this->assertSoftDeleted('production_orders', ['id' => $order->id]);
        $this->assertSame(0, ProductionOrder::count());
        $this->assertSame(1, ProductionOrder::withTrashed()->count());
    }

    public function test_append_only_models_do_not_have_updated_at(): void
    {
        $models = [
            [new OrderStatusHistory, 'order_status_history'],
            [new ProductionLog, 'production_logs'],
            [new StockMovement, 'stock_movements'],
        ];

        foreach ($models as [$model, $table]) {
            $this->assertNull($model->getUpdatedAtColumn(), class_basename($model));
            $this->assertFalse(Schema::hasColumn($table, 'updated_at'), $table);
        }
    }

    public function test_user_has_role_helper_accepts_multiple_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->create();

        $this->assertTrue($admin->hasRole(UserRole::Admin));
        $this->assertTrue($admin->hasRole(UserRole::Operator, UserRole::Admin));
        $this->assertFalse($admin->hasRole(UserRole::Operator, UserRole::Qc));
        $this->assertTrue($operator->hasRole(UserRole::Operator));
        $this->assertFalse($operator->hasRole(UserRole::Admin));
    }

    public function test_order_code_sequence_uses_period_as_primary_key(): void
    {
        $sequence = OrderCodeSequence::create([
            'period' => '2612',
            'last_number' => 5,
        ]);

        $this->assertSame('2612', $sequence->getKey());
        $this->assertSame('2612', $sequence->period);
        $this->assertSame(5, $sequence->last_number);
        $this->assertNotNull($sequence->updated_at);

        $sequence->update(['last_number' => 6]);

        $this->assertSame(6, $sequence->fresh()->last_number);
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'code' => 'CUST-TEST',
            'name' => 'Toko Uji',
            'phone' => '0812-0000-0000',
            'email' => 'toko@uji.test',
            'address' => 'Bandung',
            'is_active' => true,
        ]);
    }

    private function createProduct(): Product
    {
        return Product::create([
            'code' => 'MDL-TEST',
            'name' => 'Jeans Uji',
            'size' => '32',
            'color' => 'Indigo',
            'description' => 'Produk untuk pengujian.',
            'is_active' => true,
        ]);
    }

    private function createMaterial(): Material
    {
        return Material::create([
            'sku' => 'MTL-TEST',
            'name' => 'Denim Uji',
            'category' => 'Kain',
            'unit' => 'meter',
            'stock_qty' => '10.50',
            'minimum_stock' => '2.00',
            'is_active' => true,
        ]);
    }

    private function createOrder(
        User $user,
        ?Customer $customer,
        OrderStatus $status = OrderStatus::Menunggu,
        Priority $priority = Priority::Normal,
    ): ProductionOrder {
        return ProductionOrder::create([
            'code' => 'PRD-2612-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'customer_id' => $customer?->id,
            'pic_id' => $user->id,
            'created_by_id' => $user->id,
            'status' => $status,
            'priority' => $priority,
            'deadline' => '2026-12-31',
            'total_quantity' => 10,
        ]);
    }
}
