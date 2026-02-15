<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Native\Desktop\Dialog;
use Native\Desktop\Facades\Alert;
use Native\Desktop\Facades\Notification;

class NativeDesktopService
{
    public function isRunning(): bool
    {
        return (bool) config('nativephp-internal.running', false);
    }

    public function confirmDownload(string $title): bool
    {
        if (! $this->isRunning()) {
            return true;
        }

        try {
            $result = Alert::new()
                ->type('question')
                ->title('Confirmar descarga')
                ->detail('Se descargara y procesara el archivo con FFmpeg.')
                ->buttons(['Cancelar', 'Descargar'])
                ->defaultId(1)
                ->cancelId(0)
                ->show('Quieres continuar con "'.$title.'"?');

            return $result === 1;
        } catch (\Throwable) {
            return true;
        }
    }

    public function showInvalidUrlDialog(string $url): void
    {
        $this->showErrorDialog('URL no valida', 'La URL proporcionada no es valida: '.$url);
    }

    public function showErrorDialog(string $title, string $message): void
    {
        if (! $this->isRunning()) {
            return;
        }

        try {
            Alert::error($title, $message);
        } catch (\Throwable) {
            // Ignorado: si no hay bridge nativo activo no se debe romper el flujo.
        }
    }

    public function notifySuccess(string $title, string $message): void
    {
        if (! $this->isRunning()) {
            return;
        }

        try {
            Notification::title($title)->message($message)->show();
        } catch (\Throwable) {
            // Ignorado de forma segura.
        }
    }

    public function notifyError(string $title, string $message): void
    {
        if (! $this->isRunning()) {
            return;
        }

        try {
            Notification::title($title)->message($message)->silent()->show();
        } catch (\Throwable) {
            // Ignorado de forma segura.
        }
    }

    public function saveFileWithDialog(string $sourcePath, string $suggestedName): ?string
    {
        if (! $this->isRunning()) {
            return null;
        }

        $extension = strtolower(pathinfo($suggestedName, PATHINFO_EXTENSION));

        try {
            $destination = Dialog::new()
                ->title('Guardar archivo descargado')
                ->defaultPath($this->defaultDownloadsPath($suggestedName))
                ->button('Guardar')
                ->filter('Archivo procesado', [$extension])
                ->save();

            if (! $destination) {
                return null;
            }

            File::ensureDirectoryExists(dirname($destination));

            if (! copy($sourcePath, $destination)) {
                throw new \RuntimeException('No se pudo copiar el archivo al destino seleccionado.');
            }

            return $destination;
        } catch (\Throwable $exception) {
            $this->showErrorDialog('No se pudo guardar', $exception->getMessage());

            return null;
        }
    }

    private function defaultDownloadsPath(string $suggestedName): string
    {
        $downloadsPath = trim((string) env('NATIVEPHP_DOWNLOADS_PATH'));

        return $downloadsPath !== ''
            ? rtrim($downloadsPath, '/\\').DIRECTORY_SEPARATOR.$suggestedName
            : $suggestedName;
    }
}
