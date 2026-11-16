<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * Static marketing pages (REBUILD_PLAN §10). Content lives in the views; school details come from settings.
 */
class PageController extends Controller
{
    public function admissions(): View
    {
        return view('site.admissions', ['classes' => SchoolClass::query()->active()->ordered()->pluck('name')]);
    }

    public function gallery(): View
    {
        $images = collect(File::exists(public_path('images/gallery')) ? File::files(public_path('images/gallery')) : [])
            ->filter(fn ($file): bool => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
            ->map(fn ($file): string => 'images/gallery/'.$file->getFilename())
            ->sort()->values();

        return view('site.gallery', ['images' => $images]);
    }

    public function contact(): View
    {
        return view('site.contact');
    }

    public function sitemap(): Response
    {
        $urls = collect(['site.home', 'site.about', 'site.admissions', 'site.gallery', 'site.contact'])->map(fn (string $name): string => route($name));

        return response(view('site.sitemap', ['urls' => $urls]), 200, ['Content-Type' => 'application/xml']);
    }
}
