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
// Foreign key kolonnas tipam jāsakrīt ar id kolonnu (unsigned big integer)
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->change();
        });
        Schema::table('order_product', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->change();
// NULL nozīmē, ka produkts ir izdzēsts; nosaukuma un cenas kopija rindā saglabājas
            $table->unsignedBigInteger('product_id')->nullable()->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

// Jau izdzēstiem produktiem noņem saiti, pašas pasūtījumu rindas netiek dzēstas
        DB::table('order_product')
            ->whereNotIn('product_id', DB::table('products')->select('id'))
            ->update(['product_id' => null]);

// Kategoriju ar produktiem dzēst nevar
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
        Schema::table('order_product', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     * Noņem tikai foreign key; kolonnu tipi paliek, jo product_id var jau saturēt NULL.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });
        Schema::table('order_product', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropForeign(['product_id']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
    }
};
