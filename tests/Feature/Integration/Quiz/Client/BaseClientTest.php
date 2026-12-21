<?php
declare(strict_types=1);

namespace Tests\Feature\Integration\Quiz\Client;

use App\Integration\Quiz\Client\BaseClient;
use App\Integration\Quiz\Exception\QuizClientException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class TestQuizClient extends BaseClient
{
    public function fetch(string $uri): mixed
    {
        $response = $this->http()->get($uri);

        return $this->handleResponse($response, static fn (mixed $data): mixed => $data);
    }
}

function makeQuizClient(): TestQuizClient
{
    return new TestQuizClient();
}

beforeEach(function (): void {
    Config::set('app.url', 'https://lingvakit.test');
    Config::set('services.ms.quiz', '/ms/quiz');
    Config::set('services.quiz.internal_token', 'super-secret-internal-token-64chars');
});

it('sends X-Internal-Token header and does not send Authorization header', function (): void {
    Http::fake([
        'https://lingvakit.test/ms/quiz/api/v1/quizzes' => Http::response(
            ['status' => 'ok'],
            Response::HTTP_OK
        ),
    ]);

    $result = makeQuizClient()->fetch('/api/v1/quizzes');

    expect($result)->toBe(['status' => 'ok']);

    Http::assertSent(static function (Request $request): bool {
        return $request->url() === 'https://lingvakit.test/ms/quiz/api/v1/quizzes'
            && $request->hasHeader('X-Internal-Token', 'super-secret-internal-token-64chars')
            && $request->hasHeader('Accept', 'application/json')
            && !$request->hasHeader('Authorization');
    });
});

it('throws QuizClientException and logs error when internal token is missing', function (?string $invalidToken): void {
    Config::set('services.quiz.internal_token', $invalidToken);

    Http::fake();

    Log::shouldReceive('error')
        ->once()
        ->with('Quiz MS internal token is not configured.');

    expect(fn () => makeQuizClient()->fetch('/api/v1/quizzes'))
        ->toThrow(
            QuizClientException::class,
            'Quiz MS internal token is not configured.',
            Response::HTTP_INTERNAL_SERVER_ERROR
        );

    Http::assertNothingSent();
})->with([
    'null token' => [null],
    'empty string' => [''],
]);

it('throws QuizClientException and logs error without leaking token on 401 response', function (): void {
    $secretToken = 'super-secret-internal-token-64chars';
    Config::set('services.quiz.internal_token', $secretToken);

    Http::fake([
        'https://lingvakit.test/ms/quiz/api/v1/quizzes' => Http::response(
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

    expect(fn () => makeQuizClient()->fetch('/api/v1/quizzes'))
        ->toThrow(
            QuizClientException::class,
            'Quiz MS authentication failed: invalid or missing internal API token.',
            Response::HTTP_UNAUTHORIZED,
        );
});
