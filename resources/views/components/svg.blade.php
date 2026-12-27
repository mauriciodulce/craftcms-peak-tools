{{--
    @name SVG
    @desc Inlines one of the plugin's own icons from `resources/svg/{name}.svg` (used by the toolbar). Extra attributes go on the <svg> element.
    @param name The file name without extension.
--}}
@props(['name'])

@php
    $path = \MauricioDulce\PeakTools\Plugin::svgPath($name);
    $svg = is_file($path) ? file_get_contents($path) : '';
@endphp

@if ($svg)
    {!! preg_replace('/<svg\b/', '<svg ' . $attributes->merge(['aria-hidden' => 'true', 'focusable' => 'false'])->toHtml(), $svg, 1) !!}
@endif
