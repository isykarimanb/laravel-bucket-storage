<?php

namespace App\Http\Controllers;

use App\Models\Bucket;
use App\Models\StorageItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BucketStorageController extends Controller
{
    private function storageDisk(): string
    {
        return config('filesystems.default', 'public');
    }

    private function isS3Unconfigured(): bool
    {
        return $this->storageDisk() === 's3' && empty(config('filesystems.disks.s3.bucket'));
    }

    public function index(): View
    {
        return view('storage.index');
    }

    public function state(Request $request): JsonResponse
    {
        $buckets = Bucket::withCount([
            'items as files_count' => function ($query) {
                $query->where('type', 'file');
            }
        ])->orderBy('id', 'asc')->get();

        $activeBucketId = $request->integer('bucket_id');
        $currentPath = (string) $request->input('path', '');
        $search = trim((string) $request->input('search', ''));

        $activeBucket = $activeBucketId
            ? $buckets->firstWhere('id', $activeBucketId)
            : $buckets->first();

        $items = collect();

        if ($search !== '') {
            $items = StorageItem::with('bucket:id,name')
                ->where('name', 'like', '%' . $search . '%')
                ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
                ->orderBy('name', 'asc')
                ->get();
        } elseif ($activeBucket) {
            $items = StorageItem::with('bucket:id,name')
                ->where('bucket_id', $activeBucket->id)
                ->where('parent_path', $currentPath)
                ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
                ->orderBy('name', 'asc')
                ->get();
        }

        $totalBytes = (int) StorageItem::where('type', 'file')->sum('size');

        return response()->json([
            'buckets' => $buckets,
            'active_bucket' => $activeBucket,
            'current_path' => $currentPath,
            'items' => $items,
            'total_bytes' => $totalBytes,
            'bucket_count' => $buckets->count(),
        ]);
    }

    public function storeBucket(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:3',
                'max:63',
                'regex:/^[a-z0-9][a-z0-9-_]{1,61}[a-z0-9]$/',
                'unique:buckets,name',
            ],
        ], [
            'name.required' => 'Nama bucket wajib diisi.',
            'name.regex' => 'Nama bucket harus huruf kecil, angka, tanda hubung (-) atau underscore (_), minimal 3 karakter.',
            'name.unique' => 'Nama bucket sudah digunakan.',
        ]);

        $bucket = Bucket::create([
            'name' => strtolower(trim($validated['name'])),
        ]);

        // Direktori fisik hanya dibuat pada disk lokal; di S3/Neon folder bersifat virtual prefix
        if ($this->storageDisk() !== 's3') {
            Storage::disk($this->storageDisk())->makeDirectory('buckets/' . $bucket->name);
        }

        return response()->json([
            'message' => 'Bucket "' . $bucket->name . '" berhasil dibuat.',
            'bucket' => $bucket,
        ], 201);
    }

    public function destroyBucket(Bucket $bucket): JsonResponse
    {
        $name = $bucket->name;

        if (!$this->isS3Unconfigured()) {
            try {
                Storage::disk($this->storageDisk())->deleteDirectory('buckets/' . $name);
            } catch (\Throwable $e) {
                // Abaikan jika prefix virtual S3 kosong
            }
        }

        $bucket->delete();

        return response()->json([
            'message' => 'Bucket "' . $name . '" berhasil dihapus.',
        ]);
    }

    public function storeFolder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bucket_id' => 'required|exists:buckets,id',
            'parent_path' => 'nullable|string',
            'name' => 'required|string|max:120',
        ]);

        $bucket = Bucket::findOrFail($validated['bucket_id']);
        $parentPath = (string) ($validated['parent_path'] ?? '');
        $cleanFolder = str_replace(['/', chr(92)], '_', trim($validated['name']));

        if ($cleanFolder === '') {
            return response()->json(['message' => 'Nama folder tidak valid.'], 422);
        }

        $exists = StorageItem::where('bucket_id', $bucket->id)
            ->where('parent_path', $parentPath)
            ->where('type', 'folder')
            ->whereRaw('LOWER(name) = ?', [strtolower($cleanFolder)])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Folder "' . $cleanFolder . '" sudah ada di lokasi ini.',
            ], 422);
        }

        $fullPath = $parentPath . $cleanFolder . '/';
        $diskPath = 'buckets/' . $bucket->name . '/' . trim($fullPath, '/');

        if ($this->storageDisk() !== 's3') {
            Storage::disk($this->storageDisk())->makeDirectory($diskPath);
        }

        $folder = StorageItem::create([
            'bucket_id' => $bucket->id,
            'parent_path' => $parentPath,
            'full_path' => $fullPath,
            'name' => $cleanFolder,
            'type' => 'folder',
            'disk_path' => $diskPath,
            'mime_type' => 'inode/directory',
            'extension' => 'folder',
            'size' => 0,
        ]);

        return response()->json([
            'message' => 'Folder "' . $cleanFolder . '" berhasil dibuat.',
            'folder' => $folder,
        ], 201);
    }

    public function uploadFiles(Request $request): JsonResponse
    {
        if ($this->isS3Unconfigured()) {
            return response()->json([
                'message' => 'Penyimpanan S3 / Neon Object Storage belum dikonfigurasi di Environment Variables Vercel (AWS_BUCKET masih kosong).',
            ], 422);
        }

        $maxKb = env('VERCEL') ? 4096 : 20480;
        $maxLabel = env('VERCEL') ? '4 MB (batas Vercel Serverless)' : '20 MB';

        $request->validate([
            'bucket_id' => 'required|exists:buckets,id',
            'parent_path' => 'nullable|string',
            'files' => 'required|array|min:1',
            'files.*' => "file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,txt|max:{$maxKb}",
        ], [
            'files.*.mimes' => 'Format file harus PDF, DOCX, XLSX, JPG, PNG, atau TXT.',
            'files.*.max' => "Ukuran maksimal per file adalah {$maxLabel}.",
        ]);

        $bucket = Bucket::findOrFail($request->integer('bucket_id'));
        $parentPath = (string) $request->input('parent_path', '');
        $targetDir = 'buckets/' . $bucket->name . ($parentPath !== '' ? '/' . trim($parentPath, '/') : '');

        $uploadedCount = 0;

        foreach ($request->file('files') as $file) {
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            $safeDiskName = time() . '_' . Str::random(5) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);

            $storedPath = $file->storeAs($targetDir, $safeDiskName, $this->storageDisk());

            StorageItem::create([
                'bucket_id' => $bucket->id,
                'parent_path' => $parentPath,
                'full_path' => $parentPath . $originalName,
                'name' => $originalName,
                'type' => 'file',
                'disk_path' => $storedPath,
                'mime_type' => $file->getClientMimeType(),
                'extension' => $ext,
                'size' => $file->getSize(),
            ]);

            $uploadedCount++;
        }

        return response()->json([
            'message' => "{$uploadedCount} file berhasil diunggah ke {$bucket->name}/{$parentPath}",
        ], 201);
    }

    public function preview(StorageItem $item)
    {
        $disk = Storage::disk($this->storageDisk());
        abort_if($item->type !== 'file' || !$item->disk_path || !$disk->exists($item->disk_path), 404);

        return $disk->response($item->disk_path, $item->name, [
            'Content-Type' => $item->mime_type ?: 'application/octet-stream',
        ]);
    }

    public function download(StorageItem $item)
    {
        $disk = Storage::disk($this->storageDisk());
        abort_if($item->type !== 'file' || !$item->disk_path || !$disk->exists($item->disk_path), 404);

        return $disk->download($item->disk_path, $item->name);
    }

    public function destroyItem(StorageItem $item): JsonResponse
    {
        $name = $item->name;
        $disk = Storage::disk($this->storageDisk());

        if ($item->type === 'folder') {
            if (!$this->isS3Unconfigured() && $item->disk_path) {
                try {
                    $disk->deleteDirectory($item->disk_path);
                } catch (\Throwable $e) {
                    // Abaikan jika prefix virtual S3 kosong
                }
            }
            StorageItem::where('bucket_id', $item->bucket_id)
                ->where('parent_path', 'like', $item->full_path . '%')
                ->delete();
        } else {
            if (!$this->isS3Unconfigured() && $item->disk_path) {
                try {
                    $disk->delete($item->disk_path);
                } catch (\Throwable $e) {
                    // Abaikan jika objek sudah tidak ada di S3
                }
            }
        }

        $item->delete();

        return response()->json([
            'message' => '"' . $name . '" berhasil dihapus.',
        ]);
    }
}
