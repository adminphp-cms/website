<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tempest\Highlight\CommonMark\HighlightExtension;

/**
 * The pages of the documentation: Markdown files of resources/docs/{locale}, listed in config/docs.php.
 */
class Documentation
{
    /**
     * @param  string|null  $directory  The folder of the Markdown files, one subfolder per language, resources/docs by default.
     */
    public function __construct(protected ?string $directory = null) {}

    /**
     * The languages of the documentation with the words of their interface, the default one first.
     *
     * @return array<string, array<string, string>>
     */
    public function locales(): array
    {
        return config('docs.locales');
    }

    public function defaultLocale(): string
    {
        return array_key_first($this->locales());
    }

    public function hasLocale(string $locale): bool
    {
        return array_key_exists($locale, $this->locales());
    }

    /**
     * Every page in the given language, in the order of the menu.
     *
     * @return Collection<int, array{slug: string, title: string, section: string}>
     */
    public function pages(string $locale): Collection
    {
        return collect(config('docs.sections'))
            ->flatMap(fn (array $section): array => collect($section['pages'])
                ->map(fn (array $titles, string $slug): array => [
                    'slug' => $slug,
                    'title' => $titles[$locale] ?? $titles[$this->defaultLocale()],
                    'section' => $section['title'][$locale] ?? $section['title'][$this->defaultLocale()],
                ])
                ->values()
                ->all())
            ->values();
    }

    /**
     * The page /docs opens: the configured start page, or else the first of the menu.
     */
    public function startSlug(): string
    {
        $slugs = $this->pages($this->defaultLocale())->pluck('slug');
        $startSlug = config('docs.start');

        return is_string($startSlug) && $slugs->contains($startSlug) ? $startSlug : $slugs->first();
    }

    /**
     * A page rendered as HTML, with its headings and its neighbours, null when it does not exist in that language.
     *
     * @return array{slug: string, title: string, section: string, locale: string, html: string, headings: array<int, array{id: string, text: string}>, previous: ?array{slug: string, title: string, section: string}, next: ?array{slug: string, title: string, section: string}}|null
     */
    public function page(string $locale, string $slug): ?array
    {
        if (! $this->hasLocale($locale)) {
            return null;
        }

        $pages = $this->pages($locale);
        $index = $pages->search(fn (array $page): bool => $page['slug'] === $slug);
        $path = $this->path($locale, $slug);

        if ($index === false || ! File::exists($path)) {
            return null;
        }

        $headings = [];
        $html = Str::markdown(File::get($path), extensions: [new HighlightExtension]);
        $html = $this->withCallouts($this->withTableOfContents($this->withHeadingIds($html, $headings)), $locale);

        return [
            ...$pages[$index],
            'locale' => $locale,
            'html' => $this->withLocalizedLinks($html, $locale),
            'headings' => $headings,
            'previous' => $index > 0 ? $pages[$index - 1] : null,
            'next' => $pages[$index + 1] ?? null,
        ];
    }

    /**
     * The Markdown file of a page.
     */
    public function path(string $locale, string $slug): string
    {
        return ($this->directory ?? resource_path('docs'))."/{$locale}/{$slug}.md";
    }

    /**
     * Points the links between pages, written /docs/{slug}, to the pages of the same language.
     */
    protected function withLocalizedLinks(string $html, string $locale): string
    {
        return preg_replace('#href="/docs/([a-z0-9-]+)#', 'href="/docs/'.$locale.'/$1', $html);
    }

    /**
     * Marks the list of links that follows the title of a page as its table of contents.
     */
    protected function withTableOfContents(string $html): string
    {
        return preg_replace('/(<\/h1>\s*)<ul>/', '$1<ul class="docs-toc">', $html, 1);
    }

    /**
     * Turns the quotes starting with [!NOTE] or [!WARNING] into callouts, as GitHub and Laravel show them.
     */
    protected function withCallouts(string $html, string $locale): string
    {
        $labels = ['NOTE' => $this->locales()[$locale]['note'], 'WARNING' => $this->locales()[$locale]['warning']];

        return preg_replace_callback('/<blockquote>\s*<p>\[!(NOTE|WARNING)\]\s*/', fn (array $match): string => sprintf(
            '<blockquote class="docs-callout docs-callout-%s"><p><strong class="docs-callout-label">%s</strong> ',
            strtolower($match[1]),
            $labels[$match[1]],
        ), $html);
    }

    /**
     * Gives the titles of level 2 and 3 an id, to link to them, and collects those of level 2.
     *
     * @param  array<int, array{id: string, text: string}>  $headings
     */
    protected function withHeadingIds(string $html, array &$headings): string
    {
        $usedIds = [];

        return preg_replace_callback('/<h([23])>(.*?)<\/h\1>/s', function (array $match) use (&$headings, &$usedIds): string {
            $text = html_entity_decode(strip_tags($match[2]), ENT_QUOTES);
            $baseId = Str::slug($text) ?: 'section';

            // A title used twice gets "-1", "-2"… as GitHub does, so every anchor leads somewhere.
            $id = isset($usedIds[$baseId]) ? $baseId.'-'.$usedIds[$baseId] : $baseId;
            $usedIds[$baseId] = ($usedIds[$baseId] ?? 0) + 1;

            if ($match[1] === '2') {
                $headings[] = ['id' => $id, 'text' => $text];
            }

            return sprintf('<h%1$s id="%2$s"><a href="#%2$s">%3$s</a></h%1$s>', $match[1], e($id), $match[2]);
        }, $html);
    }
}
