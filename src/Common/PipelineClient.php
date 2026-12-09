<?php

declare(strict_types=1);

namespace SyrtisClient\Common;

use SyrtisClient\Exception\PipelineRunException;
use SyrtisClient\Response\PipelineArtifact;
use SyrtisClient\Response\PipelineArtifactsPage;
use SyrtisClient\Response\PipelineRun;
use Wexample\PhpApi\Const\HttpMethod;
use Wexample\PhpApiEntity\Helper\ApiEnvelopeHelper;

/**
 * Contents sent to a pipeline, what it makes of them read back
 * (pipeline/ in the 2026 api): a run asked of a pipeline — named by its
 * lineage, its last published version —, brought elements, in its shared
 * state or one named (`named:<name>`); the run followed until it settles;
 * what a step keeps read, page by page.
 *
 * An element is sent as `{type, data, key?, port?}`: its content type, its
 * value, the key that ties what is made of it back to it, and the input
 * port of the pipeline's first column it goes to (`<step>.<type>`).
 *
 * @example
 * $results = $client->pipelines()->process(
 *     lineage: '…',
 *     elements: [['type' => 'content/json', 'key' => 'debate-1', 'port' => 'debates.content/json', 'data' => [...]]],
 *     step: 'turns',
 * );
 */
class PipelineClient
{
    /** How long a run is waited for, by default, and how often it is asked after. */
    public const int WAIT_TIMEOUT_SECONDS = 1800;
    public const int WAIT_INTERVAL_SECONDS = 5;

    /** How many artifacts a page holds at most (the api's bound). */
    public const int ARTIFACTS_PAGE_MAX = 1000;

    public function __construct(
        private readonly SyrtisClient $client,
    ) {
    }

    /**
     * A run asked: the elements brought, in the state said — the shared one
     * by default —; `refresh`, everything computed again, what is unchanged
     * too. Given back as it starts: follow it with waitRun().
     *
     * @param array<int, array{type: string, data?: mixed, key?: string, port?: string}> $elements
     */
    public function run(string $lineage, array $elements = [], ?string $scope = null, bool $refresh = false): PipelineRun
    {
        $payload = ['elements' => array_map(self::element(...), array_values($elements))];
        if (null !== $scope) {
            $payload['scope'] = $scope;
        }
        if ($refresh) {
            $payload['refresh'] = true;
        }

        return PipelineRun::fromPayload($this->request(HttpMethod::POST, rawurlencode($lineage).'/run', ['json' => $payload]));
    }

    /** A run as it now stands. */
    public function fetchRun(string $runId): PipelineRun
    {
        return PipelineRun::fromPayload($this->request(HttpMethod::GET, 'run/'.rawurlencode($runId)));
    }

    /**
     * A run waited for until it settles — complete, or failed —, asked
     * again every `interval` seconds; not settled in `timeout` seconds, a
     * PipelineRunException.
     */
    public function waitRun(string $runId, int $timeout = self::WAIT_TIMEOUT_SECONDS, int $interval = self::WAIT_INTERVAL_SECONDS): PipelineRun
    {
        $until = time() + $timeout;

        while (true) {
            $run = $this->fetchRun($runId);
            if ($run->isSettled()) {
                return $run;
            }
            if (time() >= $until) {
                throw new PipelineRunException(sprintf('The run %s did not settle in %d seconds.', $runId, $timeout), $run);
            }
            sleep(max(1, $interval));
        }
    }

    /**
     * A page of what a step keeps, in the state said: after the cursor a
     * page gave back (`after`), `length` of them at most.
     */
    public function fetchArtifacts(string $lineage, string $step, ?string $scope = null, ?string $after = null, ?int $length = null): PipelineArtifactsPage
    {
        $query = array_filter(['scope' => $scope, 'after' => $after, 'length' => $length], static fn (mixed $value): bool => null !== $value);
        $payload = $this->request(HttpMethod::GET, rawurlencode($lineage).'/steps/'.rawurlencode($step).'/artifacts', ['query' => $query]);

        return new PipelineArtifactsPage(
            items: array_map(PipelineArtifact::fromPayload(...), array_values(is_array($payload['items'] ?? null) ? $payload['items'] : [])),
            next: isset($payload['next']) ? (string) $payload['next'] : null,
        );
    }

    /**
     * Contents sent, what the pipeline made of them read back: a run asked,
     * waited for, then what the step said keeps of the keys sent — every
     * page of it. Elements sent without keys: all the step keeps. A run
     * ended in error, or not settled in time, a PipelineRunException.
     *
     * @param array<int, array{type: string, data?: mixed, key?: string, port?: string}> $elements
     *
     * @return PipelineArtifact[]
     */
    public function process(
        string $lineage,
        array $elements,
        string $step,
        ?string $scope = null,
        bool $refresh = false,
        int $timeout = self::WAIT_TIMEOUT_SECONDS,
        int $interval = self::WAIT_INTERVAL_SECONDS,
    ): array {
        $run = $this->waitRun($this->run($lineage, $elements, $scope, $refresh)->getId(), $timeout, $interval);
        if ($run->isError()) {
            throw new PipelineRunException(sprintf('The run %s failed: %s', $run->getId(), $run->getError() ?? 'no error said'), $run);
        }

        $keys = array_values(array_filter(array_map(static fn (array $element): ?string => isset($element['key']) ? (string) $element['key'] : null, $elements)));
        $found = [];
        $after = null;
        do {
            $page = $this->fetchArtifacts($lineage, $step, $scope, $after, self::ARTIFACTS_PAGE_MAX);
            foreach ($page->getItems() as $artifact) {
                if ([] === $keys || in_array($artifact->getKey(), $keys, true)) {
                    $found[] = $artifact;
                }
            }
            $after = $page->getNext();
        } while (null !== $after);

        return $found;
    }

    /**
     * An element as the api takes it: its type, its value, its key and its
     * port — nothing else.
     *
     * @param array<string, mixed> $element
     *
     * @return array<string, mixed>
     */
    private static function element(array $element): array
    {
        return array_filter([
            'type' => $element['type'] ?? null,
            'data' => $element['data'] ?? null,
            'key' => isset($element['key']) ? (string) $element['key'] : null,
            'port' => isset($element['port']) ? (string) $element['port'] : null,
        ], static fn (mixed $value): bool => null !== $value);
    }

    /** @return array<string, mixed> The envelope's data. */
    private function request(string $method, string $path, array $options = []): array
    {
        $data = ApiEnvelopeHelper::unwrap($this->client->requestJson($method, 'pipeline/'.$path, $options));

        return is_array($data) ? $data : [];
    }
}
