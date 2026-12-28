<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Portal memuat data pribadi; tidak pernah boleh terindeks (dokumen 12 §2). --}}
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') — UndanganKu</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh items-center justify-center bg-neutral-50 px-5 py-12 font-sans text-neutral-800">
    {{-- Bingkai yang sama dengan AuthLayout: logo, garis emas, lalu kartu. --}}
    <main class="w-full max-w-md text-center">
        <p class="font-display text-h2 text-brand-900">Undangan<span class="text-brass-700">Ku</span></p>
        <div class="rule-brass mx-auto mt-4 max-w-[5rem]" aria-hidden="true"></div>

        <div class="mt-7 rounded-lg bg-white p-6 ring-1 ring-neutral-200 md:p-8">
            <h1 class="text-h3">@yield('heading')</h1>
            <div class="mt-3 text-neutral-600">@yield('body')</div>

            @hasSection('action')
                <div class="mt-6">@yield('action')</div>
            @endif
        </div>
    </main>
</body>
</html>
