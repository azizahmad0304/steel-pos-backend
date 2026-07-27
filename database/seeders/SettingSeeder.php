<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Business
            ['group' => 'business', 'key' => 'company_name', 'value' => 'Steel POS'],
            ['group' => 'business', 'key' => 'address', 'value' => 'Industrial Area, Karachi, Pakistan'],
            ['group' => 'business', 'key' => 'phone', 'value' => '+92 21 12345678'],
            ['group' => 'business', 'key' => 'email', 'value' => 'info@steelpos.com'],
            ['group' => 'business', 'key' => 'logo', 'value' => null],

            // Receipt
            ['group' => 'receipt', 'key' => 'invoice_size', 'value' => 'A4'],
            ['group' => 'receipt', 'key' => 'footer_text', 'value' => 'Thank you for your business!'],
            ['group' => 'receipt', 'key' => 'show_logo', 'value' => '1'],
            ['group' => 'receipt', 'key' => 'show_signature', 'value' => '1'],

            // Tax
            ['group' => 'tax', 'key' => 'default_tax_rate', 'value' => '17'],

            // Currency
            ['group' => 'currency', 'key' => 'symbol', 'value' => 'PKR'],
            ['group' => 'currency', 'key' => 'position', 'value' => 'before'],

            // System
            ['group' => 'system', 'key' => 'date_format', 'value' => 'Y-m-d'],
            ['group' => 'system', 'key' => 'time_zone', 'value' => 'Asia/Karachi'],

            // Printer (Thermal)
            ['group' => 'printer', 'key' => 'paper_size', 'value' => '80mm'],
            ['group' => 'printer', 'key' => 'copies', 'value' => '1'],
            ['group' => 'printer', 'key' => 'header_text', 'value' => ''],
            ['group' => 'printer', 'key' => 'footer_text', 'value' => 'Thank you for your business!'],
            ['group' => 'printer', 'key' => 'show_logo', 'value' => 'false'],
            ['group' => 'printer', 'key' => 'show_barcode', 'value' => 'false'],
            ['group' => 'printer', 'key' => 'show_phone', 'value' => 'true'],
            ['group' => 'printer', 'key' => 'auto_print', 'value' => 'false'],

            // WhatsApp
            ['group' => 'whatsapp', 'key' => 'enabled', 'value' => 'false'],
            ['group' => 'whatsapp', 'key' => 'provider', 'value' => 'callmebot'],
            ['group' => 'whatsapp', 'key' => 'api_key', 'value' => ''],
            ['group' => 'whatsapp', 'key' => 'api_url', 'value' => ''],
            ['group' => 'whatsapp', 'key' => 'auto_invoice', 'value' => 'false'],
            ['group' => 'whatsapp', 'key' => 'send_reminders', 'value' => 'false'],
            ['group' => 'whatsapp', 'key' => 'invoice_template', 'value' => "Dear {customer_name},\n\nYour invoice #{invoice_number} is ready.\nTotal: Rs. {total}\nPaid: Rs. {paid}\nDue: Rs. {due}\n\nThank you for your business!\n{company_name}"],
            ['group' => 'whatsapp', 'key' => 'reminder_template', 'value' => "Dear {customer_name},\n\nThis is a friendly reminder that you have an outstanding balance of Rs. {overdue_balance}.\n\nPlease clear your dues at your earliest convenience.\n\nThank you,\n{company_name}"],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['group' => $setting['group'], 'key' => $setting['key']],
                ['value' => $setting['value']]
            );
        }
    }
}
