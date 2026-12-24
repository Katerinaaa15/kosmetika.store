<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
// Pasūtījuma rindai pievieno produkta nosaukuma un cenas kopiju pasūtīšanas brīdī
        Schema::table('order_product', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('count');
            $table->double('product_price')->nullable()->after('product_name');
        });

// Jau veiktajiem pasūtījumiem (status = 1) kopiju aizpilda no produktu tabulas
        DB::table('order_product')
            ->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->join('products', 'products.id', '=', 'order_product.product_id')
            ->where('orders.status', 1)
            ->update([
                'order_product.product_name' => DB::raw('products.name'),
                'order_product.product_price' => DB::raw('products.price'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_product', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'product_price']);
        });
    }
};
