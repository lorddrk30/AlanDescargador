<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class DependencyDoctorService
{
    /**
     * @var array<string, string|null>
     */
    private array $resolved = [];

    /**
     * @return array<string, mixed>
     */
    public function diagnose(): array
    {
        $checks = [
            'yt_dlp' => $this->diagnoseBinary(
                key: 'yt_dlp',
                label: 'yt-dlp',
                configuredBinary: (string) config('services.yt_dlp.binary', 'yt-dlp'),
                defaultCommand: 'yt-dlp',
                versionArgs: ['--version'],
                installHint: 'Instala yt-dlp y/o define YT_DLP_BINARY en .env con la ruta completa del ejecutable.',
            ),
            'ffmpeg' => $this->diagnoseBinary(
                key: 'ffmpeg',
                label: 'FFmpeg',
                configuredBinary: (string) config('services.ffmpeg.binary', 'ffmpeg'),
                defaultCommand: 'ffmpeg',
                versionArgs: ['-version'],
                installHint: 'Instala FFmpeg y/o define FFMPEG_BINARY en .env con la ruta completa del ejecutable.',
            ),
        ];

        $ok = collect($checks)->every(static fn (array $check): bool => (bool) $check['ok']);

        return [
            'ok' => $ok,
            'os' => PHP_OS_FAMILY,
            'checked_at' => now()->toIso8601String(),
            'checks' => $checks,
        ];
    }

    public function resolveYtDlpBinary(): string
    {
        return $this->resolveBinary('yt_dlp', (string) config('services.yt_dlp.binary', 'yt-dlp'), 'yt-dlp');
    }

    public function resolveFfmpegBinary(): string
    {
        return $this->resolveBinary('ffmpeg', (string) config('services.ffmpeg.binary', 'ffmpeg'), 'ffmpeg');
    }

    private function resolveBinary(string $key, string $configuredBinary, string $defaultCommand): string
    {
        if (array_key_exists($key, $this->resolved)) {
            $resolved = $this->resolved[$key];
            if (is_string($resolved) && $resolved !== '') {
                return $resolved;
            }

            throw new RuntimeException('No se pudo resolver el binario de '.$key.'.');
        }

        $result = $this->findBinary($configuredBinary, $defaultCommand);
        $this->resolved[$key] = $result['binary'];

        if (! is_string($result['binary']) || $result['binary'] === '') {
            throw new RuntimeException('No se pudo resolver el binario de '.$key.'.');
        }

        return $result['binary'];
    }

    /**
     * @param array<int, string> $versionArgs
     * @return array<string, mixed>
     */
    private function diagnoseBinary(
        string $key,
        string $label,
        string $configuredBinary,
        string $defaultCommand,
        array $versionArgs,
        string $installHint,
    ): array {
        $found = $this->findBinary($configuredBinary, $defaultCommand);

        if (! $found['binary']) {
            $this->resolved[$key] = null;

            return [
                'label' => $label,
                'ok' => false,
                'binary' => null,
                'source' => $found['source'],
                'version' => null,
                'message' => 'No se encontro el ejecutable.',
                'hint' => $installHint,
            ];
        }

        $this->resolved[$key] = $found['binary'];

        try {
            $version = $this->readVersion($found['binary'], $versionArgs);

            return [
                'label' => $label,
                'ok' => true,
                'binary' => $found['binary'],
                'source' => $found['source'],
                'version' => $version,
                'message' => 'Detectado correctamente.',
                'hint' => null,
            ];
        } catch (\Throwable $exception) {
            return [
                'label' => $label,
                'ok' => false,
                'binary' => $found['binary'],
                'source' => $found['source'],
                'version' => null,
                'message' => 'Se encontro el ejecutable pero no se pudo ejecutar: '.$exception->getMessage(),
                'hint' => $installHint,
            ];
        }
    }

    /**
     * @return array{binary:string|null, source:string}
     */
    private function findBinary(string $configuredBinary, string $defaultCommand): array
    {
        $configuredBinary = trim($configuredBinary);

        if ($configuredBinary !== '') {
            if ($this->isExecutableFile($configuredBinary)) {
                return [
                    'binary' => $configuredBinary,
                    'source' => 'config',
                ];
            }

            $fromPathConfigured = $this->resolveFromPath($configuredBinary);
            if ($fromPathConfigured) {
                return [
                    'binary' => $fromPathConfigured,
                    'source' => 'path',
                ];
            }
        }

        $fromPathDefault = $this->resolveFromPath($defaultCommand);
        if ($fromPathDefault) {
            return [
                'binary' => $fromPathDefault,
                'source' => 'path',
            ];
        }

        foreach ($this->candidateLocations($defaultCommand) as $candidate) {
            if ($this->isExecutableFile($candidate)) {
                return [
                    'binary' => $candidate,
                    'source' => 'candidate',
                ];
            }
        }

        return [
            'binary' => null,
            'source' => 'not_found',
        ];
    }

    private function resolveFromPath(string $command): ?string
    {
        $command = trim($command);
        if ($command === '') {
            return null;
        }

        $lookupCommand = PHP_OS_FAMILY === 'Windows'
            ? ['where', $command]
            : ['which', $command];

        $process = new Process($lookupCommand);
        $process->setTimeout(5);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        $lines = preg_split('/\R+/', trim($process->getOutput())) ?: [];

        foreach ($lines as $line) {
            $candidate = trim($line);
            if ($this->isExecutableFile($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function candidateLocations(string $command): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        $userProfile = (string) env('USERPROFILE', '');
        $localAppData = (string) env('LOCALAPPDATA', '');

        $binary = str_ends_with($command, '.exe') ? $command : $command.'.exe';

        $candidates = array_values(array_filter([
            $localAppData !== '' ? $localAppData.'/Microsoft/WinGet/Links/'.$binary : null,
            $userProfile !== '' ? $userProfile.'/scoop/shims/'.$binary : null,
            $userProfile !== '' ? $userProfile.'/AppData/Roaming/Python/Scripts/'.$binary : null,
        ]));

        if ($command === 'yt-dlp' && $localAppData !== '') {
            $candidates[] = $localAppData.'/Microsoft/WinGet/Packages/yt-dlp.yt-dlp_Microsoft.Winget.Source_8wekyb3d8bbwe/yt-dlp.exe';
        }

        if ($command === 'ffmpeg' && $localAppData !== '') {
            $candidates = [
                ...$candidates,
                ...$this->globMatches($localAppData.'/Microsoft/WinGet/Packages/Gyan.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/*/bin/ffmpeg.exe'),
                ...$this->globMatches($localAppData.'/Microsoft/WinGet/Packages/BtbN.FFmpeg_Microsoft.Winget.Source_8wekyb3d8bbwe/*/bin/ffmpeg.exe'),
            ];
        }

        return array_values(array_unique($candidates));
    }

    /**
     * @return array<int, string>
     */
    private function globMatches(string $pattern): array
    {
        $matches = glob(str_replace('\\', '/', $pattern)) ?: [];

        return array_values(array_filter($matches, fn (string $match): bool => is_file($match)));
    }

    /**
     * @param array<int, string> $versionArgs
     */
    private function readVersion(string $binary, array $versionArgs): string
    {
        $process = new Process([$binary, ...$versionArgs]);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            $error = trim($process->getErrorOutput());
            if ($error === '') {
                $error = trim($process->getOutput());
            }

            throw new RuntimeException($error !== '' ? $error : 'Error desconocido al leer version.');
        }

        $output = trim($process->getOutput());
        $firstLine = strtok($output, "\n");

        return is_string($firstLine) && trim($firstLine) !== '' ? trim($firstLine) : 'version desconocida';
    }

    private function isExecutableFile(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        if (! is_file($path)) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            return true;
        }

        return is_executable($path);
    }
}
