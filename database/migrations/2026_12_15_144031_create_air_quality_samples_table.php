<?php

use App\Models\Device;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('air_quality_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Device::class, 'device_id');
            $table->float('temp')->nullable();
            $table->float('pressure')->nullable();
            $table->float('carbon_monoxide')->nullable();
            $table->float('carbon_dioxide')->nullable();
            $table->timestamp('sample_taken_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('air_quality_samples');
    }
};
