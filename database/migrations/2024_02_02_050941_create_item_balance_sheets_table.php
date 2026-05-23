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
        Schema::create('item_balance_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->double('pu_amount')->default(0); // Purchase
            $table->double('pu_quantity')->default(0);
            $table->double('pu_r_quantity')->default(0);
            $table->double('pu_r_amount')->default(0);
            $table->double('s_amount')->default(0); // Sale
            $table->double('s_quantity')->default(0);
            $table->double('s_r_quantity')->default(0);
            $table->double('s_r_amount')->default(0);
            $table->double('profit_amount')->default(0);
            $table->double('wa_amount')->default(0); // Wastages
            $table->double('wa_quantity')->default(0);
            $table->double('pr_amount')->default(0); // Processed
            $table->double('pr_quantity')->default(0);
            $table->double('pr_i_amount')->default(0); // Process Income
            $table->double('pr_i_quantity')->default(0);
            $table->double('pr_e_amount')->default(0); // Process Expense
            $table->double('prd_i_amount')->default(0); // Produced Income 
            $table->double('prd_i_quantity')->default(0);
            $table->double('prd_e_amount')->default(0); // Produced Expense
            $table->double('prd_in_amount')->default(0); // Produced Ingredients 
            $table->double('prd_in_quantity')->default(0);
            $table->date('date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_balance_sheets');
    }
};
