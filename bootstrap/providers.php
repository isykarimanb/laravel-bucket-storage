<?php

namespace App\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (env('VERCEL') || config('app.env') === 'production') {
            URL::forceScheme('https');

            if (!is_dir('/tmp/views')) {
                @mkdir('/tmp/views', 0755, true);
            }
        }

        // Otomatis menyiapkan skema tabel di database cloud jika belum dimigrasi
        try {
            if (config('database.default') === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath && !file_exists($dbPath)) {
                    @mkdir(dirname($dbPath), 0755, true);
                    @touch($dbPath);
                }
            }

            if (!Schema::hasTable('buckets')) {
                Schema::create('buckets', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 63)->unique();
                    $table->string('description')->nullable();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('storage_items')) {
                Schema::create('storage_items', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('bucket_id')->constrained('buckets')->onDelete('cascade');
                    $table->string('parent_path')->default('');
                    $table->string('full_path');
                    $table->string('name');
                    $table->string('type', 20)->default('file');
                    $table->string('disk_path')->nullable();
                    $table->string('mime_type')->nullable();
                    $table->string('extension', 20)->nullable();
                    $table->unsignedBigInteger('size')->default(0);
                    $table->timestamps();

                    $table->index(['bucket_id', 'parent_path']);
                    $table->index('name');
                });
            }
        } catch (\Throwable $e) {
            // Abaikan saat proses build/CLI awal sebelum koneksi database siap
        }
    }
}