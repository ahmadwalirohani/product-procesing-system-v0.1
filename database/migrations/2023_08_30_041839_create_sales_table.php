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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consignee_id')->nullable()->constrained('consignees')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->boolean('is_external')->default(1);
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->bigInteger('bill_no')->default(1)->unique();
            $table->double('discount_amount')->default(0);
            $table->double('total_amount')->default(0);
            $table->text('remarks')->nullable();
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->double('profit_amount')->default(0);
            $table->double('total_expense')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
