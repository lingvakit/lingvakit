<?php
declare(strict_types=1);

namespace App\Application\Ai\Handlers;

use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;

interface GenerateQuizQuestionsHandlerInterface
{
    public function handle(GenerateQuizQuestionsRequestDto $dto): GeneratedQuizQuestionsDto;
}
