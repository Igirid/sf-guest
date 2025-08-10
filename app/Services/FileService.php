<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
// use Symfony\Component\HttpFoundation\File\File;

class FileService
{

    private const DISK = 'do';

    private const MAX_IMAGE_SIZE = 1024 * 500;

    public function uploadBase64(string $base64, string $folder, string $fileName): string
    {
        $extension = explode('/', explode(':', substr($base64, 0, strpos($base64, ';')))[1])[1];   // .jpg .png .pdf

        $replace = substr($base64, 0, strpos($base64, ',') + 1);

        // find substring fro replace here eg: data:image/png;base64,
        $image = str_replace($replace, '', $base64);

        $image = str_replace(' ', '+', $image);

        $imageName = $fileName . '.' . $extension;

        Storage::disk(self::DISK)->put($folder . '/' . $imageName, base64_decode($image));

        return "$folder/$imageName";
    }

    public function upload(UploadedFile $file, string $fileId, string $folder)
    {        
        $extension = $file->getClientOriginalExtension();
        if (
            in_array($extension, ['jpg', 'jpeg', 'png']) && 
            $file->getSize() > self::MAX_IMAGE_SIZE
        ) {
            $file = $this->compressImage($file);
        }
        $filename = "{$fileId}.{$extension}";
        $file->storeAs($folder, $filename, ['disk' => self::DISK]);
        return "{$folder}/{$filename}";
    }

    private function compressImage(UploadedFile $file, int $quality = 75): File
    {
        $filePath = $file->getPathname();
        $image = imagecreatefromstring(Storage::disk(self::DISK)->get($filePath));
        ob_start();
        imagejpeg($image, null, $quality);
        $compressedImage = ob_get_clean();
        imagedestroy($image);

        Storage::disk(self::DISK)->put($filePath, $compressedImage);

        return new File($filePath);
    }

    /**
     * @param string $key
     * @param string $url
     * @param int $duration In minutes
     */
    public function getSignedUrl(string $key, string $filePath, int $duration): string
    {
        return Cache::remember($key, $duration * 60, function () use ($filePath, $duration) {
            $expiration = Carbon::now()->addMinutes($duration);
            $signedUrl = Storage::disk(self::DISK)->temporaryUrl($filePath, $expiration);
            return $signedUrl;
        });
    }

    public function delete(string $fileId, string $folder): bool
    {
        $filePath = "{$folder}/{$fileId}";
        return Storage::disk(self::DISK)->delete($filePath);
    }

}