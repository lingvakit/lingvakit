<?php
declare(strict_types=1);

namespace App\Integration\Ai\Exception;

use RuntimeException;
use Throwable;

final class AiClientException extends RuntimeException
{
    public const string ERROR_GENERATION_FAILED = 'AI_GENERATION_FAILED';
    public const string ERROR_TIMEOUT = 'AI_TIMEOUT';
    public const string ERROR_AUTH = 'AI_AUTH_ERROR';

    public function __construct(
        string $message,
        int $statusCode = 502,
        public readonly ?string $errorCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}
