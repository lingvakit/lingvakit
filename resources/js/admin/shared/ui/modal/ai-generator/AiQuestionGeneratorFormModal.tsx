import BaseModal from "../BaseModal";
import { FormEvent, useEffect } from "react";
import { InputTextField } from "../../form/InputTextField";
import { InputNumberField } from "../../form/InputNumberField";
import { TextareaField } from "../../form/TextareaField";
import { FieldLayout } from "../../form/FieldLayout";
import { useAiQuestionForm } from "../../../hooks/useAiQuestionForm";
import { useAiGenerateQuizQuestions } from "@admin/entities/ai/model/hooks";
import { AiPersonaRole, ChineseLevel } from "@admin/entities/ai/model/types";
import { AiGeneratedQuestionsGroupPayload } from "@admin/entities/questionGroup/model/types";

type Props = {
    theme: string;
    isOpen: boolean;
    onClose: () => void;
    onSuccess: (data: AiGeneratedQuestionsGroupPayload) => void;
};

const LEVEL_OPTIONS: Array<{ value: ChineseLevel; label: string }> = [
    { value: "hskk_1_2", label: "HSKK 1-2 Начальный" },
    { value: "hskk_3_4", label: "HSKK 3-4 Средний" },
    { value: "hsk_1", label: "HSK 1" },
    { value: "hsk_2", label: "HSK 2" },
    { value: "hsk_3", label: "HSK 3" },
    { value: "hsk_4", label: "HSK 4" },
];

const ROLE_OPTIONS: Array<{ value: AiPersonaRole; label: string }> = [
    { value: "methodologist", label: "Методист" },
    { value: "teacher", label: "Преподаватель" },
    { value: "student", label: "Ученик" },
];

export function AiQuestionGeneratorFormModal({
    theme,
    isOpen,
    onClose,
    onSuccess,
}: Props) {
    const form = useAiQuestionForm({ theme });

    useEffect(() => {
        form.setFieldValue("theme", theme);
    }, [theme, form.setFieldValue]);

    const { execute, isProcessing, error } = useAiGenerateQuizQuestions();

    const handleSubmit = async (
        e: FormEvent<HTMLFormElement>,
    ): Promise<void> => {
        e.preventDefault();

        const trimmedInstructions = form.fields.additionalInstructions.trim();

        const data = await execute({
            theme: form.fields.theme,
            level: form.fields.level,
            role: form.fields.role,
            additionalInstructions:
                trimmedInstructions !== "" ? trimmedInstructions : null,
            questionsQty: form.fields.questionsQty,
            questionOptionsQty: form.fields.questionOptionsQty,
        });

        if (data) {
            onSuccess(data);
        }
    };

    return (
        <BaseModal
            title="ИИ генератор вопросов для теста"
            isOpen={isOpen}
            onClose={onClose}
        >
            <form className="form-horizontal" onSubmit={handleSubmit}>
                {error && (
                    <div className="alert alert-danger" role="alert">
                        {error}
                    </div>
                )}

                <InputTextField
                    label="Тематика вопросов"
                    name="theme"
                    value={form.fields.theme}
                    onChange={form.handlers.changeText}
                    placeholder="Достопримечательности Шанхая"
                    isRequired={true}
                    isVertical={true}
                />

                <FieldLayout
                    layout="vertical"
                    label="Уровень"
                    htmlFor="ai-quiz-level"
                    isRequired={true}
                >
                    <select
                        id="ai-quiz-level"
                        name="level"
                        className="custom-select form-control"
                        value={form.fields.level}
                        onChange={form.handlers.changeText}
                        required
                    >
                        {LEVEL_OPTIONS.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </FieldLayout>

                <FieldLayout
                    layout="vertical"
                    label="Роль ИИ"
                    htmlFor="ai-quiz-role"
                    isRequired={true}
                >
                    <select
                        id="ai-quiz-role"
                        name="role"
                        className="custom-select form-control"
                        value={form.fields.role}
                        onChange={form.handlers.changeText}
                        required
                    >
                        {ROLE_OPTIONS.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </FieldLayout>

                <TextareaField
                    label="Дополнительные инструкции для ИИ"
                    name="additionalInstructions"
                    value={form.fields.additionalInstructions}
                    onChange={form.handlers.changeText}
                    placeholder="Например: сделай акцент на грамматике HSK 2, упрости формулировки предложений (необязательно)"
                    isVertical={true}
                />

                <InputNumberField
                    label="Количество вопросов"
                    name="questionsQty"
                    value={form.fields.questionsQty}
                    onChange={form.handlers.changeNumber}
                    isRequired={true}
                    isVertical={true}
                    minDigit={1}
                    maxDigit={10}
                />

                <InputNumberField
                    label="Количество вариантов ответа"
                    name="questionOptionsQty"
                    value={form.fields.questionOptionsQty}
                    onChange={form.handlers.changeNumber}
                    isRequired={true}
                    isVertical={true}
                    minDigit={2}
                    maxDigit={6}
                />

                <div className="form-group">
                    <div className="col-12 mb-3">
                        <button
                            className="btn btn-gradient-01 mr-2"
                            type="submit"
                            disabled={isProcessing}
                        >
                            {isProcessing
                                ? "Генерирую вопросы ..."
                                : "Генерировать вопросы"}
                        </button>
                    </div>
                </div>
            </form>
        </BaseModal>
    );
}
