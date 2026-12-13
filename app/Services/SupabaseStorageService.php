<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SupabaseStorageService
{
    public function uploadProof(UploadedFile $file, string $folder): string
    {
        $baseUrl = rtrim((string) config('services.supabase.url'), '/');
        $serviceKey = (string) config('services.supabase.service_key');
        $bucket = (string) config('services.supabase.bucket', 'mrz-proofs');

        if ($baseUrl === '' || $serviceKey === '') {
            throw new RuntimeException('SUPABASE_URL atau SUPABASE_SERVICE_ROLE_KEY belum diatur di .env.');
        }

        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $path = trim($folder, '/') . '/' . now()->format('YmdHis') . '-' . Str::random(10) . '.' . $extension;

        $response = Http::withHeaders([
            'apikey' => $serviceKey,
            'Authorization' => 'Bearer ' . $serviceKey,
            'Content-Type' => $file->getMimeType() ?: 'image/jpeg',
            'x-upsert' => 'true',
        ])
            ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'image/jpeg')
            ->post("{$baseUrl}/storage/v1/object/{$bucket}/{$path}");

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengunggah bukti ke Supabase Storage: ' . $response->body());
        }

        return "{$baseUrl}/storage/v1/object/public/{$bucket}/{$path}";
    }
}