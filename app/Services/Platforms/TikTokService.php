<?php

namespace App\Services\Platforms;

use App\Services\YtDlpClient;

class TikTokService extends AbstractYtDlpPlatformService
{
    public function __construct(YtDlpClient $ytDlp)
    {
        parent::__construct(
            ytDlp: $ytDlp,
            platformKey: 'tiktok',
            supportedHosts: ['tiktok.com', 'vm.tiktok.com'],
        );
    }
}
