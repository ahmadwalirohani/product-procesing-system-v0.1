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
        Schema::create('finance_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('department');
            $table->double('total_amount')->default(0);
            $table->double('total_refund')->default(0);
            $table->double('total_discount')->default(0);
            $table->double('total_profit')->default(0);
            $table->double('total_expense')->default(0);
            $table->enum('type', ['expense', 'income']);
            $table->date('date');
            $table->foreignId('currency_id');
            $table->foreign('currency_id')->on('currencies')->references('id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_statistics');
    }
};
