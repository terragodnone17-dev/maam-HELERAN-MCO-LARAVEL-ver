<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

Artisan::command('station:setup {--test-password}', function () {
    if (!is_file(database_path('database.sqlite'))) {
        touch(database_path('database.sqlite'));
    }
    $this->call('migrate', ['--force' => true]);
    if (DB::table('Admin_Account')->exists()) {
        $this->info('The station is already initialized.');
        return;
    }

    $password = $this->option('test-password') ? 'admin123' : $this->secret('Choose an administrator password (8 to 72 characters)');
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        $this->error('Enter a password between 8 and 72 bytes.');
        return 1;
    }

    DB::transaction(function () use ($password) {
        $now = now()->toISOString();
        DB::table('Admin_Account')->insert([
            'admin_id' => 1,
            'username' => 'admin',
            'password_hash' => Hash::make($password),
            'salt' => '',
            'full_name' => 'Station Administrator',
            'created_at' => $now,
        ]);
        $catalog = json_decode(file_get_contents(database_path('catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::table('Products')->insert($catalog['products']);
        foreach ($catalog['stock'] as $stock) {
            DB::table('Inventory_Movements')->insert([
                'product_id' => $stock['product_id'],
                'movement_type' => 'initial_stock',
                'quantity' => $stock['qty'],
                'reason' => 'Initial test inventory',
                'created_at' => $now,
                'admin_id' => 1,
            ]);
        }
        app(App\Models\StationData::class)->audit('SYSTEM_INIT', 'Database', 'ALL', 'Laravel station database initialized.');
    });
    $this->info('Station initialized. Sign in with username admin.');
})->purpose('Initialize the local WRMS database and admin account');
