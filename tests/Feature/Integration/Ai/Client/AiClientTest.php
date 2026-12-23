<?php
declare(strict_types=1);

namespace Tests\Feature\Integration\Ai\Client;

use App\Integration\Ai\Client\AiClient;
use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;
use App\Integration\Ai\Exception\AiClientException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

function makeAiClient(): AiClient
{
    return new AiClient();
}

function makeGenerateQuizRequestDto(): GenerateQuizQuestionsRequestDto
{
    return new GenerateQuizQuestionsRequestDto(
        theme: 'Приветствия',
        level: 'hsk_1',
        role: 'methodologist',
        additionalInstructions: 'Сделай акцент на базовых фразах',
        questionsQty: 2,
        questionOptionsQty: 2,
    );
}

beforeEach(function (): void {
    Config::set('app.url', 'https://lingvakit.test');
    Config::set('services.ms.ai', '/ms/ai');
    Config::set('services.ai.internal_token', 'super-secret-ai-internal-token-64chars');
    Config::set('services.ai.timeout', 65);
});

it('sends request with X-Internal-Token and maps response to GeneratedQuizQuestionsDto', function (): void {
    $expectedPayload = [
        'topic' => 'Приветствия',
        'questions' => [
            [
                'question' => 'Как сказать «привет»?',
                'options' => [
                    ['id' => 'a', 'text' => '你好 (nǐ hǎo) — привет'],
                    ['id' => 'b', 'text' => '谢谢 (xièxie) — спасибо'],
                ],
                'correct_answer_id' => 'a',
                'explanation' => '你好 — базовое приветствие.',
            ],
        ],
    ];

    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            $expectedPayload,
            Response::HTTP_OK,
        ),
    ]);

    $result = makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());

    expect($result)->toBeInstanceOf(GeneratedQuizQuestionsDto::class)
        ->and($result->topic)->toBe('Приветствия')
        ->and($result->questions)->toHaveCount(1)
        ->and($result->questions[0]->correctAnswerId)->toBe('a')
        ->and($result->questions[0]->options)->toHaveCount(2)
        ->and($result->toArray())->toBe($expectedPayload);

    Http::assertSent(static function (Request $request): bool {
        return $request->method() === 'POST'
            && $request->url() === 'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions'
            && $request->hasHeader('X-Internal-Token', 'super-secret-ai-internal-token-64chars')
            && $request->hasHeader('Accept', 'application/json')
            && !$request->hasHeader('Authorization')
            && $request->data() === [
                'theme' => 'Приветствия',
                'level' => 'hsk_1',
                'role' => 'methodologist',
                'additionalInstructions' => 'Сделай акцент на базовых фразах',
                'questionsQty' => 2,
                'questionOptionsQty' => 2,
            ];
    });
});

it('throws AiClientException and logs error when internal token is missing', function (?string $invalidToken): void {
    Config::set('services.ai.internal_token', $invalidToken);

    Http::fake();

    Log::shouldReceive('error')
        ->once()
        ->with('AI MS internal token is not configured.');

    try {
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_INTERNAL_SERVER_ERROR)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_AUTH)
            ->and($e->getMessage())->toBe('AI MS internal token is not configured.');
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
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_UNAUTHORIZED)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_AUTH)
            ->and($e->getMessage())->toBe('AI MS authentication failed: invalid or missing internal API token.');
    }
});

it('parses JSON error code and message on 502 response', function (): void {
    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            [
                'code' => AiClientException::ERROR_GENERATION_FAILED,
                'message' => 'Failed to generate valid quiz questions from AI provider.',
            ],
            Response::HTTP_BAD_GATEWAY,
        ),
    ]);

    Log::shouldReceive('warning')
        ->once()
        ->withArgs(static fn (string $message, array $context): bool => $message === 'AI MS request failed.'
            && ($context['status'] ?? null) === Response::HTTP_BAD_GATEWAY
            && ($context['error_code'] ?? null) === AiClientException::ERROR_GENERATION_FAILED);

    try {
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_BAD_GATEWAY)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_GENERATION_FAILED)
            ->and($e->getMessage())->toBe('Failed to generate valid quiz questions from AI provider.');
    }
});

it('falls back to AI_GENERATION_FAILED on 5xx non-JSON response', function (): void {
    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            'Bad Gateway',
            Response::HTTP_INTERNAL_SERVER_ERROR,
            ['Content-Type' => 'text/plain'],
        ),
    ]);

    Log::shouldReceive('warning')->once();

    try {
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_INTERNAL_SERVER_ERROR)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_GENERATION_FAILED)
            ->and($e->getMessage())->toBe('Bad Gateway');
    }
});

it('catches ConnectionException and throws 504 AiClientException with AI_TIMEOUT', function (): void {
    Http::fake(static function (): never {
        throw new ConnectionException('cURL error 28: Operation timed out after 65001 milliseconds');
    });

    Log::shouldReceive('error')
        ->once()
        ->withArgs(static fn (string $message, array $context): bool => $message === 'AI MS connection error or timeout.'
            && str_contains((string) ($context['error'] ?? ''), 'cURL error 28'));

    try {
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_GATEWAY_TIMEOUT)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_TIMEOUT)
            ->and($e->getMessage())->toBe('AI MS request timed out or connection failed.');
    }
});

it('throws 502 AiClientException when 200 response body is not valid JSON', function (): void {
    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            '<html>unexpected html</html>',
            Response::HTTP_OK,
            ['Content-Type' => 'text/html'],
        ),
    ]);

    Log::shouldReceive('error')
        ->once()
        ->withArgs(static fn (string $message): bool => $message === 'AI MS returned non-JSON or malformed response.');

    try {
        makeAiClient()->generateQuizQuestions(makeGenerateQuizRequestDto());
        $this->fail('Expected AiClientException was not thrown.');
    } catch (AiClientException $e) {
        expect($e->getStatusCode())->toBe(Response::HTTP_BAD_GATEWAY)
            ->and($e->errorCode)->toBe(AiClientException::ERROR_GENERATION_FAILED);
    }
});
