<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('production_order_id')->constrained('production_orders')->cascadeOnDelete();
            $table->string('stage', 32);
            $table->date('log_date');
            $table->unsignedInteger('output_qty')->default(0);
            $table->unsignedInteger('reject_qty')->default(0);
            $table->unsignedInteger('scrap_qty')->default(0);
            $table->text('notes')->nullable();
            $table->foreignUuid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_by_id');
            $table->index(['production_order_id', 'log_date'], 'ix_production_logs_order_date');
            $table->index('log_date', 'ix_production_logs_log_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_logs');
    }
};
