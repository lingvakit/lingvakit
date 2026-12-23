<?php
declare(strict_types=1);

namespace App\Integration\Ai\Dto\Response;

final readonly class GeneratedQuizQuestionsDto
{
    /**
     * @param list<GeneratedQuestionDto> $questions
     */
    public function __construct(
        public string $topic,
        public array $questions,
    ) {
    }

    /**
     * @return array{
     *     topic: string,
     *     questions: list<array{
     *         question: string,
     *         options: list<array{id: string, text: string}>,
     *         correct_answer_id: string,
     *         explanation: string
     *     }>
     * }
     */
    public function toArray(): array
    {
        return [
            'topic' => $this->topic,
            'questions' => array_map(
                static fn (GeneratedQuestionDto $question): array => $question->toArray(),
                $this->questions,
            ),
        ];
    }
}
