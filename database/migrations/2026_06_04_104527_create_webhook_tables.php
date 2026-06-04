<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_calls', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('event_type')->nullable();
            $table->json('headers')->nullable();
            $table->longText('payload');
            $table->string('status')->default('received');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['provider', 'created_at']);
        });

        Schema::create('integration_orders', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('external_order_id');
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('webhook_call_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('processed');
            $table->json('order_payload')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'external_order_id']);
        });

        Schema::create('webhook_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('event_type');
            $table->string('target_url');
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->string('status');
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'event_type']);
            $table->index(['status', 'next_retry_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_delivery_logs');
        Schema::dropIfExists('integration_orders');
        Schema::dropIfExists('webhook_calls');
    }
};
