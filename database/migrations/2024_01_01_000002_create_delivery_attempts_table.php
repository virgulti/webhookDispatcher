<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('webhook_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 100);
            $table->json('payload');
            $table->string('status', 20)->default('pending'); // DeliveryStatus enum
            $table->smallInteger('http_status')->nullable();
            $table->text('response_body')->nullable();
            $table->tinyInteger('attempt_number')->default(1);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['webhook_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_attempts');
    }
};
