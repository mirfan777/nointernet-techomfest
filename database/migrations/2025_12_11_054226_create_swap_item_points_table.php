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
        Schema::create('swap_item_points', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('user_id');
            $table->string('Title');
            $table->string('Description');
            $table->integer('Condition')->default(1); // 1 to 5 scale
            $table->string('category')->nullable();
            // Location
            $table->float('longitude')->nullable();
            $table->float('latitude')->nullable();
            $table->text('image')->nullable();

            $table->boolean('hidden')->default(false);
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
        Schema::dropIfExists('swap_item_points');
    }
};
