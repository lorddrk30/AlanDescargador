<?php

namespace App\Providers;

use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Menu;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        Menu::create(
            Menu::app(),
            Menu::file(),
            Menu::edit(),
            Menu::view(),
            Menu::window(),
            Menu::make(
                Menu::route('downloader.index', 'Abrir descargador'),
                Menu::route('downloader.about', 'Acerca de'),
                Menu::separator(),
                Menu::link('https://nativephp.com/docs/desktop/2/getting-started/introduction', 'Documentacion NativePHP')->openInBrowser(),
                Menu::link('https://ffmpeg.org/documentation.html', 'Documentacion FFmpeg')->openInBrowser(),
                Menu::separator(),
                Menu::quit('Salir')
            )->label('Descargador')
        );

        Window::open('main')
            ->title(config('app.name'))
            ->url(route('downloader.index'))
            ->showDevTools(false)
            ->width(1180)
            ->height(780)
            ->minWidth(920)
            ->minHeight(640)
            ->rememberState()
            ->preventLeaveDomain()
            ->preventLeavePage()
            ->suppressNewWindows();
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
            'memory_limit' => '512M',
            'max_execution_time' => '0',
        ];
    }
}
