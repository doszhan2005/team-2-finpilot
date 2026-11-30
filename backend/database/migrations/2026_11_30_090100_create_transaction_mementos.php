<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_mementos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('original_id');
            $table->json('snapshot');
            $table->timestamp('expires_at')->index();
            $table->unique(['user_id', 'original_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_mementos');
    }
};
