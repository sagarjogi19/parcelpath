<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_upload_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulk_upload_id')->constrained()->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key');
            $table->string('status');
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->unsignedInteger('labels_purchased')->default(0);
            $table->json('failure_details')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique('idempotency_key');
            $table->index(['bulk_upload_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_upload_purchases');
    }
};
