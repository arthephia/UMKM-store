<?php

namespace App\Providers;

use App\Models\StoreSetting;
use App\Services\CartService;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const GUEST_SESSION_BINDING = 'cart.guest_session_id';

    public function register(): void
    {
        // Satu instance per request (aman untuk Octane). Dibuang otomatis saat store_settings disimpan.
        $this->app->scoped('store.settings', function () {
            // Aman saat `php artisan migrate` pertama kali dijalankan.
            return Schema::hasTable('store_settings') ? StoreSetting::current() : new StoreSetting();
        });

        $this->app->scoped(CartService::class);
    }

    public function boot(): void
    {
        // Data toko tersedia di semua view sebagai $store.
        View::composer('*', function ($view) {
            $view->with('store', app('store.settings'));
        });

        $this->registerCartMergeListeners();
    }

    /**
     * Cart merge saat login/registrasi.
     *
     * SessionGuard::login() memanggil session->migrate() SEBELUM event Login dikirim, sehingga ID sesi guest
     * sudah berganti saat event Login diterima. Karena itu ID sesi guest direkam lebih awal, pada event
     * Attempting (login) atau Registered (registrasi), lalu dipakai saat event Login.
     */
    private function registerCartMergeListeners(): void
    {
        $remember = function () {
            if (! auth()->check()) {
                app()->instance(self::GUEST_SESSION_BINDING, session()->getId());
            }
        };

        Event::listen(Attempting::class, $remember);
        Event::listen(Registered::class, $remember);

        Event::listen(Login::class, function (Login $event) {
            if (! app()->bound(self::GUEST_SESSION_BINDING)) {
                return;
            }

            $guestSession = app(self::GUEST_SESSION_BINDING);
            app()->forgetInstance(self::GUEST_SESSION_BINDING);

            if (is_string($guestSession) && $guestSession !== '') {
                app(CartService::class)->mergeGuestCart($guestSession, $event->user);
            }
        });
    }
}
