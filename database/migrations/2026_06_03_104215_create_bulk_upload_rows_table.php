<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_upload_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulk_upload_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw_data_json');
            $table->json('parsed_data_json')->nullable();
            $table->json('validation_errors_json')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('is_international')->default(false);
            $table->timestamps();

            $table->index(['bulk_upload_id', 'status']);
            $table->unique(['bulk_upload_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_upload_rows');
    }
};
