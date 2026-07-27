<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('paymentable_type');
            $table->unsignedBigInteger('paymentable_id');
            $table->decimal('amount', 15, 2)->default(0);
            $table->enum('payment_type', ['receive', 'pay']);
            $table->enum('payment_method', ['cash', 'bank', 'cheque', 'upi'])->default('cash');
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->date('payment_date');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['paymentable_type', 'paymentable_id']);
            $table->index('payment_type');
            $table->index('payment_method');
            $table->index('payment_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
