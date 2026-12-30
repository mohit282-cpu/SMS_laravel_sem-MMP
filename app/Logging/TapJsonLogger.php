<?php

namespace App\Logging;

use Illuminate\Log\Logger;

/**
 * Attaches RedactSensitiveDataProcessor to Laravel's structured JSON log channel.
 */
class TapJsonLogger
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();
        $monolog->pushProcessor(new RedactSensitiveDataProcessor());
    }
}
