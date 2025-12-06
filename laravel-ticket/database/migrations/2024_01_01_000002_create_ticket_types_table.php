<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Dewasa, Anak-anak, Lansia
            $table->decimal('price', 12, 2);
            $table->integer('quota');
            $table->date('available_date');
            $table->timestamps();
            
            // Index untuk pencarian berdasarkan event dan tanggal
            $table->index(['event_id', 'available_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};
