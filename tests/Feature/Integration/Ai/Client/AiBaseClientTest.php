<?php
declare(strict_types=1);

namespace Tests\Feature\Integration\Ai\Client;

use App\Integration\Ai\Client\BaseClient;
use App\Integration\Ai\Exception\AiClientException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class TestAiBaseClient extends BaseClient
{
    public function postJson(string $uri, array $payload = []): mixed
    {
        $response = $this->send(
            fn () => $this->http()->post($uri, $payload),
        );

        return $this->handleResponse($response, static fn (array $data): array => $data);
    }
}

function makeAiBaseClient(): TestAiBaseClient
{
    return new TestAiBaseClient();
}

beforeEach(function (): void {
    Config::set('app.url', 'https://lingvakit.test');
    Config::set('services.ms.ai', '/ms/ai');
    Config::set('services.ai.internal_token', 'super-secret-ai-internal-token-64chars');
    Config::set('services.ai.timeout', 65);
});

it('sends X-Internal-Token header and does not send Authorization header', function (): void {
    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(['status' => 'ok'], Response::HTTP_OK),
    ]);

    $result = makeAiBaseClient()->postJson('/api/v1/quiz/generateQuestions', ['theme' => 'Test']);

    expect($result)->toBe(['status' => 'ok']);

    Http::assertSent(static function (Request $request): bool {
        return $request->url() === 'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions'
            && $request->hasHeader('X-Internal-Token', 'super-secret-ai-internal-token-64chars')
            && $request->hasHeader('Accept', 'application/json')
            && !$request->hasHeader('Authorization');
    });
});

it('throws AiClientException and logs error when internal token is missing', function (?string $invalidToken): void {
    Config::set('services.ai.internal_token', $invalidToken);

    Http::fake();

    Log::shouldReceive('error')
        ->once()
        ->with('AI MS internal token is not configured.');

    try {
        makeAiBaseClient()->postJson('/api/v1/quiz/generateQuestions');
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_INTERNAL_SERVER_ERROR)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_AUTH);
    }

    Http::assertNothingSent();
})->with([
    'null token' => [null],
    'empty string' => [''],
]);

it('throws AiClientException and logs error without leaking token on 401 response', function (): void {
    $secretToken = 'super-secret-ai-internal-token-64chars';
    Config::set('services.ai.internal_token', $secretToken);

    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            ['code' => 401, 'message' => 'Invalid or missing internal API token'],
            Response::HTTP_UNAUTHORIZED,
        ),
    ]);

    Log::shouldReceive('error')
        ->once()
        ->withArgs(static function (string $message, array $context) use ($secretToken): bool {
            $serializedContext = json_encode($context, JSON_THROW_ON_ERROR);

            return str_contains($message, '401 Unauthorized')
                && !str_contains($message, $secretToken)
                && !str_contains($serializedContext, $secretToken)
                && ($context['status'] ?? null) === Response::HTTP_UNAUTHORIZED;
        });

    try {
        makeAiBaseClient()->postJson('/api/v1/quiz/generateQuestions');
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_UNAUTHORIZED)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_AUTH);
    }
});

it('catches ConnectionException and throws 504 AiClientException with AI_TIMEOUT', function (): void {
    Http::fake(static function (): never {
        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    Log::shouldReceive('error')
        ->once()
        ->withArgs(static fn (string $message, array $context): bool => $message === 'AI MS connection error or timeout.'
            && str_contains((string) ($context['error'] ?? ''), 'cURL error 28'));

    try {
        makeAiBaseClient()->postJson('/api/v1/quiz/generateQuestions');
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_GATEWAY_TIMEOUT)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_TIMEOUT);
    }
});
