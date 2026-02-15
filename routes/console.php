<?php

use App\Services\DependencyDoctorService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:doctor', function (DependencyDoctorService $doctor) {
    $result = $doctor->diagnose();

    $this->line('Sistema: '.($result['os'] ?? PHP_OS_FAMILY));
    $this->line('Fecha: '.($result['checked_at'] ?? now()->toIso8601String()));
    $this->newLine();

    foreach (($result['checks'] ?? []) as $check) {
        $status = ($check['ok'] ?? false) ? 'OK' : 'FAIL';
        $label = (string) ($check['label'] ?? 'Dependencia');
        $binary = (string) ($check['binary'] ?? 'no detectado');
        $message = (string) ($check['message'] ?? '');
        $version = (string) ($check['version'] ?? 'N/A');

        $this->line("[{$status}] {$label}");
        $this->line('  Binario: '.$binary);
        $this->line('  Version: '.$version);
        $this->line('  Mensaje: '.$message);

        if (! empty($check['hint'])) {
            $this->line('  Sugerencia: '.(string) $check['hint']);
        }

        $this->newLine();
    }

    if (($result['ok'] ?? false) === true) {
        $this->info('Doctor: sistema listo.');
    } else {
        $this->error('Doctor: hay dependencias faltantes o mal configuradas.');
    }
})->purpose('Verifica dependencias del sistema (yt-dlp y ffmpeg).');
