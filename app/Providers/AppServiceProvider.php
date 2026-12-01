<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Blade::directive('wib', fn ($e) => "<?php echo \\App\\Support\\Fmt::dt($e); ?>");
        Blade::directive('idr', fn ($e) => "<?php echo \\App\\Support\\Fmt::idr($e); ?>");
    }
}
