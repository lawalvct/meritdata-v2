<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Resizes and stores uploaded images on the PRIVATE disk (storage/app/private), never under public/
 * (REBUILD_PLAN §8.5). Reports and pages embed them as base64 data URIs, so there is no public URL.
 */
class ImageStore
{
    private const DISK = 'local';

    /**
     * Store a signature or stamp as a PNG of at most 600 × 200 px; returns the stored path.
     */
    public function storeSignature(UploadedFile|string $source, string $directory = 'signatures', ?string $replace = null): string
    {
        return $this->store($source, $directory, 600, 200, $replace);
    }

    /**
     * Store a passport-style photo as a JPEG of at most 400 × 400 px.
     */
    public function storePhoto(UploadedFile|string $source, string $directory = 'photos', ?string $replace = null): string
    {
        return $this->store($source, $directory, 400, 400, $replace, Format::JPEG);
    }

    /**
     * Store the school logo as a PNG of at most 600 × 600 px under public/images/branding (the logo is
     * public branding, shown on the website and login page). Returns the path relative to public/.
     * The seeded logo (images/logo.png) is never deleted.
     */
    public function storeLogo(UploadedFile $file, ?string $replace = null): string
    {
        $image = ImageManager::usingDriver(Driver::class)->decodeBinary($file->getContent());
        $relative = 'images/branding/logo-'.Str::random(12).'.png';

        if (! is_dir(public_path('images/branding'))) {
            mkdir(public_path('images/branding'), 0755, true);
        }

        file_put_contents(public_path($relative), (string) $image->orient()->scaleDown(600, 600)->encodeUsingFormat(Format::PNG));

        if ($replace && str_starts_with($replace, 'images/branding/')) {
            @unlink(public_path($replace));
        }

        return $relative;
    }

    /**
     * Store a drawn signature sent as a "data:image/png;base64,…" string.
     */
    public function storeDataUri(string $dataUri, string $directory = 'signatures', ?string $replace = null): string
    {
        if (! preg_match('#^data:image/(png|jpeg);base64,([A-Za-z0-9+/=]+)$#', $dataUri, $match)) {
            throw new \InvalidArgumentException('Not a PNG or JPEG data URI.');
        }

        return $this->store(base64_decode($match[2], true) ?: '', $directory, 600, 200, $replace);
    }

    /**
     * Validate and store a signature sent either as an uploaded `signature` file or a drawn `signature_data` URI.
     *
     * @throws ValidationException
     */
    public function storeSignatureFromRequest(Request $request, ?string $replace = null): string
    {
        $request->validate([
            'signature' => ['nullable', 'required_without:signature_data', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'signature_data' => ['nullable', 'required_without:signature', 'string', 'max:500000'],
        ], [
            'signature.required_without' => 'Choose a signature image or draw one.',
            'signature.max' => 'The signature must be 1 MB or smaller.',
        ]);

        if ($request->hasFile('signature')) {
            return $this->storeSignature($request->file('signature'), 'signatures', $replace);
        }

        try {
            return $this->storeDataUri($request->string('signature_data')->toString(), 'signatures', $replace);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['signature_data' => 'That drawing could not be read. Please draw it again.']);
        }
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * A stored image as a data URI for embedding in HTML or PDF, or null when missing.
     */
    public function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }

        $mime = str_ends_with($path, '.jpg') ? 'image/jpeg' : 'image/png';

        return "data:{$mime};base64,".base64_encode(Storage::disk(self::DISK)->get($path));
    }

    private function store(UploadedFile|string $source, string $directory, int $width, int $height, ?string $replace, Format $format = Format::PNG): string
    {
        $manager = ImageManager::usingDriver(Driver::class);
        $image = $source instanceof UploadedFile
            ? $manager->decodeBinary($source->getContent())
            : $manager->decodeBinary($source);

        $encoded = $image->orient()->scaleDown($width, $height)->encodeUsingFormat($format);

        $path = $directory.'/'.Str::random(40).($format === Format::JPEG ? '.jpg' : '.png');
        Storage::disk(self::DISK)->put($path, (string) $encoded);

        $this->delete($replace);

        return $path;
    }
}
