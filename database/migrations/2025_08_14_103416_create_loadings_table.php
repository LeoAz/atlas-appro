<?php

use App\Enums\LoadingStatus;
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
        Schema::create('loadings', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('code');
            $table->dateTime('date_loading');
            $table->string('destination');
            $table->string('status')->default(LoadingStatus::UNBILLED);
            $table->integer('quantity');
            $table->boolean('is_closed')->default(false);
            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('vehicles')
                ->onDelete('cascade');
            $table->foreignId('deposit_id')
                ->nullable()
                ->constrained('deposits')
                ->onDelete('cascade');
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->onDelete('cascade');
            $table->foreignId('provider_id')
                ->nullable()
                ->constrained('providers')
                ->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loadings');
    }
};
