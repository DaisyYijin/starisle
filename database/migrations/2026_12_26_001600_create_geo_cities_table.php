<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geo_cities', function (Blueprint $table) {
            $table->increments('id');
            $table->string('adcode', 12)->unique()->comment('国标行政区划代码');
            $table->string('name', 64);
            $table->string('province', 64);
            $table->string('country', 64)->default('中国');
            $table->decimal('lat', 9, 6)->comment('GCJ-02 纬度');
            $table->decimal('lng', 9, 6)->comment('GCJ-02 经度');
            $table->boolean('is_hot')->default(false)->comment('热门城市，用于快捷选择');
            $table->timestamps();

            $table->index('province');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_cities');
    }
};
