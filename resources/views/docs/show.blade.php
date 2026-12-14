@php
    $github = 'https://github.com/adminphp-cms';
@endphp
<!DOCTYPE html>
<html lang="{{ $page['locale'] }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $page['title'] }} · AdminPHP {{ $interface['documentation'] }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white text-zinc-700 antialiased dark:bg-zinc-950 dark:text-zinc-300">
        <header class="sticky top-0 z-30 border-b border-zinc-200/70 bg-white/80 backdrop-blur dark:border-zinc-800/70 dark:bg-zinc-950/80">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">Admin<span class="text-brand">PHP</span></a>
                    <span class="text-zinc-300 dark:text-zinc-700" aria-hidden="true">/</span>
                    <a href="{{ route('docs.locale', $page['locale']) }}" class="text-sm font-medium text-zinc-950 dark:text-white">{{ $interface['documentation'] }}</a>
                </div>

                <div class="flex items-center gap-4">
                    @if (count($translations) > 1)
                        <nav aria-label="Language" class="flex items-center gap-1 text-sm">
                            @foreach ($translations as $code => $name)
                                <a
                                    href="{{ route('docs.show', [$code, $page['slug']]) }}"
                                    hreflang="{{ $code }}"
                                    lang="{{ $code }}"
                                    title="{{ $name }}"
                                    @if ($code === $page['locale']) aria-current="true" @endif
                                    @class([
                                        'rounded-md px-2 py-1 font-medium uppercase',
                                        'bg-zinc-100 text-zinc-950 dark:bg-zinc-800 dark:text-white' => $code === $page['locale'],
                                        'text-zinc-500 hover:text-zinc-950 dark:hover:text-white' => $code !== $page['locale'],
                                    ])
                                >{{ $code }}</a>
                            @endforeach
                        </nav>
                    @endif

                    <a href="{{ $github }}/core" class="inline-flex items-center gap-2 rounded-full border border-zinc-200 px-3.5 py-1.5 text-sm font-medium text-zinc-900 hover:border-zinc-400 dark:border-zinc-700 dark:text-white dark:hover:border-zinc-500">
                        <x-github-icon class="size-4" />
                        GitHub
                    </a>
                </div>
            </div>
        </header>

        <div class="mx-auto flex max-w-7xl gap-12 px-4 sm:px-6">
            {{-- Menu of the pages: beside the page on large screens, folded above it on small ones. --}}
            <aside class="sticky top-16 hidden h-[calc(100vh-4rem)] w-60 shrink-0 overflow-y-auto py-10 lg:block">
                <x-docs-menu :sections="$sections" :current="$page['slug']" :locale="$page['locale']" />
            </aside>


            <main class="min-w-0 flex-1 py-10 lg:py-12">
                <details class="group mb-8 rounded-xl border border-zinc-200 lg:hidden dark:border-zinc-800">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-sm font-semibold text-zinc-950 dark:text-white [&::-webkit-details-marker]:hidden">
                        {{ $interface['menu'] }}
                        <span class="text-zinc-400 transition group-open:rotate-180" aria-hidden="true">▾</span>
                    </summary>
                    <x-docs-menu :sections="$sections" :current="$page['slug']" :locale="$page['locale']" class="px-4 pb-4" />
                </details>

                <p class="text-sm font-semibold text-brand">{{ $page['section'] }}</p>

                <article class="docs-content mt-2">
                    {!! $page['html'] !!}
                </article>

                <nav aria-label="{{ $interface['neighbours'] }}" class="mt-16 grid gap-4 border-t border-zinc-200 pt-8 sm:grid-cols-2 dark:border-zinc-800">
                    @if ($page['previous'])
                        <a href="{{ route('docs.show', [$page['locale'], $page['previous']['slug']]) }}" class="rounded-xl border border-zinc-200 p-4 hover:border-zinc-400 dark:border-zinc-800 dark:hover:border-zinc-600">
                            <span class="text-xs text-zinc-500">← {{ $interface['previous'] }}</span>
                            <span class="mt-1 block font-semibold text-zinc-950 dark:text-white">{{ $page['previous']['title'] }}</span>
                        </a>
                    @endif
                    @if ($page['next'])
                        <a href="{{ route('docs.show', [$page['locale'], $page['next']['slug']]) }}" class="rounded-xl border border-zinc-200 p-4 text-right hover:border-zinc-400 sm:col-start-2 dark:border-zinc-800 dark:hover:border-zinc-600">
                            <span class="text-xs text-zinc-500">{{ $interface['next'] }} →</span>
                            <span class="mt-1 block font-semibold text-zinc-950 dark:text-white">{{ $page['next']['title'] }}</span>
                        </a>
                    @endif
                </nav>

                <p class="mt-8 text-sm">
                    <a href="{{ sprintf(config('docs.edit_url'), $page['locale'], $page['slug']) }}" class="text-zinc-500 hover:text-zinc-950 dark:hover:text-white">{{ $interface['edit'] }}</a>
                </p>
            </main>

        </div>
    </body>
</html>
