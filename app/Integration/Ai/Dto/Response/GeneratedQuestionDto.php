<?php
declare(strict_types=1);

namespace App\Integration\Ai\Dto\Response;

final readonly class GeneratedQuestionDto
{
    /**
     * @param list<GeneratedOptionDto> $options
     */
    public function __construct(
        public string $question,
        public array $options,
        public string $correctAnswerId,
        public string $explanation,
    ) {
    }

    /**
     * @return array{
     *     question: string,
     *     options: list<array{id: string, text: string}>,
     *     correct_answer_id: string,
     *     explanation: string
     * }
     */
    public function toArray(): array
    {
        return [
            'question' => $this->question,
            'options' => array_map(
                static fn (GeneratedOptionDto $option): array => $option->toArray(),
                $this->options,
            ),
            'correct_answer_id' => $this->correctAnswerId,
            'explanation' => $this->explanation,
        ];
    }
}
