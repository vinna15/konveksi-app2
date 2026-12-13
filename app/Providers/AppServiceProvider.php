<?php

namespace App\Providers;

use Carbon\Carbon;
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
        Carbon::setLocale('id');

        // @rp($nilai) => "Rp 5.920.000"
        Blade::directive('rp', fn (string $expression) => "<?php echo \\App\\Support\\Format::rupiah({$expression}); ?>");

        // @cm($nilai) => "104 cm"
        Blade::directive('cm', fn (string $expression) => "<?php echo \\App\\Support\\Format::cm({$expression}); ?>");
    }
}