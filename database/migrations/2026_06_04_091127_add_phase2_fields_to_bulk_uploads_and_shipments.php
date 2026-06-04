<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bulk_uploads', function (Blueprint $table) {
            $table->string('carrier')->default('ups_mock')->after('failure_reason');
            $table->string('rates_batch_id')->nullable()->after('carrier');
            $table->timestamp('rated_at')->nullable()->after('rates_batch_id');
            $table->timestamp('completed_at')->nullable()->after('rated_at');
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('bulk_upload_row_id')->nullable()->after('merchant_id')->constrained()->nullOnDelete();
            $table->string('tracking_number')->nullable()->after('status');
            $table->unsignedInteger('label_cost_cents')->nullable()->after('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::table('bulk_uploads', function (Blueprint $table) {
            $table->dropColumn(['carrier', 'rates_batch_id', 'rated_at', 'completed_at']);
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bulk_upload_row_id');
            $table->dropColumn(['tracking_number', 'label_cost_cents']);
        });
    }
};
