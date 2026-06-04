<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_upload_row_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulk_upload_row_id')->constrained()->cascadeOnDelete();
            $table->string('carrier');
            $table->unsignedInteger('amount_cents')->nullable();
            $table->unsignedTinyInteger('estimated_days')->nullable();
            $table->string('carrier_reference')->nullable();
            $table->string('status');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['bulk_upload_row_id', 'carrier']);
            $table->index(['bulk_upload_row_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_upload_row_rates');
    }
};
