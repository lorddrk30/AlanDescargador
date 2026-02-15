<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --surface: #fefdf7;
            --ink: #1f2937;
            --ink-soft: #4b5563;
            --brand: #0d9488;
            --brand-soft: #99f6e4;
            --warning: #dc2626;
            --panel: rgba(255, 255, 255, 0.82);
        }

        body {
            font-family: 'Space Grotesk', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(circle at 10% 20%, #fef3c7 0%, transparent 40%),
                radial-gradient(circle at 85% 15%, #bae6fd 0%, transparent 42%),
                linear-gradient(160deg, #f8fafc 0%, #fefce8 100%);
        }

        .glass-panel {
            background: var(--panel);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 18px 48px -28px rgba(15, 23, 42, 0.45);
        }

        .status-info {
            background-color: #e0f2fe;
            color: #0369a1;
            border-color: #7dd3fc;
        }

        .status-success {
            background-color: #ccfbf1;
            color: #0f766e;
            border-color: #5eead4;
        }

        .status-error {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }
    </style>
</head>
<body class="min-h-screen py-8 px-4 sm:px-6 lg:px-8">
    <main class="mx-auto max-w-5xl space-y-6">
        <section class="glass-panel rounded-3xl p-6 sm:p-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs tracking-[0.25em] uppercase text-gray-500">NativePHP + Laravel</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900">Alan Descargador</h1>
                    <p class="mt-2 text-sm text-gray-600">Analiza y descarga videos para convertirlos con FFmpeg.</p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-teal-100 px-3 py-1 text-xs font-medium text-teal-800">
                        Multi plataforma
                    </span>
                    <a
                        href="{{ route('downloader.about') }}"
                        class="inline-flex items-center rounded-full border border-gray-300 bg-white px-3 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-50"
                    >
                        Acerca de
                    </a>
                </div>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-[1fr_auto]">
                <div>
                    <label for="video-url" class="mb-2 block text-sm font-medium text-gray-700">URL del video</label>
                    <input
                        id="video-url"
                        type="url"
                        placeholder="https://www.youtube.com/watch?v=..."
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 shadow-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100"
                    >
                </div>
                <div class="self-end flex items-center gap-2">
                    <button
                        id="doctor-button"
                        type="button"
                        class="rounded-xl border border-teal-300 bg-white px-4 py-3 text-sm font-semibold text-teal-700 transition hover:bg-teal-50 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Revisar sistema
                    </button>
                    <button
                        id="analyze-button"
                        type="button"
                        class="rounded-xl bg-teal-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Analizar
                    </button>
                </div>
            </div>

            <div id="status-box" class="mt-4 hidden rounded-xl border px-4 py-3 text-sm"></div>
            <div id="progress-wrapper" class="mt-4 hidden">
                <div class="flex items-center justify-between text-xs text-gray-600">
                    <span id="progress-label">Preparando descarga...</span>
                    <span id="progress-percent">0%</span>
                </div>
                <div class="mt-2 h-2 w-full rounded-full bg-gray-200">
                    <div id="progress-bar" class="h-2 rounded-full bg-teal-600 transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>
        </section>

        <section id="analysis-panel" class="glass-panel hidden rounded-3xl p-6 sm:p-8">
            <div class="grid gap-6 lg:grid-cols-[240px_1fr]">
                <div>
                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                        <img id="video-thumbnail" src="" alt="Miniatura" class="h-44 w-full object-cover hidden">
                        <div id="thumbnail-placeholder" class="flex h-44 w-full items-center justify-center text-sm text-gray-500">
                            Sin miniatura
                        </div>
                    </div>
                    <p id="video-platform" class="mt-3 text-xs uppercase tracking-[0.2em] text-gray-500"></p>
                </div>

                <div class="space-y-5">
                    <div>
                        <h2 id="video-title" class="text-xl font-semibold text-gray-900">Video detectado</h2>
                        <p id="video-duration" class="mt-1 text-sm text-gray-600"></p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <fieldset class="rounded-2xl border border-gray-200 bg-white p-4">
                            <legend class="px-1 text-sm font-semibold text-gray-800">Tipo de descarga</legend>
                            <label class="mt-3 flex items-center gap-2 text-sm text-gray-700">
                                <input type="radio" name="download_type" value="video_audio" checked class="text-teal-600 focus:ring-teal-500">
                                Video y audio
                            </label>
                            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                                <input type="radio" name="download_type" value="audio_only" class="text-teal-600 focus:ring-teal-500">
                                Solo audio
                            </label>
                        </fieldset>

                        <div class="rounded-2xl border border-gray-200 bg-white p-4">
                            <label for="output-format" class="mb-2 block text-sm font-semibold text-gray-800">Formato de salida</label>
                            <select id="output-format" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"></select>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-4">
                        <label for="quality" class="mb-2 block text-sm font-semibold text-gray-800">Calidad / Resolucion</label>
                        <select id="quality" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100"></select>
                        <p class="mt-2 text-xs text-gray-500">Las opciones dependen de la plataforma y la URL analizada.</p>
                    </div>

                    <button
                        id="download-button"
                        type="button"
                        class="w-full rounded-xl bg-gray-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-black disabled:cursor-not-allowed disabled:opacity-60"
                        disabled
                    >
                        Descargar
                    </button>
                </div>
            </div>
        </section>
    </main>

    <script>
        (() => {
            const analyzeEndpoint = @json(route('api.videos.analyze'));
            const downloadEndpoint = @json(route('api.videos.download'));
            const doctorEndpoint = @json(route('api.system.doctor'));

            const outputFormats = {
                video_audio: ['mp4', 'webm', 'avi'],
                audio_only: ['mp3', 'aac', 'ogg', 'wav'],
            };

            const state = {
                analysis: null,
                doctor: null,
                progressValue: 0,
                progressTimer: null,
            };

            const urlInput = document.getElementById('video-url');
            const doctorButton = document.getElementById('doctor-button');
            const analyzeButton = document.getElementById('analyze-button');
            const downloadButton = document.getElementById('download-button');
            const analysisPanel = document.getElementById('analysis-panel');
            const statusBox = document.getElementById('status-box');
            const progressWrapper = document.getElementById('progress-wrapper');
            const progressBar = document.getElementById('progress-bar');
            const progressLabel = document.getElementById('progress-label');
            const progressPercent = document.getElementById('progress-percent');
            const qualitySelect = document.getElementById('quality');
            const outputFormatSelect = document.getElementById('output-format');
            const videoTitle = document.getElementById('video-title');
            const videoDuration = document.getElementById('video-duration');
            const videoPlatform = document.getElementById('video-platform');
            const thumbnail = document.getElementById('video-thumbnail');
            const thumbnailPlaceholder = document.getElementById('thumbnail-placeholder');

            const downloadTypeInputs = Array.from(document.querySelectorAll('input[name="download_type"]'));

            const humanDuration = (seconds) => {
                if (!seconds || Number.isNaN(Number(seconds))) {
                    return 'Duracion no disponible';
                }

                const total = Math.floor(Number(seconds));
                const hrs = Math.floor(total / 3600);
                const min = Math.floor((total % 3600) / 60);
                const sec = total % 60;

                const parts = [];
                if (hrs > 0) parts.push(String(hrs));
                parts.push(String(min).padStart(2, '0'));
                parts.push(String(sec).padStart(2, '0'));

                return `Duracion: ${parts.join(':')}`;
            };

            const slug = (value) => value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)+/g, '') || 'video';

            const activeDownloadType = () => {
                const current = downloadTypeInputs.find((input) => input.checked);
                return current ? current.value : 'video_audio';
            };

            const setStatus = (message, type = 'info') => {
                statusBox.textContent = message;
                statusBox.classList.remove('hidden', 'status-info', 'status-success', 'status-error');
                statusBox.classList.add(type === 'error' ? 'status-error' : (type === 'success' ? 'status-success' : 'status-info'));
            };

            const clearStatus = () => {
                statusBox.classList.add('hidden');
                statusBox.textContent = '';
            };

            const setButtonLoading = (button, loading, loadingText, defaultText) => {
                button.disabled = loading;
                button.textContent = loading ? loadingText : defaultText;
            };

            const setProgress = (value, label = null) => {
                const clamped = Math.max(0, Math.min(100, Math.floor(value)));
                state.progressValue = clamped;

                if (label !== null) {
                    progressLabel.textContent = label;
                }

                progressBar.style.width = `${clamped}%`;
                progressPercent.textContent = `${clamped}%`;
                progressWrapper.classList.remove('hidden');
            };

            const resetProgress = () => {
                if (state.progressTimer) {
                    clearInterval(state.progressTimer);
                    state.progressTimer = null;
                }

                state.progressValue = 0;
                progressBar.style.width = '0%';
                progressPercent.textContent = '0%';
                progressLabel.textContent = 'Preparando descarga...';
                progressWrapper.classList.add('hidden');
            };

            const startDownloadProgress = () => {
                resetProgress();
                setProgress(6, 'Iniciando descarga...');

                state.progressTimer = setInterval(() => {
                    const next = state.progressValue + Math.floor(Math.random() * 6) + 2;
                    setProgress(Math.min(next, 90), 'Descargando y procesando...');

                    if (state.progressValue >= 90) {
                        clearInterval(state.progressTimer);
                        state.progressTimer = null;
                    }
                }, 700);
            };

            const finishDownloadProgress = (label) => {
                if (state.progressTimer) {
                    clearInterval(state.progressTimer);
                    state.progressTimer = null;
                }

                setProgress(100, label);

                setTimeout(() => {
                    resetProgress();
                }, 1400);
            };

            const populateOutputFormats = () => {
                const type = activeDownloadType();
                const formats = outputFormats[type] || outputFormats.video_audio;

                outputFormatSelect.innerHTML = '';
                formats.forEach((format) => {
                    const option = document.createElement('option');
                    option.value = format;
                    option.textContent = format.toUpperCase();
                    outputFormatSelect.appendChild(option);
                });
            };

            const populateQualityOptions = () => {
                qualitySelect.innerHTML = '';

                if (!state.analysis || !Array.isArray(state.analysis.quality_options) || state.analysis.quality_options.length === 0) {
                    const fallback = document.createElement('option');
                    fallback.value = 'bestvideo+bestaudio/best';
                    fallback.textContent = 'Mejor calidad disponible';
                    qualitySelect.appendChild(fallback);
                    return;
                }

                state.analysis.quality_options.forEach((quality) => {
                    const option = document.createElement('option');
                    option.value = String(quality.value ?? 'bestvideo+bestaudio/best');
                    option.textContent = String(quality.label ?? 'Calidad detectada');
                    qualitySelect.appendChild(option);
                });

                if (state.analysis.selected_quality) {
                    qualitySelect.value = String(state.analysis.selected_quality);
                }
            };

            const extractFilename = (headerValue) => {
                if (!headerValue) {
                    return null;
                }

                const utfMatch = headerValue.match(/filename\*=UTF-8''([^;]+)/i);
                if (utfMatch && utfMatch[1]) {
                    return decodeURIComponent(utfMatch[1]);
                }

                const simpleMatch = headerValue.match(/filename="?([^";]+)"?/i);
                if (simpleMatch && simpleMatch[1]) {
                    return simpleMatch[1];
                }

                return null;
            };

            const saveBlob = (blob, filename) => {
                const link = document.createElement('a');
                const url = URL.createObjectURL(blob);

                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();

                setTimeout(() => URL.revokeObjectURL(url), 3000);
            };

            const doctorIssuesText = (doctor) => {
                if (!doctor || !doctor.checks) {
                    return 'No se pudo verificar el estado del sistema.';
                }

                const issues = Object.values(doctor.checks)
                    .filter((check) => !check.ok)
                    .map((check) => `${check.label}: ${check.hint || check.message}`);

                return issues.join(' ');
            };

            const runDoctor = async () => {
                try {
                    const response = await fetch(doctorEndpoint, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                    });

                    const payload = await response.json();
                    state.doctor = payload;

                    if (!response.ok || !payload.ok) {
                        const message = doctorIssuesText(payload);
                        setStatus(`Doctor del sistema: ${message}`, 'error');
                    } else {
                        const ytVersion = payload.checks?.yt_dlp?.version || 'N/A';
                        const ffVersion = payload.checks?.ffmpeg?.version || 'N/A';
                        setStatus(`Sistema listo. yt-dlp: ${ytVersion} | ffmpeg: ${ffVersion}`, 'info');
                    }

                    return payload;
                } catch (error) {
                    state.doctor = null;
                    setStatus('No se pudo ejecutar el doctor automatico.', 'error');
                    return null;
                }
            };

            doctorButton.addEventListener('click', async () => {
                setButtonLoading(doctorButton, true, 'Revisando...', 'Revisar sistema');
                await runDoctor();
                setButtonLoading(doctorButton, false, 'Revisando...', 'Revisar sistema');
            });

            analyzeButton.addEventListener('click', async () => {
                clearStatus();

                if (state.doctor && state.doctor.checks && state.doctor.checks.yt_dlp && !state.doctor.checks.yt_dlp.ok) {
                    setStatus(`Dependencia faltante: ${state.doctor.checks.yt_dlp.hint || state.doctor.checks.yt_dlp.message}`, 'error');
                    return;
                }

                const url = urlInput.value.trim();
                if (!url) {
                    setStatus('Pega una URL valida antes de analizar.', 'error');
                    return;
                }

                setButtonLoading(analyzeButton, true, 'Analizando...', 'Analizar');
                downloadButton.disabled = true;

                try {
                    const response = await fetch(analyzeEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ url }),
                    });

                    const payload = await response.json();

                    if (!response.ok) {
                        throw new Error(payload.message || 'No se pudo analizar la URL.');
                    }

                    state.analysis = payload;

                    videoTitle.textContent = payload.title || 'Video detectado';
                    videoDuration.textContent = humanDuration(payload.duration);
                    videoPlatform.textContent = `Plataforma: ${(payload.platform || 'generic').toUpperCase()}`;

                    if (payload.thumbnail) {
                        thumbnail.src = payload.thumbnail;
                        thumbnail.classList.remove('hidden');
                        thumbnailPlaceholder.classList.add('hidden');
                    } else {
                        thumbnail.src = '';
                        thumbnail.classList.add('hidden');
                        thumbnailPlaceholder.classList.remove('hidden');
                    }

                    populateOutputFormats();
                    populateQualityOptions();

                    analysisPanel.classList.remove('hidden');
                    downloadButton.disabled = false;

                    setStatus('Analisis completado. Selecciona formato y calidad para descargar.', 'success');
                } catch (error) {
                    state.analysis = null;
                    analysisPanel.classList.add('hidden');
                    setStatus(error.message || 'No se pudo analizar el video.', 'error');
                } finally {
                    setButtonLoading(analyzeButton, false, 'Analizando...', 'Analizar');
                }
            });

            downloadTypeInputs.forEach((input) => {
                input.addEventListener('change', () => {
                    populateOutputFormats();
                });
            });

            downloadButton.addEventListener('click', async () => {
                clearStatus();

                if (state.doctor && state.doctor.checks) {
                    if (state.doctor.checks.ffmpeg && !state.doctor.checks.ffmpeg.ok) {
                        setStatus(`Dependencia faltante: ${state.doctor.checks.ffmpeg.hint || state.doctor.checks.ffmpeg.message}`, 'error');
                        return;
                    }
                }

                if (!state.analysis) {
                    setStatus('Analiza una URL antes de descargar.', 'error');
                    return;
                }

                const url = urlInput.value.trim();
                if (!url) {
                    setStatus('La URL no puede estar vacia.', 'error');
                    return;
                }

                setButtonLoading(downloadButton, true, 'Procesando...', 'Descargar');
                doctorButton.disabled = true;
                analyzeButton.disabled = true;
                startDownloadProgress();

                const type = activeDownloadType();
                const format = outputFormatSelect.value;

                const payload = {
                    url,
                    title: state.analysis.title || 'video',
                    download_type: type,
                    output_format: format,
                    quality: qualitySelect.value,
                    audio_selector: state.analysis.audio_selector || 'bestaudio/best',
                    source_type: state.analysis.source_type || 'yt-dlp',
                    direct_url: state.analysis.direct_url,
                };

                try {
                    const response = await fetch(downloadEndpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(payload),
                    });

                    const contentType = response.headers.get('content-type') || '';

                    if (contentType.includes('application/json')) {
                        const json = await response.json();

                        if (!response.ok) {
                            throw new Error(json.message || 'La descarga fallo.');
                        }

                        const message = json.saved_to
                            ? `${json.message} Destino: ${json.saved_to}`
                            : (json.message || 'Descarga completada.');

                        finishDownloadProgress('Descarga completada');
                        setStatus(message, 'success');
                        return;
                    }

                    if (!response.ok) {
                        const fallbackMessage = await response.text();
                        throw new Error(fallbackMessage || 'La descarga fallo.');
                    }

                    const disposition = response.headers.get('content-disposition');
                    const resolvedName = extractFilename(disposition)
                        || `${slug(state.analysis.title || 'video')}.${format}`;

                    const blob = await response.blob();
                    saveBlob(blob, resolvedName);

                    finishDownloadProgress('Descarga completada');
                    setStatus('Descarga completada. Revisa tu carpeta de descargas.', 'success');
                } catch (error) {
                    finishDownloadProgress('Descarga fallida');
                    setStatus(error.message || 'No se pudo completar la descarga.', 'error');
                } finally {
                    setButtonLoading(downloadButton, false, 'Procesando...', 'Descargar');
                    doctorButton.disabled = false;
                    analyzeButton.disabled = false;
                }
            });

            populateOutputFormats();
            runDoctor();
        })();
    </script>
</body>
</html>
