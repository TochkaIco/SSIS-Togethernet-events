<?php

use App\Models\User;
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
        Schema::table('event_donkenrun_purchases', function (Blueprint $table) {
            $table->foreignIdFor(User::class, 'user_id')->nullable()->after('donkenrun_id')->constrained()->nullOnDelete();
            $table->timestamp('received_at')->nullable()->after('cost');
        });

        // User-placed orders have no operator, so the column must be nullable.
        Schema::table('event_donkenrun_purchases', function (Blueprint $table) {
            $table->foreignIdFor(User::class, 'operator_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_donkenrun_purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('received_at');
        });
    }
};
