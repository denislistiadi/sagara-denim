<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<string, array<int, string>>
     */
    private const EXPECTED_COLUMNS = [
        'users' => [
            'id',
            'email',
            'name',
            'password',
            'role',
            'is_active',
            'remember_token',
            'created_at',
            'updated_at',
        ],
        'sessions' => [
            'id',
            'user_id',
            'ip_address',
            'user_agent',
            'payload',
            'last_activity',
        ],
        'customers' => [
            'id',
            'code',
            'name',
            'phone',
            'email',
            'address',
            'is_active',
            'created_at',
            'updated_at',
        ],
        'products' => [
            'id',
            'code',
            'name',
            'size',
            'color',
            'description',
            'is_active',
            'created_at',
            'updated_at',
        ],
        'materials' => [
            'id',
            'sku',
            'name',
            'category',
            'unit',
            'stock_qty',
            'minimum_stock',
            'is_active',
            'created_at',
            'updated_at',
        ],
        'order_code_sequences' => [
            'period',
            'last_number',
            'updated_at',
        ],
        'production_orders' => [
            'id',
            'code',
            'customer_id',
            'pic_id',
            'created_by_id',
            'status',
            'priority',
            'deadline',
            'total_quantity',
            'notes',
            'started_at',
            'completed_at',
            'deleted_at',
            'created_at',
            'updated_at',
        ],
        'production_order_items' => [
            'id',
            'production_order_id',
            'product_id',
            'quantity',
            'notes',
            'created_at',
            'updated_at',
        ],
        'order_status_history' => [
            'id',
            'production_order_id',
            'from_status',
            'to_status',
            'changed_by_id',
            'notes',
            'created_at',
        ],
        'production_logs' => [
            'id',
            'production_order_id',
            'stage',
            'log_date',
            'output_qty',
            'reject_qty',
            'scrap_qty',
            'notes',
            'created_by_id',
            'created_at',
        ],
        'stock_movements' => [
            'id',
            'material_id',
            'movement_type',
            'quantity',
            'stock_before',
            'stock_after',
            'note',
            'production_order_id',
            'created_by_id',
            'created_at',
        ],
    ];

    /**
     * @var array<string, array<string, array<int, string>>>
     */
    private const EXPECTED_INDEXES = [
        'users' => [
            'ix_users_active_name' => ['is_active', 'name'],
        ],
        'customers' => [
            'ix_customers_active_name' => ['is_active', 'name'],
        ],
        'products' => [
            'ix_products_active_name' => ['is_active', 'name'],
        ],
        'materials' => [
            'ix_materials_active_name' => ['is_active', 'name'],
            'ix_materials_category_name' => ['category', 'name'],
        ],
        'production_orders' => [
            'ix_production_orders_status_deadline' => ['status', 'deadline'],
            'ix_production_orders_status_completed' => ['status', 'completed_at'],
            'ix_production_orders_deleted_at' => ['deleted_at'],
            'production_orders_customer_id_index' => ['customer_id'],
            'production_orders_pic_id_index' => ['pic_id'],
        ],
        'production_order_items' => [
            'production_order_items_production_order_id_index' => ['production_order_id'],
            'production_order_items_product_id_index' => ['product_id'],
        ],
        'order_status_history' => [
            'order_status_history_production_order_id_index' => ['production_order_id'],
            'order_status_history_changed_by_id_index' => ['changed_by_id'],
        ],
        'production_logs' => [
            'ix_production_logs_order_date' => ['production_order_id', 'log_date'],
            'ix_production_logs_log_date' => ['log_date'],
            'production_logs_created_by_id_index' => ['created_by_id'],
        ],
        'stock_movements' => [
            'ix_stock_movements_material_created' => ['material_id', 'created_at'],
            'stock_movements_production_order_id_index' => ['production_order_id'],
        ],
    ];

    public function test_all_domain_tables_and_columns_exist(): void
    {
        foreach (self::EXPECTED_COLUMNS as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");

            $actual = Schema::getColumnListing($table);

            foreach ($columns as $column) {
                $this->assertContains(
                    $column,
                    $actual,
                    "Kolom {$table}.{$column} tidak ditemukan.",
                );
            }
        }
    }

    public function test_expected_indexes_are_defined(): void
    {
        foreach (self::EXPECTED_INDEXES as $table => $indexes) {
            $actual = collect(Schema::getIndexes($table))->keyBy('name');

            foreach ($indexes as $name => $columns) {
                $this->assertTrue(
                    $actual->has($name),
                    "Index {$name} tidak terdefinisi pada {$table}.",
                );
                $this->assertSame(
                    $columns,
                    $actual->get($name)['columns'],
                    "Kolom index {$name} tidak sesuai.",
                );
            }
        }
    }

    public function test_users_use_uuid_primary_key_and_sessions_use_uuid_user_id(): void
    {
        $primary = collect(Schema::getIndexes('users'))
            ->firstWhere('primary', true);

        $this->assertNotNull($primary);
        $this->assertSame(['id'], $primary['columns']);
        $this->assertContains(
            Schema::getColumnType('users', 'id'),
            ['varchar', 'char', 'string', 'uuid'],
        );
        $this->assertContains(
            Schema::getColumnType('sessions', 'user_id'),
            ['varchar', 'char', 'string', 'uuid'],
        );

        $sessionsUserIndex = collect(Schema::getIndexes('sessions'))
            ->firstWhere('columns', ['user_id']);

        $this->assertNotNull($sessionsUserIndex);
    }

    public function test_domain_foreign_keys_use_expected_delete_rules(): void
    {
        $expectations = [
            'production_orders' => [
                'customer_id' => ['customers', 'set null'],
                'pic_id' => ['users', 'set null'],
                'created_by_id' => ['users', 'set null'],
            ],
            'production_order_items' => [
                'production_order_id' => ['production_orders', 'cascade'],
                'product_id' => ['products', 'restrict'],
            ],
            'order_status_history' => [
                'production_order_id' => ['production_orders', 'cascade'],
                'changed_by_id' => ['users', 'set null'],
            ],
            'production_logs' => [
                'production_order_id' => ['production_orders', 'cascade'],
                'created_by_id' => ['users', 'set null'],
            ],
            'stock_movements' => [
                'material_id' => ['materials', 'cascade'],
                'production_order_id' => ['production_orders', 'set null'],
                'created_by_id' => ['users', 'set null'],
            ],
        ];

        foreach ($expectations as $table => $foreignKeys) {
            $actual = collect(Schema::getForeignKeys($table))->keyBy(
                fn (array $foreignKey) => $foreignKey['columns'][0],
            );

            foreach ($foreignKeys as $column => [$foreignTable, $onDelete]) {
                $this->assertTrue(
                    $actual->has($column),
                    "Foreign key {$table}.{$column} tidak ditemukan.",
                );
                $this->assertSame($foreignTable, $actual->get($column)['foreign_table']);
                $this->assertSame($onDelete, $actual->get($column)['on_delete']);
            }
        }
    }

    public function test_default_column_values_match_domain_rules(): void
    {
        $user = User::factory()->create();

        $this->assertSame('operator', $user->role->value);
        $this->assertTrue($user->is_active);
    }
}
