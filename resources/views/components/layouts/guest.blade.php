<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sign in' }} — SalesPangea</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6">
        <div class="mb-8">
            <p class="text-sm font-semibold tracking-[0.2em] text-teal-300">SALESPANGEA</p>
            <h1 class="mt-2 text-3xl font-semibold text-white">Sales CRM</h1>
            <p class="mt-2 text-sm text-slate-400">PFL and Pangea, one system, separate books of business.</p>
        </div>
        <div class="rounded-2xl bg-white p-6 text-slate-900 shadow-2xl">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
