<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['name' => 'Pakistan Steel Mills', 'company' => 'Pakistan Steel Mills', 'email' => 'sales@paksteel.com', 'phone' => '+92 21 99261111', 'address' => 'Bin Qasim, Karachi', 'payment_due' => 0],
            ['name' => 'Amreli Steels', 'company' => 'Amreli Steels', 'email' => 'info@amreli.com', 'phone' => '+92 21 111111111', 'address' => 'SITE Area, Karachi', 'payment_due' => 0],
            ['name' => 'Aga Steel Industries', 'company' => 'Aga Steel Industries', 'email' => 'sales@agasteel.com', 'phone' => '+92 21 34567890', 'address' => 'Hub Balochistan', 'payment_due' => 0],
            ['name' => 'ISL Steel', 'company' => 'ISL Steel', 'email' => 'contact@islsteel.com', 'phone' => '+92 21 23456789', 'address' => 'Port Qasim, Karachi', 'payment_due' => 0],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::firstOrCreate(
                ['email' => $supplier['email']],
                $supplier
            );
        }
    }
}
