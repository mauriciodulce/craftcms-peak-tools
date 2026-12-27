{{--
    @name Picture
    @desc The picture component. A responsive imageset in a picture element (port of the statamic-peak-tools `picture` tag, with Craft image transforms). Use it as `<x-craftcms-peak-tools::picture :image="$image" sizes="100vw" />`.
    @param* image An image asset.
    @param* sizes The sizes attribute. Something like `(min-width: 768px) 55vw, 90vw` for example.
    @param aspectRatio Pass in an aspect ratio to crop the image. Example: `16/9`.
    @param sources Array of art direction sources with media queries. Each source should have `image`, `media`, and optionally `aspectRatio` and `sizes`.
    @param preload Boolean. Whether to push a preload link to the head for LCP optimization.
    @param class Add optional CSS classes.
    @param cover Boolean. Whether the image should cover the parent. Uses the focal point.
    @param contain Boolean. Whether the image should be contained in the parent. Uses the focal point.
    @param lazy Boolean. Whether the image should be natively lazy loaded. Defaults to true.
    @param fetchpriority The fetchpriority attribute.
    @param quality Set image quality. Defaults to 85.
    @param widths Array of widths. Defaults to `picture.default_widths` in `config/craftcms-peak-tools.php`.
    @param formats Array of formats and their MIME types, preferred first. Defaults to `picture.default_formats` in the same file.
    @param bg String. Sets a background color for transparent images. A hex color.
    @param blur Integer. Adds a blur effect to the image. Use values between 0 and 100.
    @param brightness Integer. Adjusts the image brightness. Use values between -100 and +100, where 0 represents no change.
    @param contrast Integer. Adjusts the image contrast. Use values between -100 and +100, where 0 represents no change.
    @param filter String. Applies a filter effect to the image. Accepts `greyscale` or `sepia`.
    @param flip String. Flips the image. Accepts `v`, `h` and `both`.
    @param gamma Float. Adjusts the image gamma. Use values between 0.1 and 9.99.
    @param orient String. Rotates the image. Accepts `auto`, `0`, `90`, `180` or `270`.
    @param pixelate Integer. Applies a pixelation effect to the image. Use values between 0 and 1000.
    @param sharpen Integer. Sharpen the image. Use values between 0 and 100.
--}}
@props([
    'image' => null,
    'sizes' => \MauricioDulce\PeakTools\Support\Picture::SIZES,
    'aspectRatio' => null,
    'sources' => [],
    'preload' => false,
    'class' => '',
    'cover' => false,
    'contain' => false,
    'lazy' => true,
    'fetchpriority' => null,
    'quality' => 85,
    'widths' => null,
    'formats' => null,
    'bg' => null,
    'blur' => null,
    'brightness' => null,
    'contrast' => null,
    'filter' => null,
    'flip' => null,
    'gamma' => null,
    'orient' => null,
    'pixelate' => null,
    'sharpen' => null,
])

@use('MauricioDulce\PeakTools\Support\Picture')
@use('MauricioDulce\PeakTools\Support\PictureEffects')

@php
    $ratio = Picture::ratio($aspectRatio);
    $formats = $formats ?: Picture::defaultFormats();
    $effects = PictureEffects::normalize(compact('bg', 'blur', 'brightness', 'contrast', 'filter', 'flip', 'gamma', 'orient', 'pixelate', 'sharpen'));
    $focus = $image?->getHasFocalPoint() ? $image->getFocalPoint(true) : null;
    $classes = match (true) {
        (bool) $cover => trim("object-cover w-full h-full object-(--focal-point) {$class}"),
        (bool) $contain => trim("object-contain w-full h-full object-(--focal-point) {$class}"),
        default => $class,
    };
    $style = ($cover || $contain) && $focus ? "--focal-point: {$focus}" : null;
    $alt = $image ? Picture::alt($image) : '';
@endphp

@if ($image)
    @if ($preload && ! Picture::isPassthrough($image))
        @push('head')
            <link rel="preload" as="image" imagesrcset="{{ Picture::srcset($image, array_key_first($formats), $ratio, $quality, $effects, $widths) }}" imagesizes="{{ $sizes }}" type="{{ reset($formats) }}" fetchpriority="high">
        @endpush
    @endif

    <!-- picture tag -->
    <picture>
        @unless (Picture::isPassthrough($image))
            @foreach ($sources as $source)
                @continue (empty($source['image']) || empty($source['media']))
                @foreach ($formats as $format => $mimeType)
                    <source
                        media="{{ $source['media'] }}"
                        srcset="{{ Picture::srcset($source['image'], $format, Picture::ratio($source['aspectRatio'] ?? $aspectRatio), $quality, $effects, $widths) }}"
                        sizes="{{ $source['sizes'] ?? $sizes }}"
                        type="{{ $mimeType }}"
                    >
                @endforeach
            @endforeach

            @foreach ($formats as $format => $mimeType)
                <source
                    srcset="{{ Picture::srcset($image, $format, $ratio, $quality, $effects, $widths) }}"
                    sizes="{{ $sizes }}"
                    type="{{ $mimeType }}"
                >
            @endforeach
        @endunless

        <img
            width="{{ $image->getWidth() }}"
            height="{{ $image->getHeight() }}"
            src="{{ Picture::isPassthrough($image) ? $image->getUrl() : Picture::fallbackUrl($image, $quality, $effects) }}"
            alt="{{ $alt }}"
            class="{{ $classes }}"
            @if ($style) style="{{ $style }}" @endif
            @if ($alt === '') aria-hidden="true" @endif
            @if ($lazy) loading="lazy" @endif
            @if ($fetchpriority) fetchpriority="{{ $fetchpriority }}" @endif
        >
    </picture>
    <!-- End: picture tag -->
@endif
