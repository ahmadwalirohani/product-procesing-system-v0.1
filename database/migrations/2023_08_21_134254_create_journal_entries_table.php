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
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('transactionType');
            $table->text('remarks')->nullable();
            $table->string('credit_type')->nullable();
            $table->string('debit_type')->nullable();
            $table->double('amount');
            $table->double('balance');
            $table->double('credit_type_amount');
            $table->double('debit_type_amount');
            $table->double('credit_type_balance');
            $table->double('debit_type_balance');
            $table->foreignId('credit_type_currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('debit_type_currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->foreignId('ex_currency_id')->constrained('currencies')->cascadeOnDelete();
            $table->double('exchange_rate')->default(0);
            $table->double('exchange_amount')->default(0);
            $table->foreignId('till_id')->nullable()->constrained('tills')->cascadeOnDelete();
            $table->foreignId('bank_id')->nullable()->constrained('banks')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnDelete();
            $table->foreignId('commissioner_id')->nullable()->constrained('commissioners')->cascadeOnDelete();
            $table->foreignId('consignee_id')->nullable()->constrained('consignees')->cascadeOnDelete();
            $table->foreignId('share_holder_id')->nullable()->constrained('share_holders')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('code_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};