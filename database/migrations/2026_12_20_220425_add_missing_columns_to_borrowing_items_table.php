<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowing_items', function (Blueprint $table) {

            $table->foreignId('borrowing_id')
                ->constrained('borrowings')
                ->cascadeOnDelete();

            $table->foreignId('book_id')
                ->constrained('books')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->date('return_date');

            $table->unsignedInteger('returned_quantity')
                ->default(0);

            $table->enum('return_status', [
                'not_returned',
                'partially_returned',
                'returned'
            ])->default('not_returned');

        });
    }

    public function down(): void
    {
        Schema::table('borrowing_items', function (Blueprint $table) {

            $table->dropForeign(['borrowing_id']);
            $table->dropForeign(['book_id']);

            $table->dropColumn([
                'borrowing_id',
                'book_id',
                'quantity',
                'return_date',
                'returned_quantity',
                'return_status'
            ]);

        });
    }
};