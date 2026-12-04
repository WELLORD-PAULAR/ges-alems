@extends('layouts.public')

@section('title', 'Enrollment Submitted - GEMS-AMES')

@section('content')
<section class="mx-auto flex min-h-[70vh] max-w-3xl items-center justify-center py-12">
    <div class="w-full rounded-xl border border-slate-200 bg-slate-100 p-8 text-center shadow-sm sm:p-12 dark:border-slate-700 dark:bg-slate-900">
        <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-950/60 dark:text-green-400" aria-hidden="true">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
            </svg>
        </div>

        <h1 class="mb-4 text-2xl font-bold text-red-700 sm:text-3xl dark:text-red-400">
            Enrollment Submitted Successfully!
        </h1>

        <p class="mb-4 text-slate-900 dark:text-slate-100">
            Thank you for submitting your enrollment application. Your information has been received and is now awaiting verification by the school.
        </p>

        @if ($submission)
            <dl class="mx-auto mb-6 max-w-md rounded-lg border border-slate-200 bg-white p-4 text-left text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" data-test="submission-summary">
                <div class="flex justify-between gap-4 py-1">
                    <dt class="font-semibold">Reference number</dt>
                    <dd>{{ $submission['reference'] }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-1">
                    <dt class="font-semibold">Learner</dt>
                    <dd class="text-right">{{ $submission['name'] }}</dd>
                </div>
                @if (! empty($submission['lrn']))
                    <div class="flex justify-between gap-4 py-1">
                        <dt class="font-semibold">LRN</dt>
                        <dd>{{ $submission['lrn'] }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4 py-1">
                    <dt class="font-semibold">School year</dt>
                    <dd>{{ $submission['school_year'] }}</dd>
                </div>
                @if (! empty($submission['submitted_on']))
                    <div class="flex justify-between gap-4 py-1">
                        <dt class="font-semibold">Submitted on</dt>
                        <dd>{{ $submission['submitted_on'] }}</dd>
                    </div>
                @endif
            </dl>
        @endif

        <p class="mb-8 text-sm text-slate-700 dark:text-slate-300">
            @if ($submission)
                Please write down or screenshot your reference number. This summary is shown only once.
            @else
                Please keep your enrollment information available in case the school needs to verify any details.
            @endif
        </p>

        <a href="/" class="inline-flex items-center justify-center rounded-md bg-red-700 px-6 py-3 font-semibold text-white transition hover:bg-red-800">
            Return to Home
        </a>
    </div>
</section>
@endsection
