<?php
declare(strict_types=1);

namespace App\Integration\Ai\Mapper;

use App\Integration\Ai\Dto\Response\GeneratedOptionDto;
use App\Integration\Ai\Dto\Response\GeneratedQuestionDto;
use App\Integration\Ai\Dto\Response\GeneratedQuizQuestionsDto;

final class GeneratedQuizQuestionsMapper
{
    /**
     * @param array<string, mixed> $data
     */
    public static function fromResponseDataToDto(array $data): GeneratedQuizQuestionsDto
    {
        $questions = [];

        foreach ((array) ($data['questions'] ?? []) as $questionData) {
            if (!is_array($questionData)) {
                continue;
            }

            $options = [];
            foreach ((array) ($questionData['options'] ?? []) as $optionData) {
                if (!is_array($optionData)) {
                    continue;
                }

                $options[] = new GeneratedOptionDto(
                    id: (string) ($optionData['id'] ?? ''),
                    text: (string) ($optionData['text'] ?? ''),
                );
            }

            $questions[] = new GeneratedQuestionDto(
                question: (string) ($questionData['question'] ?? ''),
                options: $options,
                correctAnswerId: (string) ($questionData['correct_answer_id'] ?? ''),
                explanation: (string) ($questionData['explanation'] ?? ''),
            );
        }

        return new GeneratedQuizQuestionsDto(
            topic: (string) ($data['topic'] ?? ''),
            questions: $questions,
        );
    }
}
