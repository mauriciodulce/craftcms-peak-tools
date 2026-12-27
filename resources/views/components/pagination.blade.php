{{--
    @name Pagination
    @desc The pagination component. Use it with the `$paginate` of `@craftPaginate($query)`. Pushes the `rel` prev and next links to the `pagination` stack, which Peak SEO outputs in the `<head>`.
    @param* paginate The `$paginate` variable of `@craftPaginate`.
    @param class Add optional CSS classes.
    @param activeClasses CSS classes of the links.
    @param inactiveClasses CSS classes of the previous and next labels when there's no such page.
    @param locationClasses CSS classes of the current location ("1 of 3").
--}}
@props(['paginate', 'class' => '', 'activeClasses' => 'text-primary', 'inactiveClasses' => '', 'locationClasses' => ''])

@php
    $t = fn (string $message) => \CraftCms\Cms\t($message, category: 'craftcms-peak-tools');
    $prevUrl = $paginate->getPrevUrl();
    $nextUrl = $paginate->getNextUrl();
@endphp

<!-- craftcms-peak-tools::components/pagination.blade.php -->
@if ($paginate->totalPages > 1)
    {{-- Links for search engines, output in the <head>. --}}
    @push('pagination')
        @if ($prevUrl)
            <link rel="prev" href="{{ $prevUrl }}">
        @endif
        @if ($nextUrl)
            <link rel="next" href="{{ $nextUrl }}">
        @endif
    @endpush

    <div class="{{ $class }}">
        {{-- The actual pagination buttons. --}}
        <nav class="md:px-8 flex justify-center space-x-4">
            @if ($prevUrl)
                <a class="{{ $activeClasses }}" href="{{ $prevUrl }}">&laquo; {{ $t('previous') }}</a>
            @else
                <span class="{{ $inactiveClasses }}">&laquo; {{ $t('previous') }}</span>
            @endif
            <span class="{{ $locationClasses }}">{{ $paginate->currentPage }} {{ $t('of') }} {{ $paginate->totalPages }}</span>
            @if ($nextUrl)
                <a class="{{ $activeClasses }}" href="{{ $nextUrl }}">{{ $t('next') }} &raquo;</a>
            @else
                <span class="{{ $inactiveClasses }}">{{ $t('next') }} &raquo;</span>
            @endif
        </nav>
    </div>
@endif
<!-- End: craftcms-peak-tools::components/pagination.blade.php -->
