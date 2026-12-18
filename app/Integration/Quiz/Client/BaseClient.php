<?php

declare(strict_types=1);

namespace App\Integration\Quiz\Client;

use App\Integration\Quiz\Exception\QuizClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

abstract class BaseClient
{
    private const string INTERNAL_TOKEN_HEADER = 'X-Internal-Token';
    private const int DEFAULT_TIMEOUT_SECONDS = 10;
    private const int CONNECT_TIMEOUT_SECONDS = 3;

    protected function http(): PendingRequest
    {
        $token = config('services.quiz.internal_token');

        if (!is_string($token) || $token === '') {
            Log::error('Quiz MS internal token is not configured.');

            throw new QuizClientException(
                'Quiz MS internal token is not configured.',
                HttpResponse::HTTP_INTERNAL_SERVER_ERROR,
            );
        }

        return Http::withoutVerifying()
            ->baseUrl($this->getMsUrl())
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout(self::DEFAULT_TIMEOUT_SECONDS)
            ->withHeader(self::INTERNAL_TOKEN_HEADER, $token);
    }

    /**
     * @template T
     * @param callable(mixed): T $mapper
     * @return T
     */
    protected function handleResponse(Response $response, callable $mapper): mixed
    {
        if ($response->status() === HttpResponse::HTTP_UNAUTHORIZED) {
            Log::error('Quiz MS authentication failed (401 Unauthorized). Check QUIZ_MS_INTERNAL_TOKEN.', [
                'status' => $response->status(),
                'url' => (string) $response->effectiveUri(),
                'response_body' => $response->body(),
            ]);

            throw new QuizClientException(
                'Quiz MS authentication failed: invalid or missing internal API token.',
                HttpResponse::HTTP_UNAUTHORIZED,
            );
        }

        if (!$response->successful()) {
            Log::warning('Quiz MS request failed.', [
                'status' => $response->status(),
                'url' => (string) $response->effectiveUri(),
                'response_body' => $response->body(),
            ]);

            throw new QuizClientException(
                $response->body(),
                $response->status(),
            );
        }

        return $mapper($response->json());
    }

    protected function getMsUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim((string) config('services.ms.quiz'), '/');
    }
}
