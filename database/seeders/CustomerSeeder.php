<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['customer_id' => 'CUST-0001', 'name' => 'Ahmed Construction', 'email' => 'ahmed@construction.com', 'phone' => '+92 300 1234567', 'address' => 'Saddar, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0002', 'name' => 'Khan Builders', 'email' => 'info@khanbuilders.com', 'phone' => '+92 321 2345678', 'address' => 'Gulshan-e-Iqbal, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0003', 'name' => 'Steel Works Engineering', 'email' => 'contact@steelworks.pk', 'phone' => '+92 333 3456789', 'address' => 'SITE Area, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0004', 'name' => 'National Fabricators', 'email' => 'sales@nfab.com', 'phone' => '+92 345 4567890', 'address' => 'North Nazimabad, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0005', 'name' => 'Premier Steel Traders', 'email' => 'premier@traders.com', 'phone' => '+92 300 5678901', 'address' => 'Lyari, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0006', 'name' => 'Bhutto Engineering Works', 'email' => 'bhutto@engineering.pk', 'phone' => '+92 312 6789012', 'address' => 'Korangi, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
            ['customer_id' => 'CUST-0007', 'name' => 'Hussain Metal Works', 'email' => 'hussain@metalworks.com', 'phone' => '+92 345 7890123', 'address' => 'Orangi Town, Karachi', 'current_balance' => 0, 'credit_limit' => 999999999],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(
                ['customer_id' => $customer['customer_id']],
                $customer
            );
        }
    }
}
