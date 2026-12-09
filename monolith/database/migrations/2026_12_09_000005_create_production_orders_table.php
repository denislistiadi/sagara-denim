<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 32)->unique();
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignUuid('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('menunggu');
            $table->string('priority', 32)->default('normal');
            $table->date('deadline')->nullable();
            $table->unsignedInteger('total_quantity')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index('customer_id');
            $table->index('pic_id');
            $table->index(['status', 'deadline'], 'ix_production_orders_status_deadline');
            $table->index(['status', 'completed_at'], 'ix_production_orders_status_completed');
            $table->index('deleted_at', 'ix_production_orders_deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_orders');
    }
};
