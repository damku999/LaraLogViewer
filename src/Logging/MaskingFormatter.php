<?php

declare(strict_types=1);

namespace Webmonks\LaraLogViewer\Logging;

use Monolog\Formatter\FormatterInterface;
use Webmonks\LaraLogViewer\Utilities\Masker;

/**
 * Masks what another formatter returns, so stack traces are covered too.
 */
class MaskingFormatter implements FormatterInterface
{
    private $formatter;

    public function __construct(FormatterInterface $formatter)
    {
        $this->formatter = $formatter;
    }

    public function format($record)
    {
        return Masker::mask($this->formatter->format($record));
    }

    public function formatBatch(array $records)
    {
        return Masker::mask($this->formatter->formatBatch($records));
    }
}
