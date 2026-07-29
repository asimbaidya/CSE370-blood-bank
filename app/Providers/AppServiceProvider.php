<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\BloodBagRepository;
use App\Repositories\Contracts\BloodBagRepositoryInterface;
use App\Repositories\Contracts\HospitalRepositoryInterface;
use App\Repositories\Contracts\SearchRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\HospitalRepository;
use App\Repositories\SearchRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Enterprise Application Service Provider
 * Binds interfaces to implementation concrete classes for Dependency Injection.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(BloodBagRepositoryInterface::class, BloodBagRepository::class);
        $this->app->bind(SearchRepositoryInterface::class, SearchRepository::class);
        $this->app->bind(HospitalRepositoryInterface::class, HospitalRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
