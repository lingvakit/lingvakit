<?php
declare(strict_types=1);

namespace App\Integration\Ai\Client;

use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;
use App\Integration\Ai\Mapper\GeneratedQuizQuestionsMapper;

final class AiClient extends BaseClient implements AiServiceInterface
{
    private const string GENERATE_QUIZ_QUESTIONS_PATH = '/api/v1/quiz/generateQuestions';

    public function generateQuizQuestions(GenerateQuizQuestionsRequestDto $dto): GeneratedQuizQuestionsDto
    {
        $response = $this->send(
            fn () => $this->http()->post(self::GENERATE_QUIZ_QUESTIONS_PATH, $dto->convertToArray()),
        );

        return $this->handleResponse(
            $response,
            static fn (array $data): GeneratedQuizQuestionsDto => GeneratedQuizQuestionsMapper::fromResponseDataToDto($data),
        );
    }
}
