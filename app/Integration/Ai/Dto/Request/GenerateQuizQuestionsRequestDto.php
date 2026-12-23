<?php
declare(strict_types=1);

namespace App\Integration\Ai\Dto\Request;

final readonly class GenerateQuizQuestionsRequestDto
{
    public function __construct(
        public string $theme,
        public string $level,
        public string $role,
        public ?string $additionalInstructions = null,
        public int $questionsQty = 5,
        public int $questionOptionsQty = 4,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function convertToArray(): array
    {
        return [
            'theme' => $this->theme,
            'level' => $this->level,
            'role' => $this->role,
            'additionalInstructions' => $this->additionalInstructions,
            'questionsQty' => $this->questionsQty,
            'questionOptionsQty' => $this->questionOptionsQty,
        ];
    }
}
