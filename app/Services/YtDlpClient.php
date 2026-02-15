<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use Symfony\Component\Process\Process;

class YtDlpClient
{
    private readonly DependencyDoctorService $doctor;

    private string $binary;

    private int $timeout;

    public function __construct(DependencyDoctorService $doctor, ?string $binary = null, ?int $timeout = null)
    {
        $this->doctor = $doctor;
        $this->binary = $binary ?? (string) config('services.yt_dlp.binary', 'yt-dlp');
        $this->timeout = $timeout ?? (int) config('services.yt_dlp.timeout', 300);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchInfo(string $url): array
    {
        $binary = $this->resolveBinary();

        $process = $this->run([
            $binary,
            '--dump-single-json',
            '--no-playlist',
            '--no-warnings',
            $url,
        ]);

        $output = trim($process->getOutput());

        $jsonStart = strpos($output, '{');
        if ($jsonStart !== false) {
            $output = substr($output, $jsonStart);
        }

        try {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('No se pudo analizar la respuesta de yt-dlp.', previous: $exception);
        }

        return $decoded;
    }

    public function download(string $url, string $formatSelector, string $outputTemplate): string
    {
        $binary = $this->resolveBinary();

        File::ensureDirectoryExists(dirname($outputTemplate));

        $process = $this->run([
            $binary,
            '--no-playlist',
            '--no-warnings',
            '--restrict-filenames',
            '--print',
            'after_move:filepath',
            '-f',
            $formatSelector,
            '-o',
            $outputTemplate,
            $url,
        ], timeout: max($this->timeout, 900));

        $combinedOutput = $process->getOutput()."\n".$process->getErrorOutput();
        $resolvedPath = $this->resolveDownloadedPath($combinedOutput, $outputTemplate);

        if (! $resolvedPath || ! is_file($resolvedPath)) {
            throw new RuntimeException('yt-dlp no devolvio una ruta valida de archivo descargado.');
        }

        return $resolvedPath;
    }

    private function resolveBinary(): string
    {
        try {
            return $this->doctor->resolveYtDlpBinary();
        } catch (\Throwable) {
            return $this->binary !== '' ? $this->binary : 'yt-dlp';
        }
    }

    /**
     * @param array<int, string> $arguments
     */
    private function run(array $arguments, ?int $timeout = null): Process
    {
        $process = new Process($arguments);
        $process->setTimeout($timeout ?? $this->timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            $error = trim($process->getErrorOutput()) !== ''
                ? trim($process->getErrorOutput())
                : trim($process->getOutput());

            throw new RuntimeException('Fallo yt-dlp: '.Str::limit($error, 500));
        }

        return $process;
    }

    private function resolveDownloadedPath(string $output, string $outputTemplate): ?string
    {
        $lines = preg_split('/\R+/', trim($output)) ?: [];

        foreach (array_reverse($lines) as $line) {
            $candidate = trim($line);
            if ($candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        $globPattern = preg_replace('/%\([^)]+\)s/', '*', $outputTemplate);
        if (! $globPattern) {
            return null;
        }

        $matches = glob($globPattern) ?: [];
        if ($matches === []) {
            return null;
        }

        usort($matches, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $matches[0] ?? null;
    }
}
