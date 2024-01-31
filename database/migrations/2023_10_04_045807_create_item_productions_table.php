<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('item_productions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('stock_id')->constrained('stocks')->cascadeOnDelete();
            $table->decimal('product_quantity')->default(0);
            $table->double('pe_price')->default(0);
            $table->integer('profit')->default(0);
            $table->string('profit_type')->default('percent');
            $table->string('batch_no')->nullable()->unique();
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->double('total_expense')->default(0);
            $table->double('total_package_cost')->default(0);
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_productions');
    }
};