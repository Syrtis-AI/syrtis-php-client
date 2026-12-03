<?php

declare(strict_types=1);

namespace SyrtisClient\Entity;

class Message extends \SyrtisClient\Entity\AbstractApiEntity
{
    final public const string ORIGIN_CARD = 'card';
    final public const string ORIGIN_CORE = 'core';
    final public const string ORIGIN_NODE = 'node';
    final public const string ORIGIN_USER = 'user';

    final public const string CONTENT_TYPE_ACTIONS = 'conversation/actions';
    final public const string CONTENT_TYPE_ARTIFACT = 'core/artifact';
    final public const string CONTENT_TYPE_CONVERSATION_MESSAGE = 'conversation/message';
    final public const string CONTENT_TYPE_DEBUG = 'core/debug';
    final public const string CONTENT_TYPE_DOWNLOAD = 'web/link';
    final public const string CONTENT_TYPE_ERROR = 'process/error';
    final public const string CONTENT_TYPE_FILE = 'content/file';
    final public const string CONTENT_TYPE_FORM = 'web/form';
    final public const string CONTENT_TYPE_HTTP_RESPONSE = 'http/response';
    final public const string CONTENT_TYPE_IMAGE = 'web/image';
    final public const string CONTENT_TYPE_INFO = 'web/info';
    final public const string CONTENT_TYPE_LIST = 'web/item_list';
    final public const string CONTENT_TYPE_NAVIGATE = 'core/navigate';
    final public const string CONTENT_TYPE_NAVIGATED = 'core/navigated';
    final public const string CONTENT_TYPE_PROGRESS = 'web/progress';
    final public const string CONTENT_TYPE_REFERENCE = 'core/reference';
    final public const string CONTENT_TYPE_SESSION_EXPIRE = 'core/session_expire';
    final public const string CONTENT_TYPE_SESSION_STATUS = 'core/session_status';
    final public const string CONTENT_TYPE_SUCCESS = 'web/success';
    final public const string CONTENT_TYPE_THOUGHT = 'conversation/thought';
    // The tools a model may call, given with a turn: a list of {name, description, parameters}.
    final public const string CONTENT_TYPE_TOOLS = 'ai/tools';
    final public const string CONTENT_TYPE_URL = 'web/link';
    final public const string CONTENT_TYPE_VIDEO = 'web/video';
    final public const string CONTENT_TYPE_WARNING = 'process/warning';
    // The types of a message's shape alone: a text, a value as JSON.
    final public const string CONTENT_TYPE_TEXT = 'content/text';
    final public const string CONTENT_TYPE_MARKDOWN = 'content/markdown';
    final public const string CONTENT_TYPE_HTML = 'content/html';
    final public const string CONTENT_TYPE_YAML = 'content/yaml';
    final public const string CONTENT_TYPE_JSON = 'content/json';
    final public const string CONTENT_TYPE_OBJECT = 'content/object';


    public function getContent(): ?string
    {
        $value = $this->retrieveValue('content');

        return is_string($value) ? $value : null;
    }

    public function getContentType(): ?string
    {
        $value = $this->retrieveValue('contentType');

        return is_string($value) ? $value : null;
    }

    public function getName(): ?string
    {
        $value = $this->retrieveValue('name');

        return is_string($value) ? $value : null;
    }

    public function getOrigin(): ?string
    {
        $value = $this->retrieveValue('origin');

        return is_string($value) ? $value : null;
    }

    /**
     * A "reply" is a conversational message produced by the scenario,
     * as opposed to user input or technical messages.
     */
    public function isReply(): bool
    {
        return $this->getOrigin() === self::ORIGIN_NODE
            && $this->getContentType() === self::CONTENT_TYPE_CONVERSATION_MESSAGE;
    }

    /**
     * A conversational message from any origin (user input included) —
     * what a chat history typically displays.
     */
    public function isConversation(): bool
    {
        return $this->getContentType() === self::CONTENT_TYPE_CONVERSATION_MESSAGE;
    }

    /**
     * The content as its type reads it: what the api read of it
     * (`formattedContent`) when it came with the message; the JSON it encodes
     * when it decodes, the text otherwise.
     */
    public function getParsedContent(): mixed
    {
        $formatted = $this->retrieveValue('formattedContent') ?? $this->retrieveMetadata('formattedContent');
        if ($formatted !== null) {
            return $formatted;
        }

        $content = $this->getContent();
        if (! is_string($content)) {
            return $content;
        }

        try {
            return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $content;
        }
    }
}
