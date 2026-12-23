import { ChangeEvent, useCallback, useState } from "react";
import { AiPersonaRole, ChineseLevel } from "@admin/entities/ai/model/types";

type FormValues = {
    theme: string;
    level: ChineseLevel;
    role: AiPersonaRole;
    additionalInstructions: string;
    questionsQty: number;
    questionOptionsQty: number;
};

export function useAiQuestionForm(initial?: Partial<FormValues>) {
    const [form, setForm] = useState<FormValues>({
        theme: initial?.theme ?? "",
        level: initial?.level ?? "hsk_1",
        role: initial?.role ?? "methodologist",
        additionalInstructions: initial?.additionalInstructions ?? "",
        questionsQty: initial?.questionsQty ?? 3,
        questionOptionsQty: initial?.questionOptionsQty ?? 4,
    });

    const handleTextChange = (
        e: ChangeEvent<
            HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement
        >,
    ): void => {
        const { name, value } = e.target;

        setForm((prev) => ({
            ...prev,
            [name]: String(value),
        }));
    };

    const handleNumberChange = (
        e: ChangeEvent<HTMLInputElement | HTMLSelectElement>,
    ): void => {
        const { name, value } = e.target;

        setForm((prev) => ({
            ...prev,
            [name]: Number(value),
        }));
    };

    const setFieldValue = useCallback(
        <K extends keyof FormValues>(name: K, value: FormValues[K]): void => {
            setForm((prev) => ({ ...prev, [name]: value }));
        },
        [],
    );

    return {
        fields: form,
        handlers: {
            changeText: handleTextChange,
            changeNumber: handleNumberChange,
        },
        setFieldValue,
    };
}
