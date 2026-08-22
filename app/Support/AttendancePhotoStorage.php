<?php

namespace App\Support;

use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendancePhotoStorage
{
    public function store(HttpRequest $request, string $fieldName = 'photo'): ?array
    {
        if ($request->hasFile($fieldName)) {
            $file = $request->file($fieldName);
            $binary = file_get_contents($file->getRealPath());
            $path = $file->store('attendance-photos', 'local');

            return ['path' => $path, 'hash' => hash('sha256', $binary)];
        }

        $base64 = $request->input($fieldName);

        if (! $base64) {
            return null;
        }

        if (str_contains($base64, ',')) {
            $base64 = explode(',', $base64, 2)[1];
        }

        $binary = base64_decode($base64);
        $filename = 'attendance-photos/'.Str::ulid().'.jpg';

        Storage::disk('local')->put($filename, $binary);

        return ['path' => $filename, 'hash' => hash('sha256', $binary)];
    }
}