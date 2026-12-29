<?php
// The exception for an API answer other than 200.

declare(strict_types=1);

namespace Matheel;

/** An API answer other than 200: carries the HTTP status (0 for a network failure), the parsed body and the error code. */
class MatheelError extends \RuntimeException
{
    /** @var int */
    public $status;
    /** @var mixed */
    public $body;
    /** @var string */
    public $errorCode;
    /** @var int|null */
    public $retryAfter;
    /** @var string|null The request field the API named (body.error.field). */
    public $field;

    /** Builds the error from the HTTP status, the parsed response body and the Retry-After seconds. @param mixed $body */
    public function __construct(int $status, $body, ?int $retryAfter = null)
    {
        $this->status = $status;
        $this->body = $body;
        $this->retryAfter = $retryAfter;
        $this->errorCode = self::codeOf($status, $body);
        $error = is_array($body) && is_array($body['error'] ?? null) ? $body['error'] : (is_array($body) ? $body : []);
        $this->field = is_string($error['field'] ?? null) ? $error['field'] : null;
        $message = $error['message'] ?? $error['detail'] ?? null;
        $text = is_string($message) && $message !== '' ? ": $message" : '';
        $fields = [];
        foreach (is_array($error['fields'] ?? null) ? $error['fields'] : [] as $f) {
            $fields[] = is_array($f) ? ($f['field'] ?? '') : $f;
        }
        if ($this->field !== null || $fields) {
            $text .= $this->field !== null ? " (field: {$this->field})" : ' (fields: ' . implode(', ', $fields) . ')';
        }
        parent::__construct("Matheel {$status} {$this->errorCode}{$text}", $status);
    }

    /** The error code: `error` (a string or `{code}`), else `zatca_rejected` when ZATCA's `errors` are present. @param mixed $body */
    public static function codeOf(int $status, $body): string
    {
        $error = is_array($body) ? ($body['error'] ?? null) : null;
        if (is_string($error)) {
            return $error;
        }
        if (is_array($error) && isset($error['code']) && is_string($error['code'])) {
            return $error['code'];
        }
        if (is_array($body) && !empty($body['errors'])) {
            return 'zatca_rejected';
        }
        return 'http_' . $status;
    }
}
