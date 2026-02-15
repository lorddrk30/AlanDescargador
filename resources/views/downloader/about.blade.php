<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acerca de - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 px-4 py-10 text-slate-900">
    <main class="mx-auto max-w-3xl space-y-6 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <header>
            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Acerca de</p>
            <h1 class="mt-2 text-3xl font-bold">{{ config('app.name') }}</h1>
            <p class="mt-2 text-slate-600">
                Aplicacion de escritorio para analizar, descargar y convertir videos con Laravel, NativePHP, yt-dlp y FFmpeg.
            </p>
        </header>

        <section class="space-y-2 rounded-xl border border-teal-200 bg-teal-50 p-5">
            <h2 class="text-lg font-semibold text-teal-900">Creador del proyecto</h2>
            <p class="text-teal-800">
                Este proyecto fue creado por <strong>{{ config('app.creator') }}</strong>.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-semibold">Open Source</h2>
            <p class="text-slate-700">
                Todo el proyecto esta orientado a codigo abierto y extensible para la comunidad.
            </p>
            <p class="text-slate-600">
                Puedes revisar y modificar la arquitectura por servicios en <code>app/Services</code> y los contratos en <code>app/Contracts</code>.
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-semibold">Stack tecnico</h2>
            <ul class="list-disc space-y-1 pl-5 text-slate-700">
                <li>Laravel + Blade</li>
                <li>NativePHP (Desktop)</li>
                <li>yt-dlp (extraccion y descarga)</li>
                <li>FFmpeg (procesamiento y conversion)</li>
            </ul>
        </section>

        <footer class="pt-4">
            <a
                href="{{ route('downloader.index') }}"
                class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-black"
            >
                Volver al descargador
            </a>
        </footer>
    </main>
</body>
</html>
