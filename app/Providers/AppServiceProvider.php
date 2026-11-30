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
        // @rupiah($angka) -> Rp35.000   |   @trx($id) -> TRX-0001
        Blade::directive('rupiah', fn ($e) => "<?php echo 'Rp' . number_format((float) ({$e}), 0, ',', '.'); ?>");
        Blade::directive('trx', fn ($e) => "<?php echo 'TRX-' . str_pad((string) ({$e}), 4, '0', STR_PAD_LEFT); ?>");
    }
}
