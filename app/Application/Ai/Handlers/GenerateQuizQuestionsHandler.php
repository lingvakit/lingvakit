<?php
declare(strict_types=1);

namespace App\Application\Ai\Handlers;

use App\Integration\Ai\Client\AiServiceInterface;
use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;

final readonly class GenerateQuizQuestionsHandler implements GenerateQuizQuestionsHandlerInterface
{
    public function __construct(
        private AiServiceInterface $aiService,
    ) {
    }

    public function handle(GenerateQuizQuestionsRequestDto $dto): GeneratedQuizQuestionsDto
    {
        return $this->aiService->generateQuizQuestions($dto);
    }
}
