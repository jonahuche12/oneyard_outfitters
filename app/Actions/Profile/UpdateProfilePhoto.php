<?php

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sets or removes the logged-in user's own picture. The image is re-encoded
 * (strips EXIF, proves it is an image) and capped at 512 px. The old file is
 * deleted after the new one is saved; a failed save leaves the old one intact.
 */
class UpdateProfilePhoto
{
    public const MAX_KB = 2048;
    public const MAX_SIDE = 512;

    public function set(User $user, UploadedFile $file): User
    {
        if (! $user->is_active) {
            throw ValidationException::withMessages(['photo' => 'Your account is not active.']);
        }
        if (! $file->isValid() || $file->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages(['photo' => 'The picture must be 2 MB or smaller.']);
        }

        $info = @getimagesize($file->getRealPath());
        $type = $info[2] ?? null;
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file->getRealPath()),
            default => false,
        };
        if (! $source) {
            throw ValidationException::withMessages(['photo' => 'Use a JPG, PNG or WebP picture.']);
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($canvas);

        $path = 'profile-photos/'.Str::uuid().'.png';
        $disk = Storage::disk('local');
        $disk->put($path, $png);

        $old = $user->profile_photo_path;
        try {
            $user->forceFill(['profile_photo_path' => $path])->save();
        } catch (\Throwable $e) {
            $disk->delete($path);
            throw $e;
        }
        if ($old && $old !== $path) {
            $disk->delete($old);
        }

        return $user;
    }

    public function remove(User $user): User
    {
        $old = $user->profile_photo_path;
        if ($old) {
            $user->forceFill(['profile_photo_path' => null])->save();
            Storage::disk('local')->delete($old);
        }

        return $user;
    }
}
