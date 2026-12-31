<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\SubscriptionReceipt;
use GdImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The pictures printed on a fitness center's receipts: the gym logo (every branch), a branch's own logo that
 * replaces it, and the fitness center photo shown under the header, plus whether receipts go out automatically.
 */
class ReceiptBrandingController extends Controller
{
    /** The widest a logo is kept, in pixels. */
    private const int LOGO_WIDTH = 600;

    /** The size the fitness center photo is cropped to: a wide banner. */
    private const int PHOTO_WIDTH = 1600;

    private const int PHOTO_HEIGHT = 400;

    public function update(Request $request, Branch $center, BranchContext $context): RedirectResponse
    {
        $this->authorizeCenter($center, $context);
        $isOwner = $request->user()->hasRole(UserRole::GymOwner);
        $data = $request->validate([
            'gym_logo' => [$isOwner ? 'nullable' : 'prohibited', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:8192'],
            'remove_gym_logo' => [$isOwner ? 'sometimes' : 'prohibited', 'boolean'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_photo' => ['sometimes', 'boolean'],
            'auto_send_receipt' => ['sometimes', 'boolean'],
        ], [
            '*.max' => 'The picture must not be larger than :max KB.',
            'gym_logo.prohibited' => 'Only the gym owner can change the gym logo.',
        ]);

        $gym = $center->gym;
        $gym->forceFill(['logo_path' => $this->replace($gym->logo_path, $data['gym_logo'] ?? null, (bool) ($data['remove_gym_logo'] ?? false), fn (UploadedFile $file): string => $this->storeLogo($file))])->save();
        $center->forceFill([
            'logo_path' => $this->replace($center->logo_path, $data['logo'] ?? null, (bool) ($data['remove_logo'] ?? false), fn (UploadedFile $file): string => $this->storeLogo($file)),
            'photo_path' => $this->replace($center->photo_path, $data['photo'] ?? null, (bool) ($data['remove_photo'] ?? false), fn (UploadedFile $file): string => $this->storePhoto($file)),
            'profile' => [...($center->profile ?? []), SubscriptionReceipt::AUTO_SEND => (bool) ($data['auto_send_receipt'] ?? false)],
        ])->save();

        return redirect()->to(route('gym.fitness-center.centers.show', $center).'#receipt')->with('status', 'Receipt logo, photo and sending saved.');
    }

    /**
     * Show one of the receipt pictures to the gym's own staff.
     */
    public function image(Branch $center, string $image, BranchContext $context): StreamedResponse
    {
        $this->authorizeCenter($center, $context);
        $path = match ($image) {
            'gym-logo' => $center->gym->logo_path,
            'logo' => $center->logo_path,
            default => $center->photo_path,
        };
        abort_unless($path && Storage::disk(SubscriptionReceipt::DISK)->exists($path), 404);

        return Storage::disk(SubscriptionReceipt::DISK)->response($path, headers: ['Cache-Control' => 'private, max-age=300']);
    }

    /**
     * The new path of a picture: the upload replaces it, the remove box clears it, otherwise it stays.
     *
     * @param  callable(UploadedFile): string  $store
     */
    private function replace(?string $current, ?UploadedFile $upload, bool $remove, callable $store): ?string
    {
        if ($upload === null && ! $remove) {
            return $current;
        }
        if ($current !== null) {
            Storage::disk(SubscriptionReceipt::DISK)->delete($current);
        }

        return $upload === null ? null : $store($upload);
    }

    /**
     * Keep a logo as a PNG no wider than needed, so the receipt PDF stays small.
     */
    private function storeLogo(UploadedFile $file): string
    {
        $image = $this->open($file);
        if ($image === null) {
            return $file->store('receipt-branding', SubscriptionReceipt::DISK);
        }
        if (imagesx($image) > self::LOGO_WIDTH) {
            $image = imagescale($image, self::LOGO_WIDTH) ?: $image;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        imagepng($image, null, 9);

        return $this->put((string) ob_get_clean(), 'png');
    }

    /**
     * Crop the fitness center photo to a wide banner from its middle and keep it as a JPEG.
     */
    private function storePhoto(UploadedFile $file): string
    {
        $image = $this->open($file);
        if ($image === null) {
            return $file->store('receipt-branding', SubscriptionReceipt::DISK);
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = self::PHOTO_WIDTH / self::PHOTO_HEIGHT;
        $cropWidth = min($width, (int) round($height * $ratio));
        $cropHeight = (int) round($cropWidth / $ratio);
        $banner = imagecreatetruecolor(self::PHOTO_WIDTH, self::PHOTO_HEIGHT);
        imagecopyresampled($banner, $image, 0, 0, intdiv($width - $cropWidth, 2), intdiv($height - $cropHeight, 2), self::PHOTO_WIDTH, self::PHOTO_HEIGHT, $cropWidth, $cropHeight);
        ob_start();
        imagejpeg($banner, null, 82);

        return $this->put((string) ob_get_clean(), 'jpg');
    }

    private function open(UploadedFile $file): ?GdImage
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        return $image instanceof GdImage ? $image : null;
    }

    private function put(string $contents, string $extension): string
    {
        $path = 'receipt-branding/'.Str::random(40).'.'.$extension;
        Storage::disk(SubscriptionReceipt::DISK)->put($path, $contents);

        return $path;
    }

    private function authorizeCenter(Branch $center, BranchContext $context): void
    {
        abort_unless($context->branches()->contains('id', $center->id), 404);
    }
}
