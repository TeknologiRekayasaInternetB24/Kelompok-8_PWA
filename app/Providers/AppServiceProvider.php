<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\DailyMenu;
use App\Models\FoodItem;
use Illuminate\Support\Facades\Cache;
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
