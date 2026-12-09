<?php

declare(strict_types=1);

namespace SyrtisClient\Response;

/**
 * A run of a pipeline as the api gives it (pipeline/{lineage}/run,
 * pipeline/run/{id}): its status — asked, pending, processing, complete,
 * error —, whether it is settled — nothing more to come of it —, the state
 * it computed in, its report step by step, and its error when it failed.
 */
final class PipelineRun
{
    public const string STATUS_COMPLETE = 'complete';
    public const string STATUS_ERROR = 'error';

    /**
     * @param array<string, mixed>|null $report
     */
    public function __construct(
        private readonly string $id,
        private readonly string $status,
        private readonly bool $settled,
        private readonly ?string $scope,
        private readonly ?array $report,
        private readonly ?string $error,
    ) {
    }

    /** @param array<string, mixed> $payload The run, as the api normalizes it. */
    public static function fromPayload(array $payload): self
    {
        $run = is_array($payload['entity'] ?? null) ? $payload['entity'] : $payload;

        return new self(
            id: (string) ($run['id'] ?? ''),
            status: (string) ($run['status'] ?? ''),
            settled: (bool) ($run['settled'] ?? false),
            scope: isset($run['scope']) ? (string) $run['scope'] : null,
            report: is_array($run['report'] ?? null) ? $run['report'] : null,
            error: isset($run['error']) && '' !== $run['error'] ? (string) $run['error'] : null,
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSettled(): bool
    {
        return $this->settled;
    }

    public function isComplete(): bool
    {
        return self::STATUS_COMPLETE === $this->status;
    }

    public function isError(): bool
    {
        return self::STATUS_ERROR === $this->status;
    }

    public function getScope(): ?string
    {
        return $this->scope;
    }

    /** @return array<string, mixed>|null */
    public function getReport(): ?array
    {
        return $this->report;
    }

    public function getError(): ?string
    {
        return $this->error;
    }
}
