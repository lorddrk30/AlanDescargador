<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Process;

class FFmpegService
{
    private readonly DependencyDoctorService $doctor;

    private string $binary;

    private int $timeout;

    public function __construct(DependencyDoctorService $doctor, ?string $binary = null, ?int $timeout = null)
    {
        $this->doctor = $doctor;
        $this->binary = $binary ?? (string) config('services.ffmpeg.binary', 'ffmpeg');
        $this->timeout = $timeout ?? (int) config('services.ffmpeg.timeout', 1800);
    }

    public function process(string $sourcePath, string $downloadType, string $outputFormat, string $preferredName): string
    {
        if (! is_file($sourcePath)) {
            throw new RuntimeException('El archivo de origen no existe.');
        }

        $outputFormat = strtolower($outputFormat);
        $isAudioOnly = $downloadType === 'audio_only';

        $allowedFormats = $isAudioOnly
            ? ['mp3', 'aac', 'ogg', 'wav']
            : ['mp4', 'webm', 'avi'];

        if (! in_array($outputFormat, $allowedFormats, true)) {
            throw new InvalidArgumentException('Formato de salida no permitido para el tipo de descarga.');
        }

        File::ensureDirectoryExists(storage_path('app/exports'));

        $outputPath = $this->buildOutputPath($preferredName, $outputFormat);

        $command = $isAudioOnly
            ? $this->buildAudioCommand($sourcePath, $outputPath, $outputFormat)
            : $this->buildVideoCommand($sourcePath, $outputPath, $outputFormat);

        $this->run($command);

        if (! is_file($outputPath)) {
            throw new RuntimeException('FFmpeg no genero el archivo de salida esperado.');
        }

        return $outputPath;
    }

    private function buildOutputPath(string $preferredName, string $extension): string
    {
        $safeName = Str::of($preferredName)->ascii()->slug('-')->value();
        if ($safeName === '') {
            $safeName = 'video';
        }

        return storage_path('app/exports/'.$safeName.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.'.$extension);
    }

    private function buildVideoCommand(string $sourcePath, string $outputPath, string $format): string
    {
        $profile = match ($format) {
            'mp4' => ['-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-c:a', 'aac', '-b:a', '192k'],
            'webm' => ['-c:v', 'libvpx-vp9', '-b:v', '0', '-crf', '32', '-c:a', 'libopus', '-b:a', '160k'],
            'avi' => ['-c:v', 'mpeg4', '-qscale:v', '4', '-c:a', 'libmp3lame', '-b:a', '192k'],
            default => throw new InvalidArgumentException('Formato de video no soportado.'),
        };

        return $this->buildCommand($sourcePath, $outputPath, $profile);
    }

    private function buildAudioCommand(string $sourcePath, string $outputPath, string $format): string
    {
        $profile = match ($format) {
            'mp3' => ['-vn', '-c:a', 'libmp3lame', '-b:a', '192k'],
            'aac' => ['-vn', '-c:a', 'aac', '-b:a', '192k'],
            'ogg' => ['-vn', '-c:a', 'libvorbis', '-q:a', '5'],
            'wav' => ['-vn', '-c:a', 'pcm_s16le', '-ar', '44100'],
            default => throw new InvalidArgumentException('Formato de audio no soportado.'),
        };

        return $this->buildCommand($sourcePath, $outputPath, $profile);
    }

    /**
     * @param array<int, string> $arguments
     */
    private function buildCommand(string $sourcePath, string $outputPath, array $arguments): string
    {
        $binary = $this->resolveBinary();

        $commandParts = [
            escapeshellarg($binary),
            '-y',
            '-i',
            escapeshellarg($sourcePath),
            ...$arguments,
            escapeshellarg($outputPath),
        ];

        return implode(' ', $commandParts);
    }

    private function resolveBinary(): string
    {
        try {
            return $this->doctor->resolveFfmpegBinary();
        } catch (\Throwable) {
            return $this->binary !== '' ? $this->binary : 'ffmpeg';
        }
    }

    private function run(string $command): void
    {
        $process = Process::fromShellCommandline($command);
        $process->setTimeout($this->timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            $errorOutput = trim($process->getErrorOutput());
            $errorOutput = $errorOutput !== '' ? $errorOutput : trim($process->getOutput());

            throw new RuntimeException('Fallo FFmpeg: '.Str::limit($errorOutput, 700));
        }
    }
}
