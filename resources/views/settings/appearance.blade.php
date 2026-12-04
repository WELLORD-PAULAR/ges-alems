@extends('layouts.verification')

@section('title', 'Appearance settings - GEMS-AMES')

@section('content')
<h1 class="sr-only">Appearance settings</h1>

<div class="space-y-6">
    <div>
        <h2 class="text-lg font-semibold">Appearance settings</h2>
        <p class="text-sm text-slate-500 dark:text-slate-400">Update the appearance settings for your account.</p>
    </div>

    <div class="inline-flex flex-wrap gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 p-1" role="group" aria-label="Theme">
        <button type="button" data-appearance="light" class="appearance-option rounded-md px-3.5 py-1.5 text-sm" aria-pressed="{{ ($appearance ?? 'system') == 'light' ? 'true' : 'false' }}">Light</button>
        <button type="button" data-appearance="dark" class="appearance-option rounded-md px-3.5 py-1.5 text-sm" aria-pressed="{{ ($appearance ?? 'system') == 'dark' ? 'true' : 'false' }}">Dark</button>
        <button type="button" data-appearance="system" class="appearance-option rounded-md px-3.5 py-1.5 text-sm" aria-pressed="{{ ($appearance ?? 'system') == 'system' ? 'true' : 'false' }}">System</button>
    </div>

    <p class="text-sm text-slate-500 dark:text-slate-400">Preference is saved in a cookie and applied without Inertia.</p>
</div>
@endsection

@push('scripts')
<script>
    (function() {
        function resolved(value) {
            if (value === 'system') {
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            return value;
        }

        function apply(value) {
            document.documentElement.classList.toggle('dark', resolved(value) === 'dark');
        }

        document.querySelectorAll('.appearance-option').forEach(function(button) {
            button.addEventListener('click', function() {
                var value = button.getAttribute('data-appearance') || 'system';

                document.cookie = 'appearance=' + value + '; path=/; max-age=' + (60 * 60 * 24 * 365) + '; samesite=lax';
                try { localStorage.setItem('appearance', value); } catch (e) {}

                document.querySelectorAll('.appearance-option').forEach(function(other) {
                    other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
                });

                apply(value);
            });
        });
    })();
</script>
@endpush
