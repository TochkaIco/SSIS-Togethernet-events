<?php

use App\Models\Event;
use App\Models\EventDonkenrun;
use App\Models\EventDonkenrunArticle;
use App\Models\EventDonkenrunCategory;
use App\Models\EventDonkenrunPurchase;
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
        Schema::create('event_donkenruns', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Event::class, 'event_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('swish_number')->nullable();
            $table->timestamp('donkenrun_starts_at');
            $table->timestamp('donkenrun_ends_at');
            $table->timestamps();
        });

        Schema::create('event_donkenrun_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(EventDonkenrun::class, 'donkenrun_id')->constrained()->cascadeOnDelete();
            $table->foreignIdFor(EventDonkenrunCategory::class, 'category_id');
            $table->string('name');
            $table->text('image_url')->nullable();
            $table->string('image_path')->nullable();
            $table->integer('cost');
            $table->timestamps();
        });

        Schema::create('event_donkenrun_purchases', function (
            Blueprint $table,
        ) {
            $table->id();
            $table->foreignIdFor(EventDonkenrun::class, 'donkenrun_id')->constrained()->cascadeOnDelete();
            $table->foreignIdFor(User::class, 'operator_id');
            $table->integer('cost');
            $table->timestamps();
        });

        Schema::create('event_donkenrun_purchase_items', function (
            Blueprint $table,
        ) {
            $table->id();
            $table->foreignIdFor(EventDonkenrunPurchase::class, 'purchase_id');
            $table->foreignIdFor(EventDonkenrunArticle::class, 'article_id');
            $table->integer('amount');
            $table->integer('cost');
            $table->timestamps();
        });

        Schema::create('event_donkenrun_categories', function (
            Blueprint $table,
        ) {
            $table->id();
            $table->foreignIdFor(EventDonkenrun::class, 'donkenrun_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_donkenrun_purchase_items');
        Schema::dropIfExists('event_donkenrun_purchases');
        Schema::dropIfExists('event_donkenrun_articles');
        Schema::dropIfExists('event_donkenrun_categories');
        Schema::dropIfExists('event_donkenruns');
    }
};
