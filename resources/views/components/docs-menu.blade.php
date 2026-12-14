{{-- The pages of the documentation, by section, the current one marked. --}}
@props(['sections', 'current', 'locale'])

<nav aria-label="Documentation" {{ $attributes->class('flex flex-col gap-7') }}>
    @foreach ($sections as $section => $pages)
        <div>
            <p class="text-xs font-semibold tracking-wide text-zinc-950 uppercase dark:text-white">{{ $section }}</p>
            <ul class="mt-3 flex flex-col gap-0.5 border-l border-zinc-200 dark:border-zinc-800">
                @foreach ($pages as $link)
                    @php($isCurrent = $link['slug'] === $current)
                    <li>
                        <a
                            href="{{ route('docs.show', [$locale, $link['slug']]) }}"
                            @if ($isCurrent) aria-current="page" @endif
                            @class([
                                '-ml-px block border-l py-1 pl-4 text-sm',
                                'border-brand font-medium text-brand' => $isCurrent,
                                'border-transparent hover:border-zinc-400 hover:text-zinc-950 dark:hover:text-white' => ! $isCurrent,
                            ])
                        >{{ $link['title'] }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
