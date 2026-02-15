<?php

namespace App\Contracts;

interface VideoDownloaderServiceInterface
{
    public function key(): string;

    public function supports(string $url): bool;

    /**
     * @return array<string, mixed>
     */
    public function analyze(string $url): array;

    /**
     * @param array<string, mixed> $options
     * @return array{path:string, cleanup:array<int, string>, source_type:string}
     */
    public function download(string $url, array $options = []): array;
}
