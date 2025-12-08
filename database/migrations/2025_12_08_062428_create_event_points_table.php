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
        Schema::create('event_points', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('user_id');
            $table->enum('point_type', ['swap', 'donation', 'event'])->default('swap');
            $table->string('Title');
            $table->string('Description');
            $table->string('category')->nullable();
            // Location
            $table->float('longitude')->nullable();
            $table->float('latitude')->nullable();

            $table->text('image')->nullable();
            $table->timestamp('start_time');
            $table->timestamp('end_time');


            $table->boolean('is_completed')->default(false);
            $table->boolean('is_hidden')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_points');
    }
};
