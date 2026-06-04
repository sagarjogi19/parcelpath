<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_name');
            $table->string('recipient_company')->nullable();
            $table->string('address1');
            $table->string('address2')->nullable();
            $table->string('city');
            $table->string('state', 10);
            $table->string('zip', 20);
            $table->string('country', 2)->default('US');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->decimal('weight_oz', 10, 2);
            $table->decimal('length_in', 8, 2);
            $table->decimal('width_in', 8, 2);
            $table->decimal('height_in', 8, 2);
            $table->string('reference_number')->nullable();
            $table->string('service_level');
            $table->boolean('is_international')->default(false);
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
