{{--
    @name Skip to links
    @desc The first buttons that pop up when a user tabs. This enables them to skip directly to specified areas.
    @param defaults Boolean. Whether to add the default link to the content. Defaults to true.
--}}
@props(['defaults' => true])

<!-- craftcms-peak-tools::components/skip-links.blade.php -->
<div {{ $attributes->class('z-50 text-sm font-bold text-white [&_a]:fixed [&_a]:px-4 [&_a]:py-2 [&_a]:-translate-y-24 [&_a]:opacity-0 [&_a]:top-4 [&_a]:left-8 [&_a]:bg-primary [&_a:focus]:translate-y-0 [&_a:focus]:opacity-100 [&_a]:outline-primary motion-safe:[&_a]:transition-transform') }}>
    @if ($defaults)
        <a href="#content">{{ \CraftCms\Cms\t('Skip to content', category: 'craftcms-peak-tools') }}</a>
    @endif
    {{ $slot }}
</div>
<!-- End: craftcms-peak-tools::components/skip-links.blade.php -->
