<?php

namespace App\Services\Platforms;

use App\Contracts\VideoDownloaderServiceInterface;
use App\Services\YtDlpClient;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

abstract class AbstractYtDlpPlatformService implements VideoDownloaderServiceInterface
{
    /**
     * @param array<int, string> $supportedHosts
     */
    public function __construct(
        protected readonly YtDlpClient $ytDlp,
        protected readonly string $platformKey,
        protected readonly array $supportedHosts,
    ) {}

    public function key(): string
    {
        return $this->platformKey;
    }

    public function supports(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '') {
            return false;
        }

        foreach ($this->supportedHosts as $supportedHost) {
            if (Str::contains($host, strtolower($supportedHost))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function analyze(string $url): array
    {
        $info = $this->ytDlp->fetchInfo($url);

        $title = trim((string) ($info['title'] ?? 'Video sin titulo'));
        if ($title === '') {
            $title = 'Video sin titulo';
        }

        $qualityOptions = $this->extractQualityOptions($info);

        return [
            'platform' => $this->key(),
            'source_type' => 'yt-dlp',
            'title' => $title,
            'thumbnail' => $info['thumbnail'] ?? null,
            'duration' => $info['duration'] ?? null,
            'quality_options' => $qualityOptions,
            'selected_quality' => $qualityOptions[0]['value'] ?? 'bestvideo+bestaudio/best',
            'audio_selector' => 'bestaudio/best',
            'direct_url' => null,
            'available_video_formats' => ['mp4', 'webm', 'avi'],
            'available_audio_formats' => ['mp3', 'aac', 'ogg', 'wav'],
        ];
    }

    /**
     * @param array<string, mixed> $options
     * @return array{path:string, cleanup:array<int, string>, source_type:string}
     */
    public function download(string $url, array $options = []): array
    {
        File::ensureDirectoryExists(storage_path('app/downloads'));

        $downloadType = (string) ($options['download_type'] ?? 'video_audio');
        $selector = $downloadType === 'audio_only'
            ? (string) ($options['audio_selector'] ?? 'bestaudio/best')
            : (string) ($options['quality'] ?? 'bestvideo+bestaudio/best');

        $outputTemplate = storage_path('app/downloads/source-'.$this->key().'-%(id)s-%(autonumber)05d.%(ext)s');
        $path = $this->ytDlp->download($url, $selector, $outputTemplate);

        return [
            'path' => $path,
            'cleanup' => [],
            'source_type' => 'yt-dlp',
        ];
    }

    /**
     * @param array<string, mixed> $info
     * @return array<int, array{value:string, label:string}>
     */
    protected function extractQualityOptions(array $info): array
    {
        $formats = collect($info['formats'] ?? [])
            ->filter(static fn (mixed $format): bool => is_array($format))
            ->map(static fn (mixed $format): array => $format)
            ->filter(static function (array $format): bool {
                $hasVideo = ($format['vcodec'] ?? 'none') !== 'none';
                $formatId = (string) ($format['format_id'] ?? '');

                return $hasVideo && $formatId !== '';
            })
            ->map(static function (array $format): array {
                $height = (int) ($format['height'] ?? 0);
                $tbr = (float) ($format['tbr'] ?? 0);
                $formatId = (string) $format['format_id'];
                $ext = strtoupper((string) ($format['ext'] ?? ''));
                $note = trim((string) ($format['format_note'] ?? ''));

                $labelParts = [];
                $labelParts[] = $height > 0 ? $height.'p' : 'Resolucion variable';
                if ($ext !== '') {
                    $labelParts[] = $ext;
                }
                if ($note !== '') {
                    $labelParts[] = $note;
                }

                return [
                    'value' => $formatId.'+bestaudio/best',
                    'label' => implode(' - ', $labelParts),
                    'height' => $height,
                    'tbr' => $tbr,
                ];
            })
            ->sort(static fn (array $a, array $b): int => [$b['height'], $b['tbr']] <=> [$a['height'], $a['tbr']])
            ->unique('value')
            ->values()
            ->all();

        if ($formats === []) {
            return [
                [
                    'value' => 'bestvideo+bestaudio/best',
                    'label' => 'Mejor calidad disponible',
                ],
            ];
        }

        return array_map(static fn (array $item): array => [
            'value' => (string) $item['value'],
            'label' => (string) $item['label'],
        ], $formats);
    }
}
