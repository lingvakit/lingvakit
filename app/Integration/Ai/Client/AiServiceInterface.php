<?php
declare(strict_types=1);

namespace App\Integration\Ai\Client;

use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;

interface AiServiceInterface
{
    public function generateQuizQuestions(GenerateQuizQuestionsRequestDto $dto): GeneratedQuizQuestionsDto;
}
