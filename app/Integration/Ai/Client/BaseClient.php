<?php
declare(strict_types=1);

namespace App\Integration\Ai\Client;

use App\Integration\Ai\Exception\AiClientException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

abstract class BaseClient
{
    private const string INTERNAL_TOKEN_HEADER = 'X-Internal-Token';
    private const int CONNECT_TIMEOUT_SECONDS = 5;
    private const int DEFAULT_TIMEOUT_SECONDS = 65;

    protected function http(): PendingRequest
    {
        $token = config('services.ai.internal_token');

        if (!is_string($token) || $token === '') {
            Log::error('AI MS internal token is not configured.');

            throw new AiClientException(
                message: 'AI MS internal token is not configured.',
                statusCode: HttpResponse::HTTP_INTERNAL_SERVER_ERROR,
                errorCode: AiClientException::ERROR_AUTH,
            );
        }

        $timeout = (int) config('services.ai.timeout', self::DEFAULT_TIMEOUT_SECONDS);

        return Http::withoutVerifying()
            ->baseUrl($this->getMsUrl())
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout($timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT_SECONDS)
            ->withHeader(self::INTERNAL_TOKEN_HEADER, $token);
    }

    /**
     * @param callable(): Response $request
     */
    protected function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            Log::error('AI MS connection error or timeout.', [
                'error' => $e->getMessage(),
                'base_url' => $this->getMsUrl(),
            ]);

            throw new AiClientException(
                message: 'AI MS request timed out or connection failed.',
                statusCode: HttpResponse::HTTP_GATEWAY_TIMEOUT,
                errorCode: AiClientException::ERROR_TIMEOUT,
                previous: $e,
            );
        }
    }

    /**
     * @template T
     * @param callable(array<string, mixed>): T $mapper
     * @return T
     */
    protected function handleResponse(Response $response, callable $mapper): mixed
    {
        if ($response->status() === HttpResponse::HTTP_UNAUTHORIZED) {
            Log::error('AI MS authentication failed (401 Unauthorized). Check AI_MS_INTERNAL_TOKEN.', [
                'status' => $response->status(),
                'url' => (string) $response->effectiveUri(),
                'response_body' => $response->body(),
            ]);

            throw new AiClientException(
                message: 'AI MS authentication failed: invalid or missing internal API token.',
                statusCode: HttpResponse::HTTP_UNAUTHORIZED,
                errorCode: AiClientException::ERROR_AUTH,
            );
        }

        if (!$response->successful()) {
            $decoded = $response->json();
            $parsedCode = is_array($decoded) && is_string($decoded['code'] ?? null)
                ? $decoded['code']
                : ($response->status() >= HttpResponse::HTTP_INTERNAL_SERVER_ERROR
                    ? AiClientException::ERROR_GENERATION_FAILED
                    : null);
            $parsedMessage = is_array($decoded) && is_string($decoded['message'] ?? null)
                ? $decoded['message']
                : $response->body();

            Log::warning('AI MS request failed.', [
                'status' => $response->status(),
                'url' => (string) $response->effectiveUri(),
                'error_code' => $parsedCode,
                'response_body' => $response->body(),
            ]);

            throw new AiClientException(
                message: $parsedMessage !== '' ? $parsedMessage : 'AI MS request failed.',
                statusCode: $response->status(),
                errorCode: $parsedCode,
            );
        }

        $data = $response->json();
        if (!is_array($data)) {
            Log::error('AI MS returned non-JSON or malformed response.', [
                'status' => $response->status(),
                'url' => (string) $response->effectiveUri(),
                'response_body' => $response->body(),
            ]);

            throw new AiClientException(
                message: 'AI MS returned malformed JSON response.',
                statusCode: HttpResponse::HTTP_BAD_GATEWAY,
                errorCode: AiClientException::ERROR_GENERATION_FAILED,
            );
        }

        return $mapper($data);
    }

    protected function getMsUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim((string) config('services.ms.ai'), '/');
    }
}
