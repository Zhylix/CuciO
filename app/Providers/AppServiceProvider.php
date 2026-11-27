<?php

namespace App\Providers;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryUsage;
use App\Models\Transaction;
use App\Observers\ExpenseObserver;
use App\Observers\InventoryItemObserver;
use App\Observers\InventoryPurchaseObserver;
use App\Observers\InventoryUsageObserver;
use App\Observers\TransactionObserver;
use App\Services\Sheets\GoogleSheetsClient;
use App\Services\Sheets\NullSheetsClient;
use App\Services\Sheets\SheetsClientInterface;
use App\Support\DateTimeHelper;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SheetsClientInterface::class, function ($app) {
            if (config('services.google_sheets.enabled', config('sheets.enabled', false))) {
                return $app->make(GoogleSheetsClient::class);
            }

            return $app->make(NullSheetsClient::class);
        });
    }

    public function boot(): void
    {
        Transaction::observe(TransactionObserver::class);
        Expense::observe(ExpenseObserver::class);
        InventoryPurchase::observe(InventoryPurchaseObserver::class);
        InventoryUsage::observe(InventoryUsageObserver::class);
        InventoryItem::observe(InventoryItemObserver::class);

        Blade::directive('wib', function (string $expression): string {
            return "<?php echo e(\\" . DateTimeHelper::class . "::formatDisplay({$expression})); ?>";
        });

        RateLimiter::for('profile-password', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });
    }
}
