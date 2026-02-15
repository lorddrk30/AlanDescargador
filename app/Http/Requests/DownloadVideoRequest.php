<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DownloadVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'download_type' => ['required', 'in:video_audio,audio_only'],
            'output_format' => ['required', 'string', 'max:10'],
            'quality' => ['nullable', 'string', 'max:120'],
            'audio_selector' => ['nullable', 'string', 'max:120'],
            'source_type' => ['nullable', 'in:yt-dlp,direct'],
            'direct_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'title' => ['nullable', 'string', 'max:180'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalize = function (string $key): ?string {
            $value = trim((string) $this->input($key));

            return $value !== '' ? $value : null;
        };

        $this->merge([
            'url' => trim((string) $this->input('url')),
            'direct_url' => $normalize('direct_url'),
            'quality' => $normalize('quality'),
            'audio_selector' => $normalize('audio_selector'),
            'source_type' => $normalize('source_type'),
            'title' => $normalize('title'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $downloadType = (string) $this->input('download_type');
            $outputFormat = strtolower((string) $this->input('output_format'));

            $allowed = $downloadType === 'audio_only'
                ? ['mp3', 'aac', 'ogg', 'wav']
                : ['mp4', 'webm', 'avi'];

            if (! in_array($outputFormat, $allowed, true)) {
                $validator->errors()->add(
                    'output_format',
                    'El formato seleccionado no coincide con el tipo de descarga.'
                );
            }
        });
    }
}
