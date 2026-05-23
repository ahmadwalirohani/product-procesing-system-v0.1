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
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('code');
            $table->boolean('is_raw')->default(0);
            $table->boolean('is_packaging')->default(0);
            $table->boolean('is_product')->default(0);
            $table->boolean('is_semi_raw')->default(0);
            $table->boolean('is_on_batch_no')->default(0);
            $table->boolean('status')->default(1);
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained('item_categories')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
