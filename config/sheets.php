<?php

return [
    'enabled' => (bool) env('SHEETS_SYNC_ENABLED', false),

    'immediate' => (bool) env('SHEETS_SYNC_IMMEDIATE', false),

    'spreadsheet_id' => env('GOOGLE_SHEETS_SPREADSHEET_ID', ''),

    'service_account_json_path' => env(
        'GOOGLE_SERVICE_ACCOUNT_JSON_PATH',
        storage_path('app/google/service-account.json')
    ),

    'queue' => env('SHEETS_QUEUE_NAME', 'sheets'),

    'debounce_seconds' => (int) env('SHEETS_DEBOUNCE_SECONDS', 8),

    'tabs' => [
        'income' => 'Income',
        'income_detail' => 'Income Detail',
        'expenses' => 'Expenses',
        'expense_summary' => 'Expense Summary',
        'inventory_purchases' => 'Inventory Purchases',
        'inventory_usage' => 'Inventory Usage',
        'stock_balance' => 'Stock Balance',
        'monthly_summary' => 'Monthly Summary',
        'sales_daily' => 'Penjualan Harian',
        'sales_weekly' => 'Penjualan Mingguan',
        'sales_monthly' => 'Penjualan Bulanan',
        'sales_comparison' => 'Perbandingan Sales',
    ],
];
