<?php

use App\Models\Unit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->unique();
            $table->boolean('status')->default(1);
            $table->timestamps();
        });
        $product_units = [
            # Length/Distance
            "mm" => 'ملي میتر',
            # millimeters
            "cm" => 'سانتي میتر',
            # centimeters
            "m" => 'میتر',
            # meters
            "km" => 'کیلومیتر',
            # kilometers
            "in" => 'اینچ',
            # inches
            "ft" => 'فوټه',


            # milligrams
            "g" => 'ګرام',
            # grams
            "kg" => 'کیلو',



            "pack" => 'پیک',
            "pair" => 'جوړه',
            "set" => 'درزن',
            "roll" => 'رول',
            "box" => 'بکس',
            "bundle" => 'بنډل',
            "carton" => 'کارټن',
            'per' => 'دانه ګی'
        ];
        foreach ($product_units as $product_units => $value) {
            Unit::create([
                'name' => $value,
                'code' => $product_units,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
