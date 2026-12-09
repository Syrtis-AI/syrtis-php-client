<?php

declare(strict_types=1);

namespace SyrtisClient\Exception;

use SyrtisClient\Response\PipelineRun;

/**
 * A run of a pipeline that gave nothing to read: ended in error, or not
 * settled in the time it was waited for. The run as it last stood, with it.
 */
final class PipelineRunException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly PipelineRun $run,
    ) {
        parent::__construct($message);
    }

    public function getRun(): PipelineRun
    {
        return $this->run;
    }
}
