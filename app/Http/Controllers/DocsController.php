<?php

namespace App\Http\Controllers;

use App\Documentation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(Documentation $documentation): RedirectResponse
    {
        return to_route('docs.show', $documentation->startSlug());
    }

    public function show(Documentation $documentation, string $page): View
    {
        return view('docs.show', [
            'page' => $documentation->page($page) ?? abort(404),
            'sections' => $documentation->pages()->groupBy('section'),
        ]);
    }
}
