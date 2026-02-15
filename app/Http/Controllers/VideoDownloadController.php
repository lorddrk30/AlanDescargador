<?php

namespace App\Http\Controllers;

use App\Contracts\VideoDownloaderServiceInterface;
use App\Http\Requests\AnalyzeVideoRequest;
use App\Http\Requests\DownloadVideoRequest;
use App\Services\DependencyDoctorService;
use App\Services\FFmpegService;
use App\Services\NativeDesktopService;
use App\Services\Platforms\GenericService;
use App\Services\Platforms\TikTokService;
use App\Services\Platforms\YouTubeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class VideoDownloadController extends Controller
{
    public function __construct(
        private readonly YouTubeService $youTubeService,
        private readonly TikTokService $tikTokService,
        private readonly GenericService $genericService,
        private readonly DependencyDoctorService $dependencyDoctorService,
        private readonly FFmpegService $ffmpegService,
        private readonly NativeDesktopService $nativeDesktopService,
    ) {}

    public function index(): View
    {
        return view('downloader.index');
    }

    public function about(): View
    {
        return view('downloader.about');
    }

    public function doctor(): JsonResponse
    {
        return response()->json($this->dependencyDoctorService->diagnose());
    }

    public function analyze(AnalyzeVideoRequest $request): JsonResponse
    {
        $url = (string) $request->validated('url');
        $diagnostic = $this->dependencyDoctorService->diagnose();

        if (! (bool) data_get($diagnostic, 'checks.yt_dlp.ok', false)) {
            $message = (string) data_get(
                $diagnostic,
                'checks.yt_dlp.hint',
                'Falta yt-dlp para analizar videos.'
            );

            $this->nativeDesktopService->showErrorDialog('Dependencia faltante', $message);

            return response()->json(['message' => $message], 422);
        }

        try {
            $platformService = $this->resolvePlatformService($url);
            $analysis = $platformService->analyze($url);

            return response()->json($analysis);
        } catch (\Throwable $exception) {
            report($exception);

            $message = $this->humanizeAnalyzeError($exception);

            $this->nativeDesktopService->showErrorDialog('Analisis fallido', $message);
            $this->nativeDesktopService->notifyError('Analisis fallido', $message);

            return response()->json([
                'message' => $message,
            ], 422);
        }
    }

    public function download(DownloadVideoRequest $request)
    {
        $validated = $request->validated();
        $url = (string) $validated['url'];
        $title = (string) ($validated['title'] ?? 'video');
        $diagnostic = $this->dependencyDoctorService->diagnose();

        $missingFfmpeg = ! (bool) data_get($diagnostic, 'checks.ffmpeg.ok', false);
        $needsYtDlp = (string) ($validated['source_type'] ?? 'yt-dlp') !== 'direct';
        $missingYtDlp = $needsYtDlp && ! (bool) data_get($diagnostic, 'checks.yt_dlp.ok', false);

        if ($missingFfmpeg || $missingYtDlp) {
            $messages = [];

            if ($missingFfmpeg) {
                $messages[] = (string) data_get(
                    $diagnostic,
                    'checks.ffmpeg.hint',
                    'Falta FFmpeg para procesar la descarga.'
                );
            }

            if ($missingYtDlp) {
                $messages[] = (string) data_get(
                    $diagnostic,
                    'checks.yt_dlp.hint',
                    'Falta yt-dlp para descargar desde esta URL.'
                );
            }

            $message = implode(' ', array_filter($messages));
            $this->nativeDesktopService->showErrorDialog('Dependencias faltantes', $message);

            return response()->json(['message' => $message], 422);
        }

        if (! $this->nativeDesktopService->confirmDownload($title)) {
            return response()->json([
                'message' => 'Descarga cancelada por el usuario.',
            ], 422);
        }

        $sourcePath = null;
        $outputPath = null;

        try {
            $platformService = $this->resolvePlatformService($url);
            $downloadResult = $platformService->download($url, $validated);

            $sourcePath = $downloadResult['path'] ?? null;

            if (! is_string($sourcePath) || $sourcePath === '') {
                throw new \RuntimeException('No se obtuvo un archivo fuente para procesar.');
            }

            $outputPath = $this->ffmpegService->process(
                sourcePath: $sourcePath,
                downloadType: (string) $validated['download_type'],
                outputFormat: (string) $validated['output_format'],
                preferredName: $title,
            );

            $this->cleanupFiles([$sourcePath, ...($downloadResult['cleanup'] ?? [])]);

            $downloadName = basename($outputPath);

            if ($this->nativeDesktopService->isRunning()) {
                $savedTo = $this->nativeDesktopService->saveFileWithDialog($outputPath, $downloadName);
                $this->cleanupFiles([$outputPath]);

                if (! $savedTo) {
                    return response()->json([
                        'message' => 'Guardado cancelado por el usuario.',
                    ], 422);
                }

                $this->nativeDesktopService->notifySuccess('Descarga completada', 'Archivo guardado en: '.$savedTo);

                return response()->json([
                    'message' => 'Descarga y procesamiento completados.',
                    'saved_to' => $savedTo,
                ]);
            }

            $this->nativeDesktopService->notifySuccess('Descarga completada', 'Se genero el archivo '.$downloadName);

            return response()->download($outputPath, $downloadName)->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            report($exception);

            $this->cleanupFiles([$sourcePath, $outputPath]);

            $this->nativeDesktopService->showErrorDialog('Error en la descarga', $exception->getMessage());
            $this->nativeDesktopService->notifyError('Descarga fallida', 'No se pudo completar la descarga solicitada.');

            return response()->json([
                'message' => 'No se pudo completar la descarga.',
                'error' => $exception->getMessage(),
            ], 422);
        }
    }

    private function resolvePlatformService(string $url): VideoDownloaderServiceInterface
    {
        foreach ([$this->youTubeService, $this->tikTokService, $this->genericService] as $service) {
            if ($service->supports($url)) {
                return $service;
            }
        }

        return $this->genericService;
    }

    /**
     * @param array<int, string|null> $paths
     */
    private function cleanupFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            if (is_file($path)) {
                File::delete($path);
            }
        }
    }

    private function humanizeAnalyzeError(\Throwable $exception): string
    {
        $message = trim($exception->getMessage());
        $normalized = strtolower($message);

        if (
            str_contains($normalized, 'yt-dlp') &&
            (str_contains($normalized, 'no se reconoce') || str_contains($normalized, 'not found') || str_contains($normalized, 'not recognized'))
        ) {
            return 'No se encontro yt-dlp en el sistema. Instala yt-dlp y configura YT_DLP_BINARY en el archivo .env.';
        }

        if (str_contains($normalized, 'sign in to confirm')) {
            return 'YouTube rechazo la extraccion del video (control anti-bot). Actualiza yt-dlp e intenta de nuevo.';
        }

        if (str_contains($normalized, 'video unavailable')) {
            return 'El video de YouTube no esta disponible para descarga (privado, eliminado o restringido).';
        }

        return $message !== ''
            ? $message
            : 'No se pudo analizar la URL en este momento.';
    }
}
