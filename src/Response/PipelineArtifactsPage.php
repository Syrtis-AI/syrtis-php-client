<?php

declare(strict_types=1);

namespace SyrtisClient\Response;

/**
 * A page of what a step keeps: its artifacts, in the order they were
 * written, and the cursor of the next page — none at the end.
 */
final class PipelineArtifactsPage
{
    /**
     * @param PipelineArtifact[] $items
     */
    public function __construct(
        private readonly array $items,
        private readonly ?string $next,
    ) {
    }

    /** @return PipelineArtifact[] */
    public function getItems(): array
    {
        return $this->items;
    }

    /** The cursor to ask the next page with (`after`); null at the end. */
    public function getNext(): ?string
    {
        return $this->next;
    }
}
