<?php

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
        Schema::create('point_interesteds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('point_type', ['swap', 'donation', 'event']);
            $table->uuid('point_id'); // ID dari swap/donation/event point
            $table->uuid('user_id');
            $table->timestamps();

            // Foreign key ke users
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            // Index untuk performa
            $table->index(['point_type', 'point_id']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('point_interesteds');
    }
};
