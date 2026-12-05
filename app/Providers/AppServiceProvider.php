<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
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
        // Tanggal pakai bahasa Indonesia, misal "12 Nov 2026"
        Carbon::setLocale('id');

        // @rupiah(150000) -> Rp 150.000
        Blade::directive('rupiah', function ($angka) {
            return "<?php echo 'Rp '.number_format((float) ($angka), 0, ',', '.'); ?>";
        });
    }
}
