<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('adjustment_upload_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tracking_number');
            $table->decimal('billed_weight_oz', 10, 2)->nullable();
            $table->decimal('billed_amount', 12, 4);
            $table->decimal('original_amount', 12, 4);
            $table->string('adjustment_reason')->nullable();
            $table->date('invoice_date')->nullable();
            $table->decimal('adjustment_delta', 12, 4);
            $table->decimal('markup_percentage', 5, 2)->default(0);
            $table->decimal('markup_amount', 12, 4)->default(0);
            $table->integer('final_charge_cents');
            $table->string('status')->default('staged');
            $table->boolean('is_matched')->default(false);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['adjustment_upload_id', 'status']);
            $table->index(['adjustment_upload_id', 'is_matched']);
            $table->index(['merchant_id', 'status']);
            $table->index('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_adjustments');
    }
};
