<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'bucket_id',
        'parent_path',
        'full_path',
        'name',
        'type',
        'disk_path',
        'mime_type',
        'extension',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function bucket(): BelongsTo
    {
        return $this->belongsTo(Bucket::class);
    }
}
