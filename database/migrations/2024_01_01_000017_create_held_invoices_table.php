<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('held_invoices', function (Blueprint $table) {
            $table->id();
            $table->json('invoice_data');
            $table->foreignId('held_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index('held_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('held_invoices');
    }
};
