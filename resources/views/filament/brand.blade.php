{{-- The mark of the app, and where you are. Styled here: the panel has no build of its own. --}}
<span style="display: inline-flex; align-items: center; gap: 0.625rem">
    <img src="{{ asset('apple-touch-icon.svg') }}" alt="" width="32" height="32" style="border-radius: 0.625rem" />
    <span style="display: grid; line-height: 1.2">
        <span style="font-size: 0.9375rem; font-weight: 600">{{ config('app.name') }}</span>
        <span style="font-size: 0.75rem; font-weight: 400; opacity: 0.65">Admin</span>
    </span>
</span>
