<?php
declare(strict_types=1);

namespace App\UI\Http\Api\Admin\Requests\Ai;

use App\Domain\Ai\Enum\AiPersonaRoleEnum;
use App\Domain\Ai\Enum\ChineseLevelEnum;
use App\Integration\Ai\Dto\Request\GenerateQuizQuestionsRequestDto;
use App\UI\Http\Api\Admin\Requests\AbstractFormRequest;
use Illuminate\Validation\Rule;

final class GenerateQuizQuestionsRequest extends AbstractFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'theme' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', Rule::enum(ChineseLevelEnum::class)],
            'role' => ['required', 'string', Rule::enum(AiPersonaRoleEnum::class)],
            'additionalInstructions' => ['nullable', 'string', 'max:2000'],
            'questionsQty' => ['required', 'integer', 'min:1', 'max:10'],
            'questionOptionsQty' => ['required', 'integer', 'min:2', 'max:6'],
        ];
    }

    public function dto(): GenerateQuizQuestionsRequestDto
    {
        /** @var array{
         *     theme: string,
         *     level: string,
         *     role: string,
         *     additionalInstructions?: string|null,
         *     questionsQty: int|numeric-string,
         *     questionOptionsQty: int|numeric-string
         * } $validated
         */
        $validated = $this->validated();

        return new GenerateQuizQuestionsRequestDto(
            theme: trim($validated['theme']),
            level: ChineseLevelEnum::from($validated['level'])->value,
            role: AiPersonaRoleEnum::from($validated['role'])->value,
            additionalInstructions: isset($validated['additionalInstructions'])
                ? trim($validated['additionalInstructions'])
                : null,
            questionsQty: (int) $validated['questionsQty'],
            questionOptionsQty: (int) $validated['questionOptionsQty'],
        );
    }
}
