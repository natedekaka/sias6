<a class="brand" href="{{ route('home') }}">
    @if (! empty($schoolProfile?->logo_path))
        <span class="brand-mark brand-mark-logo"><img src="{{ $schoolProfile->logoUrl() }}" alt=""></span>
    @else
        <span class="brand-mark" aria-hidden="true">@include('partials.icon', ['name' => 'check'])</span>
    @endif
    SIAS6
</a>
