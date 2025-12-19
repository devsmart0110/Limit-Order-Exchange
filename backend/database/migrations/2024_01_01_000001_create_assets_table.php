<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('symbol', 10)->comment('e.g., BTC, ETH');
            $table->decimal('amount', 20, 8)->default(0)->comment('Available asset');
            $table->decimal('locked_amount', 20, 8)->default(0)->comment('Reserved for open sell orders');
            $table->timestamps();
            
            $table->unique(['user_id', 'symbol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};

