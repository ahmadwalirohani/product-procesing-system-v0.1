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
        Schema::create('item_exports', function (Blueprint $table) {
            $table->id();
            $table->string("export_no")->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('branch');
            $table->string('port_no')->nullable();
            $table->string('route')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('status')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_exports');
    }
};
