<?php

namespace App\Services\Platforms;

use App\Services\YtDlpClient;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GenericService extends AbstractYtDlpPlatformService
{
    public function __construct(YtDlpClient $ytDlp)
    {
        parent::__construct(
            ytDlp: $ytDlp,
            platformKey: 'generic',
            supportedHosts: [],
        );
    }

    public function supports(string $url): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function analyze(string $url): array
    {
        if ($this->isDirectMediaUrl($url)) {
            return $this->buildDirectAnalysis($url, $this->titleFromUrl($url));
        }

        try {
            return parent::analyze($url);
        } catch (\Throwable) {
            $response = Http::timeout(20)->retry(1, 300)->get($url);

            if (! $response->successful()) {
                throw new RuntimeException('No se pudo analizar el contenido de la URL proporcionada.');
            }

            $videoUrl = $this->extractVideoUrlFromHtml($url, $response->body());

            if (! $videoUrl) {
                throw new RuntimeException('No se encontro una fuente de video directa en la pagina.');
            }

            return $this->buildDirectAnalysis($videoUrl, $this->titleFromUrl($videoUrl));
        }
    }

    /**
     * @param array<string, mixed> $options
     * @return array{path:string, cleanup:array<int, string>, source_type:string}
     */
    public function download(string $url, array $options = []): array
    {
        $sourceType = (string) ($options['source_type'] ?? 'yt-dlp');

        if ($sourceType === 'direct' || $this->isDirectMediaUrl($url)) {
            $directUrl = (string) ($options['direct_url'] ?? $url);
            $extension = $this->extractExtensionFromUrl($directUrl) ?? 'mp4';

            File::ensureDirectoryExists(storage_path('app/downloads'));

            $fileName = 'source-generic-'.now()->format('YmdHis').'-'.Str::random(6).'.'.$extension;
            $targetPath = storage_path('app/downloads/'.$fileName);

            $response = Http::timeout(120)
                ->retry(1, 300)
                ->withOptions(['sink' => $targetPath])
                ->get($directUrl);

            if (! $response->successful()) {
                if (is_file($targetPath)) {
                    @unlink($targetPath);
                }

                throw new RuntimeException('No se pudo descargar el archivo de video directo.');
            }

            return [
                'path' => $targetPath,
                'cleanup' => [],
                'source_type' => 'direct',
            ];
        }

        return parent::download($url, $options);
    }

    private function isDirectMediaUrl(string $url): bool
    {
        $extension = $this->extractExtensionFromUrl($url);

        return in_array($extension, ['mp4', 'webm', 'mov', 'm4v', 'mkv', 'avi'], true);
    }

    private function extractExtensionFromUrl(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : null;
    }

    private function titleFromUrl(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $base = pathinfo($path, PATHINFO_FILENAME);

        return $base !== '' ? str_replace(['-', '_'], ' ', $base) : 'Video directo';
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDirectAnalysis(string $sourceUrl, string $title): array
    {
        return [
            'platform' => $this->key(),
            'source_type' => 'direct',
            'title' => Str::title(trim($title) !== '' ? $title : 'Video directo'),
            'thumbnail' => null,
            'duration' => null,
            'quality_options' => [
                [
                    'value' => 'source',
                    'label' => 'Fuente original',
                ],
            ],
            'selected_quality' => 'source',
            'audio_selector' => 'source',
            'direct_url' => $sourceUrl,
            'available_video_formats' => ['mp4', 'webm', 'avi'],
            'available_audio_formats' => ['mp3', 'aac', 'ogg', 'wav'],
        ];
    }

    private function extractVideoUrlFromHtml(string $baseUrl, string $html): ?string
    {
        $patterns = [
            '/<video[^>]+src=["\']([^"\']+)["\']/i',
            '/<source[^>]+src=["\']([^"\']+)["\'][^>]*>/i',
            '/<meta[^>]+property=["\']og:video["\'][^>]+content=["\']([^"\']+)["\']/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches) === 1) {
                $candidate = trim((string) ($matches[1] ?? ''));
                if ($candidate === '') {
                    continue;
                }

                return $this->resolveUrl($baseUrl, $candidate);
            }
        }

        return null;
    }

    private function resolveUrl(string $baseUrl, string $candidate): string
    {
        if (str_starts_with($candidate, '//')) {
            $scheme = (string) parse_url($baseUrl, PHP_URL_SCHEME);

            return ($scheme !== '' ? $scheme : 'https').':'.$candidate;
        }

        if (parse_url($candidate, PHP_URL_SCHEME)) {
            return $candidate;
        }

        $scheme = (string) parse_url($baseUrl, PHP_URL_SCHEME);
        $host = (string) parse_url($baseUrl, PHP_URL_HOST);
        $basePath = (string) parse_url($baseUrl, PHP_URL_PATH);

        if ($host === '') {
            return $candidate;
        }

        $root = ($scheme !== '' ? $scheme : 'https').'://'.$host;

        if (str_starts_with($candidate, '/')) {
            return $root.$candidate;
        }

        $directory = trim(str_replace('\\', '/', dirname($basePath)), '/');

        return $directory === ''
            ? $root.'/'.ltrim($candidate, '/')
            : $root.'/'.$directory.'/'.ltrim($candidate, '/');
    }
}
