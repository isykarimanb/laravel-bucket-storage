<?php

use App\Http\Controllers\BucketStorageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BucketStorageController::class, 'index'])->name('storage.index');

// API Endpoints untuk Frontend Alpine.js
Route::prefix('api')->group(function () {
    Route::get('/storage/state', [BucketStorageController::class, 'state'])->name('api.storage.state');
    Route::post('/buckets', [BucketStorageController::class, 'storeBucket'])->name('api.buckets.store');
    Route::delete('/buckets/{bucket}', [BucketStorageController::class, 'destroyBucket'])->name('api.buckets.destroy');
    Route::post('/folders', [BucketStorageController::class, 'storeFolder'])->name('api.folders.store');
    Route::post('/files/upload', [BucketStorageController::class, 'uploadFiles'])->name('api.files.upload');
    Route::get('/items/{item}/preview', [BucketStorageController::class, 'preview'])->name('api.items.preview');
    Route::get('/items/{item}/download', [BucketStorageController::class, 'download'])->name('api.items.download');
    Route::delete('/items/{item}', [BucketStorageController::class, 'destroyItem'])->name('api.items.destroy');
});
