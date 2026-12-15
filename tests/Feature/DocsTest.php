<?php

use App\Documentation;
use Illuminate\Support\Facades\File;

/**
 * Every page in every language of the documentation: [locale, slug, title].
 * Read before the application boots, as datasets are.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function documentationPages(): array
{
    $config = require __DIR__.'/../../config/docs.php';
    $pages = [];

    foreach (array_keys($config['locales']) as $locale) {
        foreach ($config['sections'] as $section) {
            foreach ($section['pages'] as $slug => $titles) {
                $pages["{$locale}/{$slug}"] = [$locale, $slug, $titles[$locale]];
            }
        }
    }

    return $pages;
}

it('opens the documentation on its start page, in English by default', function () {
    $this->get('/docs')->assertRedirect('/docs/en/installation');
    $this->get('/docs/fr')->assertRedirect('/docs/fr/installation');
});

it('shows every page of the menu in every language, with the menu', function (string $locale, string $slug, string $title) {
    $this->get("/docs/{$locale}/{$slug}")
        ->assertOk()
        ->assertSee("<html lang=\"{$locale}\"", false)
        ->assertSee("<title>{$title} · AdminPHP Documentation</title>", false)
        ->assertSee('aria-current="page"', false);
})->with(documentationPages());

it('has a Markdown file for every page in every language, and a page of the menu for every file', function () {
    $documentation = app(Documentation::class);

    foreach (array_keys($documentation->locales()) as $locale) {
        $slugs = $documentation->pages($locale)->pluck('slug')->sort()->values()->all();
        $files = collect(File::files(resource_path("docs/{$locale}")))->map(fn (SplFileInfo $file): string => $file->getBasename('.md'))->sort()->values()->all();

        expect($files)->toBe($slugs, "resources/docs/{$locale} does not match the menu.");
    }
});

it('links only to pages and anchors that exist, in the same language', function () {
    $documentation = app(Documentation::class);

    foreach (array_keys($documentation->locales()) as $locale) {
        $ids = $documentation->pages($locale)->mapWithKeys(function (array $page) use ($documentation, $locale): array {
            preg_match_all('/ id="([^"]+)"/', $documentation->page($locale, $page['slug'])['html'], $matches);

            return [$page['slug'] => $matches[1]];
        });

        foreach ($ids->keys() as $slug) {
            preg_match_all('/href="(?:\/docs\/([a-z]{2})\/([a-z0-9-]+))?(?:#([^"]+))?"/', $documentation->page($locale, $slug)['html'], $links, PREG_SET_ORDER);

            foreach ($links as $link) {
                [$linkLocale, $linkSlug, $anchor] = [$link[1] ?? '', $link[2] ?? '', $link[3] ?? ''];
                $target = $linkSlug === '' ? $slug : $linkSlug;

                if ($linkSlug !== '') {
                    expect($linkLocale)->toBe($locale, "{$locale}/{$slug} links to another language.");
                }

                expect($ids->has($target))->toBeTrue("{$locale}/{$slug} links to the missing page {$target}.");

                if ($anchor !== '') {
                    expect(in_array($anchor, $ids[$target], true))->toBeTrue("{$locale}/{$slug} links to the missing anchor {$target}#{$anchor}.");
                }
            }
        }
    }
});

it('answers 404 for a page or a language that does not exist', function () {
    $this->get('/docs/en/unknown')->assertNotFound();
    $this->get('/docs/de/installation')->assertNotFound();
    $this->get('/docs/de')->assertNotFound();
});

it('links to the titles of a page, to its neighbours and to its translation', function () {
    $this->get('/docs/fr/conditional-fields')
        ->assertOk()
        ->assertSee('<h2 id="introduction"><a href="#introduction">Introduction</a></h2>', false)
        ->assertSee('<ul class="docs-toc">', false)
        ->assertSee('href="'.route('docs.show', ['en', 'conditional-fields']).'"', false)
        ->assertSee('hreflang="en"', false)
        ->assertSeeInOrder(['Précédent', 'Validation', 'Suivant', 'Listes', 'Proposer une correction']);

    $this->get('/docs/en/conditional-fields')
        ->assertOk()
        ->assertSee('href="'.route('docs.show', ['fr', 'conditional-fields']).'"', false)
        ->assertSee('hreflang="fr"', false)
        ->assertSeeInOrder(['Previous', 'Validation', 'Next', 'Listings', 'Suggest a fix']);
});

it('points the links between pages to the same language', function () {
    $this->get('/docs/fr/fields')->assertSee('href="/docs/fr/modules"', false);
    $this->get('/docs/en/fields')->assertSee('href="/docs/en/modules"', false);
});

it('gives a title used twice on a page its own anchor', function () {
    $this->get('/docs/fr/trees')
        ->assertSee('<h3 id="preparer-le-modele">', false)
        ->assertSee('<h3 id="preparer-le-modele-1">', false);
});

it('shows notes and warnings as callouts, in the language of the page', function () {
    $directory = storage_path('framework/testing/docs');
    File::ensureDirectoryExists("{$directory}/en");
    File::ensureDirectoryExists("{$directory}/fr");
    File::put("{$directory}/en/sample.md", "# Sample\n\n> [!WARNING]\n> Mind the migrations.\n\n> [!NOTE]\n> Good to know.\n");
    File::put("{$directory}/fr/sample.md", "# Essai\n\n> [!WARNING]\n> Attention aux migrations.\n");
    config(['docs.sections' => [['title' => ['en' => 'Tests', 'fr' => 'Tests'], 'pages' => ['sample' => ['en' => 'Sample', 'fr' => 'Essai']]]]]);
    $this->app->instance(Documentation::class, new Documentation($directory));

    $this->get('/docs/en/sample')
        ->assertOk()
        ->assertSee('<blockquote class="docs-callout docs-callout-warning"><p><strong class="docs-callout-label">Warning</strong> Mind the migrations.', false)
        ->assertSee('<strong class="docs-callout-label">Note</strong> Good to know.', false);

    $this->get('/docs/fr/sample')
        ->assertOk()
        ->assertSee('<strong class="docs-callout-label">Attention</strong> Attention aux migrations.', false);

    File::deleteDirectory($directory);
});

it('colours the code blocks by language', function () {
    $this->get('/docs/en/fields')
        ->assertOk()
        ->assertSee('<pre data-lang="php" class="notranslate"><span class="hl-keyword">use</span> <span class="hl-type">AdminPhp\Fields\Text</span>;', escape: false);
});

it('links to the documentation from the homepage', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('docs.index'))
        ->assertSee(route('docs.show', ['en', 'installation']))
        ->assertSee('Point focal')
        ->assertSee('Pages uniques');
});
