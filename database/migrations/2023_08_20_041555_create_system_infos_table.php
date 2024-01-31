<?php

use App\Models\SystemInfo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('system_infos', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('Example .ltd');
            $table->string('company_address')->default('Kandahar Afghanistan');
            $table->string('company_email')->default('example@gmail.com');
            $table->string('company_phone')->default('+93700454545');
            $table->string('company_logo')->nullable();
            $table->bigInteger('payment_no')->default(1);
            $table->bigInteger('purchase_no')->default(1);
            $table->bigInteger('sale_no')->default(1);
            $table->timestamps();
        });

        SystemInfo::create([
            'company_logo' => '/logo.png',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_infos');
    }
};