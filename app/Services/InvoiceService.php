<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ReturnRecord;
use App\Models\Sale;

class InvoiceService
{
    public function generateInvoiceNumber(): string
    {
        $lastSale = Sale::orderByDesc('id')->first();

        if ($lastSale && $lastSale->invoice_number) {
            $lastNumber = (int) str_replace('INV-', '', $lastSale->invoice_number);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return 'INV-' . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    public function generatePurchaseNumber(): string
    {
        $lastPurchase = Purchase::orderByDesc('id')->first();

        if ($lastPurchase && $lastPurchase->purchase_number) {
            $lastNumber = (int) str_replace('PUR-', '', $lastPurchase->purchase_number);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return 'PUR-' . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    public function generateReturnNumber(): string
    {
        $lastReturn = ReturnRecord::orderByDesc('id')->first();

        if ($lastReturn && $lastReturn->return_number) {
            $lastNumber = (int) str_replace('RET-', '', $lastReturn->return_number);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return 'RET-' . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    public function generateCustomerId(): string
    {
        $lastCustomer = Customer::orderByDesc('id')->first();

        if ($lastCustomer && $lastCustomer->customer_id) {
            $lastNumber = (int) str_replace('CUS-', '', $lastCustomer->customer_id);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return 'CUS-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
    }

    public function generateProductCode(): string
    {
        $lastProduct = Product::orderByDesc('id')->first();

        if ($lastProduct && $lastProduct->code) {
            $lastNumber = (int) str_replace('PRD-', '', $lastProduct->code);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return 'PRD-' . str_pad($newNumber, 5, '0', STR_PAD_LEFT);
    }
}
