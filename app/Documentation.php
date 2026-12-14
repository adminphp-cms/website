<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The pages of the documentation: Markdown files of resources/docs, listed in config/docs.php.
 */
class Documentation
{
    /**
     * @param  string|null  $directory  The folder of the Markdown files, resources/docs by default.
     */
    public function __construct(protected ?string $directory = null) {}

    /**
     * Every page, in the order of the menu.
     *
     * @return Collection<int, array{slug: string, title: string, section: string}>
     */
    public function pages(): Collection
    {
        return collect(config('docs.sections'))
            ->flatMap(fn (array $pages, string $section): array => collect($pages)
                ->map(fn (string $title, string $slug): array => ['slug' => $slug, 'title' => $title, 'section' => $section])
                ->values()
                ->all())
            ->values();
    }

    /**
     * The page /docs opens: the configured start page, or else the first of the menu.
     */
    public function startSlug(): string
    {
        $startSlug = config('docs.start');

        if (is_string($startSlug) && $this->pages()->contains('slug', $startSlug)) {
            return $startSlug;
        }

        return $this->pages()->first()['slug'];
    }

    /**
     * A page rendered as HTML, with its headings and its neighbours, null when it does not exist.
     *
     * @return array{slug: string, title: string, section: string, html: string, headings: array<int, array{id: string, text: string}>, previous: ?array{slug: string, title: string}, next: ?array{slug: string, title: string}}|null
     */
    public function page(string $slug): ?array
    {
        $pages = $this->pages();
        $index = $pages->search(fn (array $page): bool => $page['slug'] === $slug);
        $path = ($this->directory ?? resource_path('docs'))."/{$slug}.md";

        if ($index === false || ! File::exists($path)) {
            return null;
        }

        $headings = [];
        $html = $this->withCallouts($this->withTableOfContents($this->withHeadingIds(Str::markdown(File::get($path)), $headings)));

        return [
            ...$pages[$index],
            'html' => $html,
            'headings' => $headings,
            'previous' => $index > 0 ? $pages[$index - 1] : null,
            'next' => $pages[$index + 1] ?? null,
        ];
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
    protected function withCallouts(string $html): string
    {
        $labels = ['NOTE' => 'Note', 'WARNING' => 'Attention'];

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
