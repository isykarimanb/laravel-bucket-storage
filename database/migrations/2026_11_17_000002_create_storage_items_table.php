<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bucket_id')->constrained('buckets')->onDelete('cascade');
            $table->string('parent_path')->default('');
            $table->string('full_path');
            $table->string('name');
            $table->enum('type', ['folder', 'file'])->default('file');
            $table->string('disk_path')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();

            $table->index(['bucket_id', 'parent_path']);
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storage_items');
    }
};
