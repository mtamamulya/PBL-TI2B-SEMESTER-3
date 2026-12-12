<?php

namespace App\Providers;

use App\BackendKel2\Workflow\BuatPrestasiSaatKegiatanSelesai;
use App\BackendKel2\Workflow\StatusChanged;
use App\Models\User;
use App\Repositories\JsonKurikulumRepository;
use App\Repositories\JsonMataKuliahRepository;
use App\Repositories\KurikulumRepository;
use App\Repositories\MataKuliahRepository;
use App\Support\LostConnectionDetector;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Database\LostConnectionDetector as LostConnectionDetectorContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LostConnectionDetectorContract::class, LostConnectionDetector::class);

        // TODO-DB: ganti ke EloquentKurikulumRepository / EloquentMataKuliahRepository saat database dipakai
        $this->app->bind(
            KurikulumRepository::class,
            JsonKurikulumRepository::class
        );
        $this->app->bind(
            MataKuliahRepository::class,
            JsonMataKuliahRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $protectDatabase = static function (?string $name = null): void {
                $connection = DB::connection($name);
                $hosts = (array) $connection->getConfig('host');
                $cloud = array_filter($hosts, fn ($host) => str_ends_with(strtolower((string) $host), '.tidbcloud.com'));
                DB::prohibitDestructiveCommands($cloud || $connection->getDatabaseName() === 'sikap_kelompok3');
            };
            $protectDatabase();
            Event::listen(CommandStarting::class, static function (CommandStarting $event) use ($protectDatabase): void {
                if (in_array($event->command, ['db:wipe', 'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback'], true)) {
                    $protectDatabase($event->input->getParameterOption('--database', null));
                }
            });
        }

        // Butir 4.02: Gate resmi review-workflow bersama BE-1
        Gate::define('review-workflow', function (User $user): bool {
            $role = mb_strtolower((string) $user->role?->nama_role);

            return in_array($role, ['admin', 'kaprodi', 'dosen'], true);
        });

        // Butir 4.03: Listener otomatis saat status kegiatan berubah menjadi selesai
        Event::listen(StatusChanged::class, BuatPrestasiSaatKegiatanSelesai::class);

        // Butir 4.05: Rate limiting API dan autentikasi
        RateLimiter::for('api', fn ($request) => Limit::perMinute(60)->by($request->user()?->getKey() ?: $request->ip()));

        RateLimiter::for('lupa-sandi-kirim', fn ($request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('lupa-sandi', fn ($request) => Limit::perMinute(10)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
