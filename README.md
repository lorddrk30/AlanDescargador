# Alan Descargador (NativePHP + Laravel + FFmpeg)

Aplicacion de escritorio multiplataforma para analizar y descargar videos desde YouTube, TikTok y URLs genericas (incluyendo archivos directos), con procesamiento de formato usando FFmpeg.

## Caracteristicas

- Analisis de URL y deteccion de plataforma.
- Descarga de video en distintas calidades detectadas.
- Conversion de salida:
  - Video: `mp4`, `webm`, `avi`
  - Audio: `mp3`, `aac`, `ogg`, `wav`
- Flujo de escritorio con NativePHP:
  - Ventana principal configurada.
  - Menu nativo de aplicacion.
  - Dialogos nativos para confirmar y guardar.
  - Notificaciones de exito/error.
- Doctor automatico de dependencias:
  - Verifica `yt-dlp` y `ffmpeg` en inicio.
  - Auto-detecta binarios en PATH y rutas comunes de Windows.
  - Endpoint API de diagnostico y comando Artisan para soporte tecnico.
- Pagina `Acerca de` con informacion del proyecto, autor y enfoque open source.
- Arquitectura modular por plataforma (`YouTubeService`, `TikTokService`, `GenericService`).

## Requisitos

- PHP 8.2+
- Composer 2+
- Node.js 20+ y npm
- FFmpeg instalado y disponible en `PATH`
- yt-dlp instalado y disponible en `PATH`

> En Windows puedes instalar FFmpeg y yt-dlp con `winget` o descargarlos manualmente y agregar sus binarios al `PATH`.

## Instalacion

1. Clonar el repositorio.
2. Instalar dependencias PHP:

```bash
composer install
```

3. Instalar dependencias frontend:

```bash
npm install
```

4. Crear archivo de entorno:

```bash
cp .env.example .env
php artisan key:generate
```

5. Configurar base de datos (SQLite por defecto ya preparada en Laravel):

```bash
php artisan migrate
```

6. Instalar/actualizar assets de NativePHP:

```bash
php artisan native:install --force --publish
```

## Variables de entorno relevantes

En `.env`:

```dotenv
APP_NAME="Alan Descargador"
FFMPEG_BINARY=ffmpeg
FFMPEG_TIMEOUT=1800
YT_DLP_BINARY=yt-dlp
YT_DLP_TIMEOUT=300
NATIVEPHP_APP_ID=com.alan.descargador
NATIVEPHP_APP_VERSION=1.0.0
```

## Ejecutar en desarrollo

### Modo escritorio (NativePHP)

```bash
php artisan native:serve
```

Si tu version de NativePHP usa `native:run`, utiliza:

```bash
php artisan native:run
```

### Frontend (si trabajas con cambios de UI)

```bash
npm run dev
```

## Doctor del sistema

Puedes ejecutar una verificacion tecnica completa con:

```bash
php artisan app:doctor
```

Esto muestra estado, version y ruta detectada de `yt-dlp` y `ffmpeg`.

## Compilar para distribucion

```bash
php artisan native:build
```

El binario empaquetado quedara en la salida de build de NativePHP/Electron segun tu plataforma.

## Flujo funcional

1. El usuario pega una URL y pulsa **Analizar**.
2. `VideoDownloadController@analyze` resuelve la plataforma y delega a su servicio.
3. El backend devuelve metadata y calidades en JSON.
4. El usuario selecciona tipo de descarga, formato y calidad.
5. `VideoDownloadController@download` descarga fuente temporal (`storage/app/downloads`).
6. `FFmpegService` procesa el archivo y genera la salida (`storage/app/exports`).
7. En runtime nativo:
   - Se muestra dialogo de guardado (`Native\Desktop\Dialog`).
   - Se copia el archivo al destino elegido.
8. En runtime web:
   - Se sirve el archivo al cliente para descarga.
9. Se limpian archivos temporales.

## Estructura principal

- `app/Http/Controllers/VideoDownloadController.php`: flujo de analisis y descarga.
- `app/Services/FFmpegService.php`: encapsula comandos FFmpeg y manejo de errores.
- `app/Services/YtDlpClient.php`: cliente para analisis/descarga con yt-dlp.
- `app/Services/Platforms/`:
  - `YouTubeService.php`
  - `TikTokService.php`
  - `GenericService.php`
- `app/Contracts/VideoDownloaderServiceInterface.php`: contrato comun para plataformas.
- `app/Services/NativeDesktopService.php`: notificaciones y dialogos nativos.
- `resources/views/downloader/index.blade.php`: interfaz principal.
- `routes/web.php`: ruta de interfaz.
- `routes/api.php`: endpoints de analisis y descarga.
- `app/Providers/NativeAppServiceProvider.php`: menu y ventana NativePHP.

## Seguridad aplicada

- Validacion y sanitizacion de entrada con Form Requests.
- URLs restringidas a `http/https`.
- FFmpeg ejecutado via `symfony/process`.
- Uso explicito de `escapeshellarg()` en la construccion del comando FFmpeg.
- Limpieza de temporales para evitar acumulacion de archivos.

## Descargo de responsabilidad

Esta herramienta esta pensada para usos legitimos y contenido que tengas derecho a descargar o procesar.

Debes revisar y cumplir los terminos de servicio, licencias y leyes aplicables de cada plataforma (YouTube, TikTok y otros sitios) antes de usarla.
