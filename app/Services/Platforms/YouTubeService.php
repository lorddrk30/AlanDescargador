<?php

namespace App\Services\Platforms;

use App\Services\YtDlpClient;

class YouTubeService extends AbstractYtDlpPlatformService
{
    public function __construct(YtDlpClient $ytDlp)
    {
        parent::__construct(
            ytDlp: $ytDlp,
            platformKey: 'youtube',
            supportedHosts: ['youtube.com', 'youtu.be', 'music.youtube.com'],
        );
    }
}
