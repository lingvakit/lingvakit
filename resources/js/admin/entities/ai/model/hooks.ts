import { useCallback, useState } from "react";
import { AiChatPayload, GenerateQuizQuestionsPayload } from "./types";
import { generateChatCompletions } from "../api/generateChatCompletions";
import { generateQuizQuestions } from "../api/generateQuizQuestions";
import { AiGeneratedQuestionsGroupPayload } from "@admin/entities/questionGroup/model/types";
import { isValidationError } from "@admin/shared/api/utils/handleResponse";

type UseAiGenerateMessageReturn = {
    execute: (payload: AiChatPayload) => Promise<string | null>;
    isProcessing: boolean;
    error: string | null;
};

type UseAiGenerateQuizQuestionsReturn = {
    execute: (
        payload: GenerateQuizQuestionsPayload,
    ) => Promise<AiGeneratedQuestionsGroupPayload | null>;
    isProcessing: boolean;
    error: string | null;
};

export function useAiGenerateMessage(): UseAiGenerateMessageReturn {
    const [isProcessing, setIsProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const execute = useCallback(
        async (payload: AiChatPayload): Promise<string | null> => {
            try {
                setIsProcessing(true);
                setError(null);

                const response = await generateChatCompletions(payload);

                return response.choices?.[0].message.content;
            } catch (error: unknown) {
                setError(
                    error instanceof Error
                        ? error.message
                        : "Не удалось сгенерировать ответ.",
                );

                return null;
            } finally {
                setIsProcessing(false);
            }
        },
        [],
    );

    return {
        execute,
        isProcessing,
        error,
    };
}

export function useAiGenerateQuizQuestions(): UseAiGenerateQuizQuestionsReturn {
    const [isProcessing, setIsProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const execute = useCallback(
        async (
            payload: GenerateQuizQuestionsPayload,
        ): Promise<AiGeneratedQuestionsGroupPayload | null> => {
            try {
                setIsProcessing(true);
                setError(null);

                return await generateQuizQuestions(payload);
            } catch (e: unknown) {
                if (isValidationError(e)) {
                    setError(
                        e.response.data?.message ??
                            "Проверьте корректность заполнения полей формы.",
                    );
                } else {
                    setError(
                        e instanceof Error
                            ? e.message
                            : "Не удалось сгенерировать вопросы. Попробуйте повторить запрос.",
                    );
                }

                return null;
            } finally {
                setIsProcessing(false);
            }
        },
        [],
    );

    return {
        execute,
        isProcessing,
        error,
    };
}
