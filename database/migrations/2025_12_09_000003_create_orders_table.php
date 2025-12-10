<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('symbol', 10);
            $table->enum('side', ['buy', 'sell']);
            $table->decimal('price', 18, 8);
            $table->decimal('amount', 18, 8);
            $table->decimal('filled_amount', 18, 8)->default(0);
            $table->decimal('locked_value', 18, 8)->default(0);
            $table->tinyInteger('status')->default(1)->comment('1=open, 2=filled, 3=cancelled');
            $table->timestamps();

            $table->index(['symbol', 'status', 'side', 'price']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
