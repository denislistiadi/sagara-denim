<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('scope', 16);
            $table->string('key_hash', 64);
            $table->integer('failures')->default(0);
            $table->timestamp('first_failure_at');
            $table->timestamp('last_failure_at');
            $table->timestamp('blocked_until')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['scope', 'key_hash'],
                'uq_login_attempts_scope_key_hash',
            );
            $table->index('expires_at', 'ix_login_attempts_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
