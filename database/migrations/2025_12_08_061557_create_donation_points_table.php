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
        Schema::create('donation_points', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('Title');
            $table->string('Description');
            // Location
            $table->float('longitude')->nullable();
            $table->float('latitude')->nullable();

            $table->text('image')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donation_points');
    }
};
