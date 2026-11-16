<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->useCurrentRequestForUrls();
    }

    /**
     * Buat URL aset/storage mengikuti host yang dipakai pengunjung.
     *
     * Tanpa ini, config/filesystems.php memakai APP_URL (http://localhost/...),
     * sehingga logo & lampiran yang dibuka lewat IP LAN menunjuk ke localhost
     * milik komputer pengunjung dan gagal dimuat.
     */
    protected function useCurrentRequestForUrls(): void
    {
        if (app()->runningInConsole() || ! request()) {
            return;
        }

        $base = rtrim(request()->getSchemeAndHttpHost() . request()->getBaseUrl(), '/');

        if ($base === '') {
            return;
        }

        config([
            'filesystems.disks.public.url' => $base . '/storage',
            'app.url' => $base,
        ]);

        URL::forceRootUrl($base);
    }
}
