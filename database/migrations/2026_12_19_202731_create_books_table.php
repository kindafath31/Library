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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('name_Arabic');
             $table->string('name_English');
            $table->string('author');
            $table->foreignId('category_id')
            ->constrained('categories')
            ->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('price',10,2)->default(0);
            $table->text('description_Arabic')->nullable();
                        $table->text('description_English')->nullable();

        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
