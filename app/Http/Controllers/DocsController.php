<?php

namespace App\Http\Controllers;

use App\Documentation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class DocsController extends Controller
{
    /**
     * Opens the documentation on its start page, in the given language or else the default one.
     */
    public function index(Documentation $documentation, ?string $locale = null): RedirectResponse
    {
        abort_if($locale !== null && ! $documentation->hasLocale($locale), 404);

        return to_route('docs.show', [$locale ?? $documentation->defaultLocale(), $documentation->startSlug()]);
    }

    public function show(Documentation $documentation, string $locale, string $page): View
    {
        $documentationPage = $documentation->page($locale, $page) ?? abort(404);

        return view('docs.show', [
            'page' => $documentationPage,
            'sections' => $documentation->pages($locale)->groupBy('section'),
            'interface' => $documentation->locales()[$locale],
            // The languages this page is written in, to switch between them.
            'translations' => collect($documentation->locales())
                ->filter(fn (array $words, string $code): bool => File::exists($documentation->path($code, $page)))
                ->map(fn (array $words): string => $words['name'])
                ->all(),
        ]);
    }
}
