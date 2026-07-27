<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('sale_date');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('cutting_charges', 15, 2)->default(0);
            $table->decimal('loading_charges', 15, 2)->default(0);
            $table->enum('discount_type', ['amount', 'percentage'])->nullable();
            $table->decimal('discount_value', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->enum('payment_type', ['cash', 'credit', 'split'])->default('cash');
            $table->text('notes')->nullable();
            $table->enum('status', ['completed', 'returned', 'partial'])->default('completed');
            $table->boolean('is_hold')->default(false);
            $table->foreignId('held_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('invoice_number');
            $table->index('customer_id');
            $table->index('sale_date');
            $table->index('payment_type');
            $table->index('status');
            $table->index('is_hold');
            $table->index('held_by');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
