<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Material;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductionLog;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_consistent_data_in_testing(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(4, Customer::count());
        $this->assertSame(5, Product::count());
        $this->assertSame(5, Material::count());
        $this->assertSame(10, ProductionOrder::withTrashed()->count());
        $this->assertSame(11, ProductionOrderItem::count());
        $this->assertSame(43, OrderStatusHistory::count());
        $this->assertSame(30, ProductionLog::count());
        $this->assertSame(5, StockMovement::count());

        $admin = User::where('email', 'admin@sagara.co.id')->firstOrFail();
        $operator = User::where('email', 'operator@sagara.co.id')->firstOrFail();
        $qc = User::where('email', 'qc@sagara.co.id')->firstOrFail();

        $this->assertSame('Admin Produksi', $admin->name);
        $this->assertTrue($admin->hasRole(UserRole::Admin));
        $this->assertTrue(Hash::check('Admin#2026', $admin->password));
        $this->assertSame('Raka Pratama', $operator->name);
        $this->assertTrue($operator->hasRole(UserRole::Operator));
        $this->assertTrue(Hash::check('Operator#2026', $operator->password));
        $this->assertSame('Sinta Maharani', $qc->name);
        $this->assertTrue($qc->hasRole(UserRole::Qc));
        $this->assertTrue(Hash::check('QC#2026', $qc->password));

        $this->assertDatabaseHas('customers', [
            'code' => 'CUST-001',
            'name' => 'Toko Denim Jaya',
        ]);
        $this->assertDatabaseHas('products', [
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
        ]);
        $this->assertDatabaseHas('materials', [
            'sku' => 'MTL-DNM-14',
            'name' => 'Denim Raw 14 oz',
        ]);

        $material = Material::where('sku', 'MTL-DNM-14')->firstOrFail();
        $this->assertSame('480.00', $material->stock_qty);
        $this->assertSame('150.00', $material->minimum_stock);

        $movement = StockMovement::where('material_id', $material->id)->firstOrFail();
        $this->assertSame(StockMovementType::Masuk, $movement->movement_type);
        $this->assertSame('480.00', $movement->quantity);
        $this->assertSame('0.00', $movement->stock_before);
        $this->assertSame('480.00', $movement->stock_after);

        $statusCounts = ProductionOrder::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $this->assertSame(1, $statusCounts[OrderStatus::Menunggu->value]);
        $this->assertSame(1, $statusCounts[OrderStatus::Cutting->value]);
        $this->assertSame(2, $statusCounts[OrderStatus::Jahit->value]);
        $this->assertSame(1, $statusCounts[OrderStatus::Finishing->value]);
        $this->assertSame(2, $statusCounts[OrderStatus::Qc->value]);
        $this->assertSame(2, $statusCounts[OrderStatus::Selesai->value]);
        $this->assertSame(1, $statusCounts[OrderStatus::Dibatalkan->value]);

        $month = CarbonImmutable::now('Asia/Jakarta')->format('ym');
        $this->assertDatabaseHas('production_orders', [
            'code' => "PRD-{$month}-901",
            'status' => OrderStatus::Cutting->value,
        ]);
        $this->assertDatabaseHas('production_orders', [
            'code' => "PRD-{$month}-906",
            'status' => OrderStatus::Selesai->value,
        ]);

        $completed = ProductionOrder::where('status', OrderStatus::Selesai)->get();
        $this->assertTrue($completed->every(fn (ProductionOrder $order) => $order->completed_at !== null));
        $this->assertTrue($completed->every(fn (ProductionOrder $order) => $order->started_at !== null));
    }

    public function test_demo_seeder_is_idempotent_when_run_twice(): void
    {
        $this->seed(DemoDataSeeder::class);
        $first = $this->snapshotCounts();

        $this->seed(DemoDataSeeder::class);
        $second = $this->snapshotCounts();

        $this->assertSame($first, $second);
        $this->assertSame(10, $second['orders']);
        $this->assertSame(5, $second['movements']);
    }

    public function test_demo_seeder_is_allowed_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(10, ProductionOrder::count());
    }

    public function test_demo_seeder_rejects_production_environment(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('production');

        (new DemoDataSeeder)->run();
    }

    public function test_database_seeder_delegates_to_demo_data_seeder(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(10, ProductionOrder::count());
    }

    /**
     * @return array<string, int>
     */
    private function snapshotCounts(): array
    {
        return [
            'users' => User::count(),
            'customers' => Customer::count(),
            'products' => Product::count(),
            'materials' => Material::count(),
            'orders' => ProductionOrder::withTrashed()->count(),
            'items' => ProductionOrderItem::count(),
            'history' => OrderStatusHistory::count(),
            'logs' => ProductionLog::count(),
            'movements' => StockMovement::count(),
        ];
    }
}
