<?php

declare(strict_types=1);

namespace SyrtisClient\Response;

/**
 * What a step of a pipeline keeps, one element (pipeline/{lineage}/steps/
 * {step}/artifacts): its key — the one it was brought under, kept by what is
 * made of it —, its content type and its value. A file heavier than a value,
 * or one out of reach, is not readable: no value then.
 */
final class PipelineArtifact
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        private readonly string $id,
        private readonly string $key,
        private readonly string $type,
        private readonly mixed $value,
        private readonly bool $readable,
        private readonly ?array $metadata,
    ) {
    }

    /** @param array<string, mixed> $item An artifact, as the api gives it. */
    public static function fromPayload(array $item): self
    {
        return new self(
            id: (string) ($item['id'] ?? ''),
            key: (string) ($item['key'] ?? ''),
            type: (string) ($item['type'] ?? ''),
            value: $item['value'] ?? null,
            readable: (bool) ($item['readable'] ?? false),
            metadata: is_array($item['metadata'] ?? null) ? $item['metadata'] : null,
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function isReadable(): bool
    {
        return $this->readable;
    }

    /** @return array<string, mixed>|null */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }
}
