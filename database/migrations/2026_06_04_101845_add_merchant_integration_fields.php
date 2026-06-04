<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->decimal('markup_percentage', 5, 2)->default(0)->after('is_active');
            $table->boolean('auto_import_enabled')->default(false)->after('markup_percentage');
            $table->string('default_package_type')->nullable()->after('auto_import_enabled');
            $table->string('webhook_outbound_url')->nullable()->after('default_package_type');
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn([
                'markup_percentage',
                'auto_import_enabled',
                'default_package_type',
                'webhook_outbound_url',
            ]);
        });
    }
};
