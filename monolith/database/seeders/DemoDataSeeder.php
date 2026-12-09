<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\Priority;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    /**
     * Tahap yang dapat menjadi tujuan rework dari QC.
     *
     * @var array<int, OrderStatus>
     */
    private const REWORK_TARGETS = [
        OrderStatus::Jahit,
        OrderStatus::Finishing,
    ];

    /**
     * @var array<int, array<string, string|null>>
     */
    private const CUSTOMERS = [
        [
            'code' => 'CUST-001',
            'name' => 'Toko Denim Jaya',
            'phone' => '0812-1111-2201',
            'email' => 'halo@denimjaya.test',
            'address' => 'Bandung',
        ],
        [
            'code' => 'CUST-002',
            'name' => 'Butik Rasa',
            'phone' => '0812-1111-2202',
            'email' => 'halo@butikrasa.test',
            'address' => 'Jakarta',
        ],
        [
            'code' => 'CUST-003',
            'name' => 'CV Kain Nusantara',
            'phone' => '0812-1111-2203',
            'email' => 'produksi@kainnusantara.test',
            'address' => 'Solo',
        ],
        [
            'code' => 'CUST-004',
            'name' => 'Distro Loka',
            'phone' => '0812-1111-2204',
            'email' => 'halo@distroloka.test',
            'address' => 'Yogyakarta',
        ],
    ];

    /**
     * @var array<int, array<string, string|null>>
     */
    private const PRODUCTS = [
        [
            'code' => 'MDL-SLIM-32',
            'name' => 'Jeans Slim Fit',
            'size' => '32',
            'color' => 'Indigo',
            'description' => 'Potongan slim dengan denim 14 oz.',
        ],
        [
            'code' => 'MDL-STRAIGHT-34',
            'name' => 'Jeans Straight',
            'size' => '34',
            'color' => 'Indigo',
            'description' => 'Potongan lurus klasik.',
        ],
        [
            'code' => 'MDL-BOYFRIEND-28',
            'name' => 'Jeans Boyfriend',
            'size' => '28',
            'color' => 'Light Blue',
            'description' => 'Potongan longgar.',
        ],
        [
            'code' => 'MDL-SKINNY-30',
            'name' => 'Jeans Skinny',
            'size' => '30',
            'color' => 'Black',
            'description' => 'Potongan ketat dengan stretch.',
        ],
        [
            'code' => 'MDL-RELAXED-36',
            'name' => 'Jeans Relaxed',
            'size' => '36',
            'color' => 'Indigo',
            'description' => 'Potongan santai untuk stok internal.',
        ],
    ];

    /**
     * @var array<int, array<string, string>>
     */
    private const MATERIALS = [
        [
            'sku' => 'MTL-DNM-14',
            'name' => 'Denim Raw 14 oz',
            'category' => 'Kain',
            'unit' => 'meter',
            'stock_qty' => '480',
            'minimum_stock' => '150',
        ],
        [
            'sku' => 'MTL-DNM-12',
            'name' => 'Denim Stretch 12 oz',
            'category' => 'Kain',
            'unit' => 'meter',
            'stock_qty' => '45',
            'minimum_stock' => '120',
        ],
        [
            'sku' => 'MTL-BNG-01',
            'name' => 'Benang Jahit Navy',
            'category' => 'Benang',
            'unit' => 'roll',
            'stock_qty' => '84',
            'minimum_stock' => '30',
        ],
        [
            'sku' => 'MTL-KNC-01',
            'name' => 'Kancing Tembaga',
            'category' => 'Aksesoris',
            'unit' => 'pcs',
            'stock_qty' => '1200',
            'minimum_stock' => '400',
        ],
        [
            'sku' => 'MTL-LBL-01',
            'name' => 'Label Kulit',
            'category' => 'Aksesoris',
            'unit' => 'pcs',
            'stock_qty' => '240',
            'minimum_stock' => '100',
        ],
    ];

    /**
     * @var array<int, array<string, mixed>>
     */
    private const ORDERS = [
        [
            'code_index' => 1,
            'customer_code' => 'CUST-001',
            'items' => [
                ['product_code' => 'MDL-SLIM-32', 'quantity' => 80],
                ['product_code' => 'MDL-SKINNY-30', 'quantity' => 40],
            ],
            'status' => OrderStatus::Cutting,
            'priority' => Priority::Tinggi,
            'deadline_offset' => 2,
            'pic_role' => 'operator',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 70,
                    'reject_qty' => 0,
                    'scrap_qty' => 5,
                    'days_ago' => 0,
                    'complete' => false,
                    'notes' => 'Cutting panel depan dan belakang.',
                ],
            ],
            'notes' => 'Pesanan toko untuk rilis akhir pekan.',
            'cancel_reason' => null,
        ],
        [
            'code_index' => 2,
            'customer_code' => 'CUST-002',
            'items' => [
                ['product_code' => 'MDL-STRAIGHT-34', 'quantity' => 80],
            ],
            'status' => OrderStatus::Jahit,
            'priority' => Priority::Tinggi,
            'deadline_offset' => 3,
            'pic_role' => 'operator',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 76,
                    'reject_qty' => 0,
                    'scrap_qty' => 4,
                    'days_ago' => 4,
                    'complete' => true,
                    'notes' => 'Cutting selesai, 4 pcs kain cacat discrap.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 40,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 0,
                    'complete' => false,
                    'notes' => 'Jahit badan dan kantong.',
                ],
            ],
            'notes' => null,
            'cancel_reason' => null,
        ],
        [
            'code_index' => 3,
            'customer_code' => 'CUST-003',
            'items' => [
                ['product_code' => 'MDL-BOYFRIEND-28', 'quantity' => 64],
            ],
            'status' => OrderStatus::Finishing,
            'priority' => Priority::Normal,
            'deadline_offset' => 4,
            'pic_role' => 'operator',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 63,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 6,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 62,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 4,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 50,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 0,
                    'complete' => false,
                    'notes' => 'Pemasangan kancing dan label.',
                ],
            ],
            'notes' => null,
            'cancel_reason' => null,
        ],
        [
            'code_index' => 4,
            'customer_code' => 'CUST-004',
            'items' => [
                ['product_code' => 'MDL-SKINNY-30', 'quantity' => 150],
            ],
            'status' => OrderStatus::Qc,
            'priority' => Priority::Normal,
            'deadline_offset' => 5,
            'pic_role' => 'qc',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 148,
                    'reject_qty' => 0,
                    'scrap_qty' => 2,
                    'days_ago' => 10,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 147,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 8,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 146,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 6,
                    'complete' => true,
                    'notes' => 'Finishing selesai.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 126,
                    'reject_qty' => 18,
                    'scrap_qty' => 2,
                    'days_ago' => 0,
                    'complete' => true,
                    'notes' => '18 pcs cacat jahitan dapat diperbaiki, 2 pcs discrap.',
                ],
            ],
            'notes' => null,
            'cancel_reason' => null,
        ],
        [
            'code_index' => 5,
            'customer_code' => null,
            'items' => [
                ['product_code' => 'MDL-RELAXED-36', 'quantity' => 100],
            ],
            'status' => OrderStatus::Qc,
            'priority' => Priority::Normal,
            'deadline_offset' => 7,
            'pic_role' => 'qc',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 98,
                    'reject_qty' => 0,
                    'scrap_qty' => 2,
                    'days_ago' => 16,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 97,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 14,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 96,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 12,
                    'complete' => true,
                    'notes' => 'Finishing selesai.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 88,
                    'reject_qty' => 6,
                    'scrap_qty' => 2,
                    'days_ago' => 10,
                    'complete' => true,
                    'notes' => 'QC siklus pertama menemukan 6 pcs reject.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 5,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 8,
                    'complete' => true,
                    'notes' => 'Rework jahitan dari reject QC.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 5,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 6,
                    'complete' => true,
                    'notes' => 'Finishing ulang hasil rework.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 4,
                    'reject_qty' => 1,
                    'scrap_qty' => 0,
                    'days_ago' => 0,
                    'complete' => true,
                    'notes' => 'QC siklus kedua: 1 pcs masih perlu rework.',
                ],
            ],
            'notes' => 'Contoh dua siklus QC dengan rework dan scrap.',
            'cancel_reason' => null,
        ],
        [
            'code_index' => 6,
            'customer_code' => 'CUST-001',
            'items' => [
                ['product_code' => 'MDL-SLIM-32', 'quantity' => 120],
            ],
            'status' => OrderStatus::Selesai,
            'priority' => Priority::Normal,
            'deadline_offset' => -1,
            'pic_role' => 'qc',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 118,
                    'reject_qty' => 0,
                    'scrap_qty' => 2,
                    'days_ago' => 20,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 117,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 18,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 116,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 16,
                    'complete' => true,
                    'notes' => 'Finishing selesai.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 112,
                    'reject_qty' => 0,
                    'scrap_qty' => 4,
                    'days_ago' => 14,
                    'complete' => true,
                    'notes' => 'QC akhir: 4 pcs tidak lolos dan discrap.',
                ],
            ],
            'notes' => 'Contoh order selesai dengan kehilangan 8 pcs.',
            'cancel_reason' => null,
        ],
        [
            'code_index' => 7,
            'customer_code' => 'CUST-002',
            'items' => [
                ['product_code' => 'MDL-STRAIGHT-34', 'quantity' => 60],
            ],
            'status' => OrderStatus::Selesai,
            'priority' => Priority::Normal,
            'deadline_offset' => 0,
            'pic_role' => 'qc',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 60,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 12,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 60,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 11,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 60,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 10,
                    'complete' => true,
                    'notes' => 'Finishing selesai.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 60,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 9,
                    'complete' => true,
                    'notes' => 'QC akhir selesai tanpa kehilangan.',
                ],
            ],
            'notes' => 'Contoh order selesai tanpa kehilangan.',
            'cancel_reason' => null,
        ],
        [
            'code_index' => 8,
            'customer_code' => null,
            'items' => [
                ['product_code' => 'MDL-RELAXED-36', 'quantity' => 50],
            ],
            'status' => OrderStatus::Menunggu,
            'priority' => Priority::Rendah,
            'deadline_offset' => 8,
            'pic_role' => 'admin',
            'runs' => [],
            'notes' => 'Produksi untuk stok internal, tanpa pelanggan.',
            'cancel_reason' => null,
        ],
        [
            'code_index' => 9,
            'customer_code' => 'CUST-003',
            'items' => [
                ['product_code' => 'MDL-BOYFRIEND-28', 'quantity' => 90],
            ],
            'status' => OrderStatus::Dibatalkan,
            'priority' => Priority::Rendah,
            'deadline_offset' => -2,
            'pic_role' => 'admin',
            'runs' => [],
            'notes' => 'Dibatalkan karena perubahan spesifikasi kain.',
            'cancel_reason' => 'Pelanggan mengubah spesifikasi kain sebelum produksi.',
        ],
        [
            'code_index' => 10,
            'customer_code' => 'CUST-004',
            'items' => [
                ['product_code' => 'MDL-SKINNY-30', 'quantity' => 90],
            ],
            'status' => OrderStatus::Jahit,
            'priority' => Priority::Normal,
            'deadline_offset' => 6,
            'pic_role' => 'operator',
            'runs' => [
                [
                    'stage' => OrderStatus::Cutting,
                    'output_qty' => 88,
                    'reject_qty' => 0,
                    'scrap_qty' => 2,
                    'days_ago' => 11,
                    'complete' => true,
                    'notes' => 'Cutting selesai.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 86,
                    'reject_qty' => 0,
                    'scrap_qty' => 2,
                    'days_ago' => 9,
                    'complete' => true,
                    'notes' => 'Jahit selesai.',
                ],
                [
                    'stage' => OrderStatus::Finishing,
                    'output_qty' => 85,
                    'reject_qty' => 0,
                    'scrap_qty' => 1,
                    'days_ago' => 7,
                    'complete' => true,
                    'notes' => 'Finishing selesai.',
                ],
                [
                    'stage' => OrderStatus::Qc,
                    'output_qty' => 78,
                    'reject_qty' => 7,
                    'scrap_qty' => 0,
                    'days_ago' => 5,
                    'complete' => true,
                    'notes' => '7 pcs reject dikembalikan untuk rework.',
                ],
                [
                    'stage' => OrderStatus::Jahit,
                    'output_qty' => 3,
                    'reject_qty' => 0,
                    'scrap_qty' => 0,
                    'days_ago' => 0,
                    'complete' => false,
                    'notes' => 'Rework 7 pcs reject QC, baru selesai 3 pcs.',
                ],
            ],
            'notes' => 'Contoh siklus rework yang masih berjalan di Jahit.',
            'cancel_reason' => null,
        ],
    ];

    /**
     * Isi database dengan data demo tanpa membuat duplikat.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Seed demo tidak boleh dijalankan saat APP_ENV=production.');
        }

        $now = CarbonImmutable::now('Asia/Jakarta');

        $createdOrders = DB::transaction(function () use ($now): int {
            $users = [
                'admin' => $this->getOrCreateUser('admin'),
                'operator' => $this->getOrCreateUser('operator'),
                'qc' => $this->getOrCreateUser('qc'),
            ];

            $customers = [];
            foreach (self::CUSTOMERS as $customerData) {
                $customer = Customer::firstOrCreate(
                    ['code' => $customerData['code']],
                    $customerData,
                );
                $customers[$customer->code] = $customer;
            }

            $products = [];
            foreach (self::PRODUCTS as $productData) {
                $product = Product::firstOrCreate(
                    ['code' => $productData['code']],
                    $productData,
                );
                $products[$product->code] = $product;
            }

            foreach (self::MATERIALS as $materialData) {
                $this->getOrCreateMaterial($materialData, $users['admin']);
            }

            $created = 0;
            foreach (self::ORDERS as $definition) {
                $created += (int) $this->seedOrder(
                    $definition,
                    $users,
                    $customers,
                    $products,
                    $now,
                );
            }

            return $created;
        });

        $this->command?->info(sprintf(
            'Seed selesai: %d pengguna, %d pelanggan, %d model, %d bahan, %d perintah produksi (%d baru).',
            3,
            Customer::count(),
            Product::count(),
            Material::count(),
            ProductionOrder::withTrashed()->count(),
            $createdOrders,
        ));
    }

    /**
     * @return array{email: string, name: string, password: string, role: UserRole}
     */
    private function userDefinition(string $role): array
    {
        return match ($role) {
            'admin' => [
                'email' => (string) config('seed.admin_email'),
                'name' => 'Admin Produksi',
                'password' => (string) config('seed.admin_password'),
                'role' => UserRole::Admin,
            ],
            'operator' => [
                'email' => (string) config('seed.operator_email'),
                'name' => 'Raka Pratama',
                'password' => (string) config('seed.operator_password'),
                'role' => UserRole::Operator,
            ],
            'qc' => [
                'email' => (string) config('seed.qc_email'),
                'name' => 'Sinta Maharani',
                'password' => (string) config('seed.qc_password'),
                'role' => UserRole::Qc,
            ],
            default => throw new RuntimeException("Peran seed tidak dikenal: {$role}"),
        };
    }

    private function getOrCreateUser(string $role): User
    {
        $definition = $this->userDefinition($role);
        $user = User::where('email', $definition['email'])->first();

        if ($user !== null) {
            return $user;
        }

        return User::create([
            'name' => $definition['name'],
            'password' => Hash::make($definition['password']),
            'role' => $definition['role'],
            'is_active' => true,
            'email' => $definition['email'],
        ]);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function getOrCreateMaterial(array $data, User $createdBy): Material
    {
        $material = Material::firstOrCreate(
            ['sku' => $data['sku']],
            [
                'name' => $data['name'],
                'category' => $data['category'],
                'unit' => $data['unit'],
                'stock_qty' => $data['stock_qty'],
                'minimum_stock' => $data['minimum_stock'],
                'is_active' => true,
            ],
        );

        if ($material->wasRecentlyCreated) {
            StockMovement::create([
                'material_id' => $material->id,
                'movement_type' => StockMovementType::Masuk,
                'quantity' => $data['stock_qty'],
                'stock_before' => '0',
                'stock_after' => $data['stock_qty'],
                'note' => 'Stok awal seed.',
                'created_by_id' => $createdBy->id,
            ]);
        }

        return $material;
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, User>  $users
     * @param  array<string, Customer>  $customers
     * @param  array<string, Product>  $products
     */
    private function seedOrder(
        array $definition,
        array $users,
        array $customers,
        array $products,
        CarbonImmutable $now,
    ): bool {
        $code = sprintf('PRD-%s-%03d', $now->format('ym'), 900 + $definition['code_index']);

        if (ProductionOrder::withTrashed()->where('code', $code)->exists()) {
            return false;
        }

        $customer = $definition['customer_code'] !== null
            ? $customers[$definition['customer_code']]
            : null;
        $pic = $users[$definition['pic_role']];
        $admin = $users['admin'];
        $operator = $users['operator'];
        $qc = $users['qc'];

        $totalQuantity = array_sum(array_column($definition['items'], 'quantity'));
        $runs = $definition['runs'];

        if ($runs !== []) {
            [$firstStart] = $this->eventTimes($now, $runs[0]['days_ago']);
            $createdAt = $firstStart->subHours(2);
        } else {
            $createdAt = $now->subDays(30);
        }

        $order = ProductionOrder::create([
            'code' => $code,
            'customer_id' => $customer?->id,
            'pic_id' => $pic->id,
            'created_by_id' => $admin->id,
            'status' => $definition['status'],
            'priority' => $definition['priority'],
            'deadline' => $now->addDays($definition['deadline_offset'])->toDateString(),
            'total_quantity' => $totalQuantity,
            'notes' => $definition['notes'],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        foreach ($definition['items'] as $item) {
            ProductionOrderItem::create([
                'production_order_id' => $order->id,
                'product_id' => $products[$item['product_code']]->id,
                'quantity' => $item['quantity'],
            ]);
        }

        OrderStatusHistory::create([
            'production_order_id' => $order->id,
            'from_status' => null,
            'to_status' => OrderStatus::Menunggu,
            'changed_by_id' => $admin->id,
            'notes' => 'Perintah produksi dibuat.',
            'created_at' => $createdAt,
        ]);

        $previous = OrderStatus::Menunggu;
        $previousOutput = $totalQuantity;
        $previousReject = 0;
        $startedAt = null;
        $completedAt = null;
        $finalOutput = 0;
        $lastEventAt = $createdAt;

        foreach ($runs as $run) {
            [$start, $loggedAt, $end] = $this->eventTimes($now, $run['days_ago']);

            if (in_array($run['stage'], self::REWORK_TARGETS, true) && $previous === OrderStatus::Qc) {
                $inputQuantity = $previousReject;
            } elseif ($previous === OrderStatus::Menunggu) {
                $inputQuantity = $totalQuantity;
            } else {
                $inputQuantity = $previousOutput;
            }

            if ($run['reject_qty'] > 0 && $run['stage'] !== OrderStatus::Qc) {
                throw new RuntimeException('Seed hanya boleh mencatat reject pada tahap QC.');
            }

            if ($run['stage'] === OrderStatus::Cutting && $previous !== OrderStatus::Menunggu) {
                throw new RuntimeException('Cutting hanya boleh dimulai dari status menunggu.');
            }

            $accounted = $run['output_qty'] + $run['reject_qty'] + $run['scrap_qty'];

            if ($run['complete'] && $accounted !== $inputQuantity) {
                throw new RuntimeException(
                    "{$code} tahap {$run['stage']->value}: akuntansi {$accounted} "
                    ."tidak sama dengan input {$inputQuantity}.",
                );
            }

            if (! $run['complete'] && $accounted >= $inputQuantity) {
                throw new RuntimeException(
                    "{$code} tahap {$run['stage']->value}: tahap parsial sudah penuh.",
                );
            }

            $actor = $run['stage'] === OrderStatus::Qc ? $qc : $operator;

            OrderStatusHistory::create([
                'production_order_id' => $order->id,
                'from_status' => $previous,
                'to_status' => $run['stage'],
                'changed_by_id' => $actor->id,
                'notes' => $this->transitionNotes($previous, $run['stage'], $run['notes']),
                'created_at' => $start,
            ]);

            ProductionLog::create([
                'production_order_id' => $order->id,
                'stage' => $run['stage'],
                'log_date' => $loggedAt->toDateString(),
                'output_qty' => $run['output_qty'],
                'reject_qty' => $run['reject_qty'],
                'scrap_qty' => $run['scrap_qty'],
                'notes' => $run['notes'] !== '' ? $run['notes'] : null,
                'created_by_id' => $actor->id,
                'created_at' => $loggedAt,
            ]);

            if ($startedAt === null && $run['stage'] === OrderStatus::Cutting) {
                $startedAt = $start;
            }

            if ($run['stage'] === OrderStatus::Qc) {
                $finalOutput += $run['output_qty'];
            }

            $previous = $run['stage'];
            $previousOutput = $run['output_qty'];
            $previousReject = $run['reject_qty'];
            $lastEventAt = $end;
        }

        if ($definition['status'] === OrderStatus::Selesai) {
            if ($previous !== OrderStatus::Qc) {
                throw new RuntimeException("{$code} harus berakhir di QC sebelum selesai.");
            }

            if ($runs === [] || ! $runs[array_key_last($runs)]['complete']) {
                throw new RuntimeException("{$code} belum menyelesaikan akuntansi QC.");
            }

            $completedAt = $lastEventAt;
            $loss = $totalQuantity - $finalOutput;
            $completionNote = $loss > 0
                ? "Selesai. Kehilangan {$loss} pcs tercatat sebagai scrap."
                : 'Selesai tanpa kehilangan kuantitas.';

            OrderStatusHistory::create([
                'production_order_id' => $order->id,
                'from_status' => OrderStatus::Qc,
                'to_status' => OrderStatus::Selesai,
                'changed_by_id' => $qc->id,
                'notes' => $completionNote,
                'created_at' => $completedAt,
            ]);
        } elseif ($definition['status'] === OrderStatus::Dibatalkan) {
            $cancelledAt = $runs !== []
                ? $lastEventAt->addHour()
                : $createdAt->addDay();

            OrderStatusHistory::create([
                'production_order_id' => $order->id,
                'from_status' => $previous,
                'to_status' => OrderStatus::Dibatalkan,
                'changed_by_id' => $admin->id,
                'notes' => $definition['cancel_reason'] ?? 'Perintah dibatalkan.',
                'created_at' => $cancelledAt,
            ]);

            $lastEventAt = $cancelledAt;
        } elseif ($definition['status'] === OrderStatus::Menunggu) {
            if ($runs !== []) {
                throw new RuntimeException("{$code} berstatus menunggu tetapi memiliki log.");
            }
        } elseif ($previous !== $definition['status']) {
            throw new RuntimeException(
                "{$code} berstatus {$definition['status']->value} tetapi run terakhir "
                ."berada di {$previous->value}.",
            );
        }

        $order->started_at = $startedAt;
        $order->completed_at = $completedAt;
        $order->updated_at = $lastEventAt;
        $order->save();

        return true;
    }

    /**
     * Bangun waktu masuk tahap, log, dan akhir siklus yang selalu di masa lalu.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable}
     */
    private function eventTimes(CarbonImmutable $now, int $daysAgo): array
    {
        $end = $now->subDays($daysAgo)->subMinutes(10);
        $start = $end->subHours(8);
        $loggedAt = $end->subHour();

        return [$start, $loggedAt, $end];
    }

    /**
     * Buat catatan timeline yang sesuai dengan jenis transisi.
     */
    private function transitionNotes(
        OrderStatus $previous,
        OrderStatus $target,
        string $runNotes,
    ): string {
        if ($target === OrderStatus::Cutting) {
            return 'Mulai cutting.';
        }

        if ($previous === OrderStatus::Qc && in_array($target, self::REWORK_TARGETS, true)) {
            return 'Rework dari QC: '.($runNotes !== '' ? $runNotes : 'perbaikan cacat.');
        }

        if ($target === OrderStatus::Qc) {
            return 'Kirim ke QC.';
        }

        if ($target === OrderStatus::Finishing) {
            return 'Lanjut ke finishing.';
        }

        if ($target === OrderStatus::Jahit) {
            return 'Lanjut ke jahit.';
        }

        return "Status diubah menjadi {$target->value}.";
    }
}
