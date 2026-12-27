<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Logging;

/**
 * Hides secrets before a log line is written. Add it to the "tap" list of a
 * channel in config/logging.php, or set mask.when-writing to true.
 */
class MaskSecrets
{
    /**
     * @param  \Illuminate\Log\Logger  $logger
     */
    public function __invoke($logger): void
    {
        foreach ($logger->getHandlers() as $handler) {
            if (method_exists($handler, 'getFormatter') && method_exists($handler, 'setFormatter')) {
                $handler->setFormatter(new MaskingFormatter($handler->getFormatter()));
            }
        }
    }
}
