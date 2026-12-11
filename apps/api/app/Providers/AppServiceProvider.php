<?php

declare(strict_types=1);

namespace App\Providers;

use App\Apis\Bachs\BachsPaymentProvider;
use App\Apis\Bachs\BachsVirtualAccountProvider;
use App\Apis\CloudflareR2\CloudflareR2MediaStorage;
use App\Interfaces\MediaStorageInterface;
use App\Interfaces\PaymentProviderInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\VirtualAccountProviderInterface;
use App\Repositories\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepositoryInterface::class => EloquentUserRepository::class,
        PaymentProviderInterface::class => BachsPaymentProvider::class,
        VirtualAccountProviderInterface::class => BachsVirtualAccountProvider::class,
        MediaStorageInterface::class => CloudflareR2MediaStorage::class,
    ];

    public function boot(): void
    {
        $this->registerDomainMigrationDirectories();
    }

    private function registerDomainMigrationDirectories(): void
    {
        $domainMigrationDirectories = glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [];

        $this->loadMigrationsFrom($domainMigrationDirectories);
    }
}
