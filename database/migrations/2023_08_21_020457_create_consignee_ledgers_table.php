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
        Schema::create('consignee_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('transactionType');
            $table->double('credit')->default(0);
            $table->double('debit')->default(0);
            $table->double('balance')->default(0);
            $table->text('remarks')->nullable();
            $table->foreignId('consignee_id')->constrained('consignees')->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('ex_currency_id')->nullable()->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->double('ex_rate')->default(0);
            $table->double('ex_amount')->default(0);
            $table->boolean('is_exchange')->default(0);
            $table->foreignId('bank_id')->nullable()->constrained('banks')->cascadeOnDelete();
            $table->foreignId('till_id')->nullable()->constrained('tills')->cascadeOnDelete();
            $table->bigInteger('bill_no')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consignee_ledgers');
    }
};