<?php

namespace App\Services;

use App\Models\User;

use App\Models\Media;
use App\Enums\Folders;
use App\Models\Listing;
use App\Models\Verifiable;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Model;
use App\Http\Requests\MediaUploadRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Auth\AuthenticationException;
use App\Notifications\IdentityVerificationOTP;


class IdentityVerificationService
{
    public function __construct(private readonly FileService $fileService){}
    

    public function sendOtp(Verifiable $verifiable)
    {
        $otp = rand(100000, 999999);

        // $checkIn = CheckIn::updateOrCreate(
        //     ['booking_id' => $request->booking_id],
        //     ['guest_id' => $request->guest_id, 'verification_code' => $otp]
        // );

        $verifiable->update(['verification_code' => $otp, 'verified' => false]);
        return $otp;
    }

    public function verifyOtp(Verifiable $verifiable, $otp)
    {
        // $checkIn = CheckIn::where('booking_id', $request->booking_id)
        //     ->where('guest_id', $request->guest_id)
        //     ->first();

        if ($verifiable->isVerified()) {
            return ['data' => $verifiable, 'message' => 'Already Verified.'];

        }

        if ($verifiable->verificationCode() !== $otp) {
            return ['data' => $verifiable, 'message' => 'Invalid OTP.'];
        }

        $verifiable->update([
            'verified' => true,
            'verification_code' => null,
        ]);
    }

    public function uploadPhotoId(Verifiable $verifiable, MediaUploadRequest $request)
    {
        // @todo: Consider using transaction here
        // but first catch upload exceptions so we can rollback
        $file = $request->file('file');
        $fileId = (string) Str::ulid();
        $filePath = $this->fileService->upload($file, $fileId, Folders::IDENTITIES->value);
        $photoId = $verifiable->photoId()->create([
            'id' => $fileId,
            'name' => $file->getClientOriginalName(),
            'filepath' => $filePath,
            'mimetype' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);
        // $verifiable->update([
        //     'verified' => true,
        // ]);
        return $photoId;
    }

    public function deletePhotoId(Verifiable $verifiable, string $photoId)
    {
        // @todo: Consider using transaction here
        // but first catch upload exceptions so we can rollback
        $deleted = $this->fileService->delete($photoId, Folders::IDENTITIES->value);
        if (!$deleted) {
            return;
        }
        Media::destroy($photoId);
        $verifiable->photoId()->detach($photoId);
    }
    public function verifyWithPhotoId(Verifiable $verifiable)
    {
        $verifiable->update(['verified' => true]);
    }
}
