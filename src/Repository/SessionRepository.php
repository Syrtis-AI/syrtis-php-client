<?php

declare(strict_types=1);

namespace SyrtisClient\Repository;

use SyrtisClient\Common\SyrtisClient;
use SyrtisClient\Entity\Message;
use SyrtisClient\Entity\Session;
use SyrtisClient\Response\SessionHistory;
use SyrtisClient\Response\SessionSubscribeInfo;
use Wexample\PhpApi\Const\HttpMethod;
use Wexample\PhpApiEntity\Common\AbstractApiRepository;
use Wexample\PhpApiEntity\Exceptions\ApiEnvelopeException;

class SessionRepository extends AbstractApiRepository
{
    public static function getEntityType(): string
    {
        return Session::class;
    }

    /**
     * Creates a new session on the given scenario and returns it hydrated
     * (its id is then used for sendMessage/fetchHistory).
     * Input validation is the API's job — payload is sent as-is.
     */
    public function createSession(
        string $scenarioId,
        ?string $title = null,
    ): Session {
        $payload = ['scenarioId' => $scenarioId];
        if ($title !== null) {
            $payload['title'] = $title;
        }

        $response = $this->post('create', $payload);

        /** @var Session $session */
        $session = $this->hydrateFromApiItem($this->extractPayload($response));

        return $session;
    }

    /**
     * Sends one or several messages in a single POST — they all belong to
     * the same scenario request (one conversation turn). $content is a
     * shortcut for a first conversation/text message; $messages carries
     * the others (or all of them), each as an array accepting content,
     * name, contentType, stamps and metadata.
     *
     * When $sync is true, the API holds the HTTP response until the whole
     * scenario processing is done, so the returned messages include the
     * full reply.
     *
     * @param array<int, array<string, mixed>> $messages
     * @param array<int, \SplFileInfo|resource|string|array{contents: mixed, filename?: string}> $files
     * @param array<string, string[]> $fileStamps Keyed by file name.
     *
     * @return Message[]
     */
    public function sendMessage(
        string $sessionId,
        ?string $content = null,
        array $messages = [],
        array $files = [],
        array $fileStamps = [],
        ?string $parentRequestId = null,
        ?string $timeZone = null,
        bool $sync = false,
    ): array {
        $messagePayloads = [];

        $trimmedContent = is_string($content) ? trim($content) : '';
        if ($trimmedContent !== '') {
            $messagePayloads[] = $this->buildMessagePayload(['content' => $trimmedContent]);
        }

        foreach ($messages as $message) {
            $messagePayloads[] = $this->buildMessagePayload($message);
        }

        $response = $this->client->requestFormDataFromJson(
            $this->buildPath('continue/' . rawurlencode($sessionId) . ($sync ? '/sync' : '')),
            [
                'messages' => $messagePayloads,
                'fileStamps' => $fileStamps === [] ? new \stdClass() : $fileStamps,
                // The 2025 api names the request answered by its old name.
                ($this->isApi2025() ? 'parentRequestSecureId' : 'parentRequestId') => $parentRequestId,
                'timeZone' => $timeZone ?? date_default_timezone_get(),
            ],
            $files
        );

        return $this->hydrateMessages($response);
    }

    public function fetchHistory(
        string $sessionId,
        int $page = 0,
        ?int $length = 50,
        ?string $lastRequestId = null,
        ?string $orderBy = null,
        ?string $orderDirection = null,
    ): SessionHistory {
        $query = ['page' => $page];

        if ($length !== null) {
            $query['length'] = $length;
        }

        if ($lastRequestId !== null) {
            // The 2025 api names it by its old name.
            $query[$this->isApi2025() ? 'lastRequestSecureId' : 'lastRequestId'] = $lastRequestId;
        }

        if ($orderBy !== null) {
            $query['orderBy'] = $orderBy;
        }

        if ($orderDirection !== null) {
            $query['orderDirection'] = $orderDirection;
        }

        $response = $this->client->requestJson(
            HttpMethod::GET,
            $this->buildPath('history/' . rawurlencode($sessionId)),
            ['query' => $query]
        );

        $payload = $this->extractPayload($response);

        $hasMore = $payload['pagination']['hasMore'] ?? null;

        return new SessionHistory(
            messages: $this->getMessageRepository()->hydrateFromApiCollection(
                $this->extractItems($payload)
            ),
            hasMore: is_bool($hasMore) ? $hasMore : null,
        );
    }

    /**
     * Stops what the session has under way: its requests not done yet are
     * cancelled, no step more runs. How many were.
     */
    public function stopSession(string $sessionId): int
    {
        $response = $this->post('stop/' . rawurlencode($sessionId), []);

        return (int) ($this->extractPayload($response)['stopped'] ?? 0);
    }

    /**
     * Fetches a scoped, short-lived Mercure subscriber JWT for this session,
     * typically served to a frontend consuming live updates. Topics include
     * the versioned one ({apiVersion}/entity/session/event/{id}) —
     * the 2026 payload format frontends should listen to.
     */
    public function fetchSubscribeInfo(string $sessionId): SessionSubscribeInfo
    {
        $response = $this->client->requestJson(
            HttpMethod::GET,
            $this->buildPath('subscribe-info/' . rawurlencode($sessionId))
        );

        $payload = $this->extractPayload($response);

        $hubUrl = $payload['hubUrl'] ?? null;
        $jwt = $payload['jwt'] ?? null;
        $topics = $payload['topics'] ?? null;
        $expiresAt = $payload['expiresAt'] ?? null;

        $topicsAreValid = is_array($topics) && $topics !== [];
        if ($topicsAreValid) {
            foreach ($topics as $topic) {
                if (! is_string($topic) || $topic === '') {
                    $topicsAreValid = false;

                    break;
                }
            }
        }

        if (! is_string($hubUrl) || ! is_string($jwt) || ! $topicsAreValid || ! is_string($expiresAt)) {
            throw new ApiEnvelopeException(
                message: 'Invalid subscribe-info payload: expected {hubUrl, jwt, topics[], expiresAt}.',
                envelope: $response,
            );
        }

        return new SessionSubscribeInfo(
            hubUrl: $hubUrl,
            jwt: $jwt,
            topics: array_values($topics),
            expiresAt: $expiresAt,
        );
    }

    /**
     * @param array<string, mixed> $message
     * @return array<string, mixed>
     */
    protected function buildMessagePayload(array $message): array
    {
        return [
            'content' => $message['content'] ?? null,
            'contentType' => $message['contentType'] ?? Message::CONTENT_TYPE_CONVERSATION_MESSAGE,
            'stamps' => $message['stamps'] ?? [],
            'metadata' => $message['metadata'] ?? null,
            'name' => $message['name'] ?? null,
        ];
    }

    /**
     * @return Message[]
     */
    protected function hydrateMessages(array $response): array
    {
        $payload = $this->extractPayload($response);

        if (! is_array($payload['messages'] ?? null)) {
            throw new ApiEnvelopeException(
                message: 'Invalid API payload: missing "messages" array.',
                envelope: $response,
            );
        }

        return $this->getMessageRepository()->hydrateFromApiCollection($payload['messages']);
    }

    protected function getMessageRepository(): MessageRepository
    {
        /** @var MessageRepository $repository */
        $repository = $this->client->getRepository(Message::class);

        return $repository;
    }

    /** Whether the client speaks the 2025 api: the one naming ids `…SecureId`. */
    private function isApi2025(): bool
    {
        return $this->client instanceof SyrtisClient && SyrtisClient::API_VERSION_2025_3 === $this->client->getApiVersion();
    }
}
