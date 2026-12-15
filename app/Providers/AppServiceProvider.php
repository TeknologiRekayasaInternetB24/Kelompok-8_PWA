<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\DailyMenu;
use App\Models\FoodItem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // One-time auto-migrate & seed on Vercel cold start if Neon DB is still empty
        if (getenv('VERCEL') && ! file_exists('/tmp/.db_migrated')) {
            try {
                if (! Schema::hasTable('users')) {
                    Artisan::call('migrate', ['--force' => true]);
                    if (getenv('SEED_DATABASE') === 'true') {
                        Artisan::call('db:seed', ['--force' => true]);
                    }
                }
                @file_put_contents('/tmp/.db_migrated', '1');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // The homepage catalog depends on categories, food items, and daily menus.
        $flushHomeMenuCache = static function (): void {
            foreach ([
                'monday', 'tuesday', 'wednesday', 'thursday',
                'friday', 'saturday', 'sunday',
            ] as $day) {
                Cache::forget("home.daily-menus.{$day}");
            }

            Cache::forget('home.categories');
        };

        foreach ([Category::class, FoodItem::class, DailyMenu::class] as $model) {
            $model::saved(static function ($record) use ($flushHomeMenuCache): void {
                $flushHomeMenuCache();
            });

            $model::deleted(static function ($record) use ($flushHomeMenuCache): void {
                $flushHomeMenuCache();
            });
        }
    }
}
