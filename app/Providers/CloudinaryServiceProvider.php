<?php

namespace App\Providers;

use App\Services\CloudinaryServiceAdapter;
use Cloudinary\Cloudinary;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class CloudinaryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Cloudinary::class, function () {
            return new Cloudinary(config('filesystems.disks.cloudinary.url'));
        });
    }

    public function boot(): void
    {
        Storage::extend('cloudinary', function ($app, $config) {
            $cloudinary = new Cloudinary($config['url']);
            $adapter = new CloudinaryServiceAdapter($cloudinary, $config['prefix'] ?? '');

            return new FilesystemAdapter(
                new Filesystem($adapter, $config),
                $adapter,
                $config
            );
        });
    }
}
