<?php

use App\Documentation;
use Illuminate\Support\Facades\File;

it('opens the documentation on its first page', function () {
    $this->get('/docs')->assertRedirect('/docs/installation');
});

it('shows every page of the menu, with the menu', function (string $slug, string $title) {
    $this->get("/docs/{$slug}")
        ->assertOk()
        ->assertSee("<title>{$title} · Documentation AdminPHP</title>", false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('Champs conditionnels')
        ->assertSee('Pages uniques');
})->with(function (): array {
    // Read before the application boots, as datasets are.
    $sections = (require __DIR__.'/../../config/docs.php')['sections'];

    return collect($sections)->flatMap(fn (array $pages): array => collect($pages)->map(fn (string $title, string $slug): array => [$slug, $title])->all())->all();
});

it('has a Markdown file for every page of the menu, and a page of the menu for every file', function () {
    $slugs = app(Documentation::class)->pages()->pluck('slug')->sort()->values()->all();
    $files = collect(File::files(resource_path('docs')))->map(fn (SplFileInfo $file): string => $file->getBasename('.md'))->sort()->values()->all();

    expect($files)->toBe($slugs);
});

it('links only to pages that exist', function () {
    $slugs = app(Documentation::class)->pages()->pluck('slug')->all();

    foreach (File::files(resource_path('docs')) as $file) {
        preg_match_all('#\]\(/docs/([a-z0-9-]+)#', File::get($file->getPathname()), $matches);

        expect(array_diff($matches[1], $slugs))->toBe([], "{$file->getFilename()} links to a missing page.");
    }
});

it('links to anchors that exist on the same page', function () {
    foreach (app(Documentation::class)->pages() as $page) {
        $html = app(Documentation::class)->page($page['slug'])['html'];

        preg_match_all('/ id="([^"]+)"/', $html, $ids);
        preg_match_all('/href="#([^"]+)"/', $html, $anchors);

        expect(array_values(array_diff($anchors[1], $ids[1])))->toBe([], "{$page['slug']}.md links to a missing anchor.");
    }
});

it('gives a title used twice on a page its own anchor', function () {
    $this->get('/docs/arborescences')
        ->assertSee('<h3 id="preparer-le-modele">', false)
        ->assertSee('<h3 id="preparer-le-modele-1">', false);
});

it('answers 404 for a page that is not in the menu', function () {
    $this->get('/docs/inconnue')->assertNotFound();
});

it('links to the titles of a page and to its neighbours', function () {
    $this->get('/docs/champs-conditionnels')
        ->assertOk()
        ->assertSee('<h2 id="introduction"><a href="#introduction">Introduction</a></h2>', false)
        ->assertSee('<ul class="docs-toc">', false)
        ->assertSeeInOrder(['Précédent', 'Validation', 'Suivant', 'Listes']);
});

it('shows notes and warnings as callouts', function () {
    $directory = storage_path('framework/testing/docs');
    File::ensureDirectoryExists($directory);
    File::put("{$directory}/essai.md", "# Essai\n\n> [!WARNING]\n> Attention aux migrations.\n\n> [!NOTE]\n> Bon à savoir.\n");
    config(['docs.sections' => ['Tests' => ['essai' => 'Essai']]]);
    $this->app->instance(Documentation::class, new Documentation($directory));

    $this->get('/docs/essai')
        ->assertOk()
        ->assertSee('<blockquote class="docs-callout docs-callout-warning"><p><strong class="docs-callout-label">Attention</strong> Attention aux migrations.', false)
        ->assertSee('<strong class="docs-callout-label">Note</strong> Bon à savoir.', false);

    File::deleteDirectory($directory);
});

it('links to the documentation from the homepage', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('docs.index'))
        ->assertSee('Point focal')
        ->assertSee('Pages uniques');
});
