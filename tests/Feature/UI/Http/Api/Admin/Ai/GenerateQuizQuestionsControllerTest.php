<?php
declare(strict_types=1);

namespace Tests\Feature\UI\Http\Api\Admin\Ai;

use App\Integration\Ai\Exception\AiClientException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    Config::set('app.url', 'https://lingvakit.test');
    Config::set('services.ms.ai', '/ms/ai');
    Config::set('services.ai.internal_token', 'test-ai-internal-token');
    Config::set('services.ai.timeout', 65);
});

it('returns 200 OK with flat topic and questions structure', function (): void {
    $admin = userWithRole('admin');

    $aiResponse = [
        'topic' => 'Экология и защита природы',
        'questions' => [
            [
                'question' => 'Выберите правильный перевод слова «окружающая среда»',
                'options' => [
                    ['id' => 'a', 'text' => '环境 (huánjìng) — окружающая среда'],
                    ['id' => 'b', 'text' => '天气 (tiānqì) — погода'],
                ],
                'correct_answer_id' => 'a',
                'explanation' => '环境 означает «окружающая среда».',
            ],
        ],
    ];

    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response($aiResponse, Response::HTTP_OK),
    ]);

    $response = $this->actingAs($admin)->postJson('/react/api/ai/generateQuizQuestions', [
        'theme' => 'Экология и защита природы',
        'level' => 'hsk_3',
        'role' => 'methodologist',
        'additionalInstructions' => 'Сделай акцент на лексике',
        'questionsQty' => 5,
        'questionOptionsQty' => 4,
    ]);

    $response
        ->assertOk()
        ->assertExactJson($aiResponse)
        ->assertJsonStructure([
            'topic',
            'questions' => [
                [
                    'question',
                    'options' => [
                        ['id', 'text'],
                    ],
                    'correct_answer_id',
                    'explanation',
                ],
            ],
        ]);
});

it('returns 422 on validation errors', function (array $override, string $expectedErrorField): void {
    $admin = userWithRole('admin');
    Http::fake();

    $payload = array_merge([
        'theme' => 'Приветствия',
        'level' => 'hsk_1',
        'role' => 'teacher',
        'additionalInstructions' => null,
        'questionsQty' => 5,
        'questionOptionsQty' => 4,
    ], $override);

    $this->actingAs($admin)
        ->postJson('/react/api/ai/generateQuizQuestions', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$expectedErrorField]);

    Http::assertNothingSent();
})->with([
    'invalid level' => [['level' => 'hsk_99'], 'level'],
    'invalid role' => [['role' => 'wizard'], 'role'],
    'questionsQty below min' => [['questionsQty' => 0], 'questionsQty'],
    'questionsQty above max' => [['questionsQty' => 11], 'questionsQty'],
    'questionOptionsQty below min' => [['questionOptionsQty' => 1], 'questionOptionsQty'],
    'questionOptionsQty above max' => [['questionOptionsQty' => 7], 'questionOptionsQty'],
]);

it('returns 502 with clean Russian message when AI MS fails', function (): void {
    $admin = userWithRole('admin');

    Http::fake([
        'https://lingvakit.test/ms/ai/api/v1/quiz/generateQuestions' => Http::response(
            [
                'code' => AiClientException::ERROR_GENERATION_FAILED,
                'message' => 'Failed to generate valid quiz questions from AI provider.',
            ],
            Response::HTTP_BAD_GATEWAY,
        ),
    ]);

    $this->actingAs($admin)
        ->postJson('/react/api/ai/generateQuizQuestions', [
            'theme' => 'Приветствия',
            'level' => 'hsk_1',
            'role' => 'student',
            'questionsQty' => 3,
            'questionOptionsQty' => 4,
        ])
        ->assertStatus(Response::HTTP_BAD_GATEWAY)
        ->assertExactJson([
            'code' => AiClientException::ERROR_GENERATION_FAILED,
            'message' => 'Не удалось сгенерировать вопросы. Попробуйте изменить инструкции или повторить запрос.',
        ]);
});

it('returns 504 with clean Russian message when AI MS times out', function (): void {
    $admin = userWithRole('admin');

    Http::fake(static function (): never {
        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    $this->actingAs($admin)
        ->postJson('/react/api/ai/generateQuizQuestions', [
            'theme' => 'Приветствия',
            'level' => 'hskk_1_2',
            'role' => 'methodologist',
            'questionsQty' => 5,
            'questionOptionsQty' => 4,
        ])
        ->assertStatus(Response::HTTP_GATEWAY_TIMEOUT)
        ->assertExactJson([
            'code' => AiClientException::ERROR_TIMEOUT,
            'message' => 'Превышено время ожидания ответа от ИИ. Попробуйте уменьшить количество вопросов и повторить запрос.',
        ]);
});
