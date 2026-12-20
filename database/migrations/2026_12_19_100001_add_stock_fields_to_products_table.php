<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('barcode', 80)->nullable()->after('sku');
            $table->boolean('track_stock')->default(true)->after('tax_rate');
            $table->integer('stock_quantity')->default(0)->after('track_stock');
            $table->unsignedInteger('reorder_level')->default(0)->after('stock_quantity');

            $table->index(['tenant_id', 'barcode']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'barcode']);
            $table->dropColumn(['barcode', 'track_stock', 'stock_quantity', 'reorder_level']);
        });
    }
};
