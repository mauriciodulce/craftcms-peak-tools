@php
    $t = fn (string $message, array $params = []) => \CraftCms\Cms\t($message, $params, 'craftcms-peak-tools');
    $count = $t('{amount, plural, one{You have # image that needs attention.} other{You have at least # images that need attention.}}', ['amount' => $amount]);
@endphp

<p>
    {{ $t("It's important to add alt text describing your images. This helps users who depend on assistive technology.") }}
    @if ($amount)
        {{ $count }}
    @endif
</p>

@if ($amount)
    <ul>
        @foreach ($images as $image)
            <li><a href="{{ $image['url'] }}" aria-label="{{ $t('Edit this Asset') }}: {{ $image['filename'] }}">{{ $image['filename'] }}</a></li>
        @endforeach
    </ul>
@else
    <p>{{ $t('All assets have an alt text.') }}</p>
@endif
