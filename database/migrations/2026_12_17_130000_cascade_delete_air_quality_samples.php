<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Samples whose device was deleted before this constraint existed
        // would block the foreign key and must go with their device.
        DB::table('air_quality_samples')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('devices')
                    ->whereColumn('devices.id', 'air_quality_samples.device_id');
            })
            ->delete();

        $hasDeviceForeignKey = $this->hasDeviceForeignKey();

        Schema::table('air_quality_samples', function (Blueprint $table) use ($hasDeviceForeignKey) {
            if ($hasDeviceForeignKey) {
                $table->dropForeign('air_quality_samples_device_id_foreign');
            }

            $table->foreign('device_id')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('air_quality_samples', function (Blueprint $table) {
            $table->dropForeign('air_quality_samples_device_id_foreign');
        });
    }

    /**
     * Whether the device_id column already carries a foreign key to devices.
     */
    protected function hasDeviceForeignKey(): bool
    {
        return (bool) DB::table('information_schema.key_column_usage')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', 'air_quality_samples')
            ->where('column_name', 'device_id')
            ->where('referenced_table_name', 'devices')
            ->exists();
    }
};
