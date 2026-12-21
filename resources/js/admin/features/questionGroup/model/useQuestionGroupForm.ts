import { ChangeEvent, useMemo, useState } from "react";
import { MediaFile, MediaType } from "@admin/entities/media/model/types";
import { FontSize } from "./types";
import { QuestionType } from "@admin/entities/question/model/types";
import { AiGeneratedQuestionsGroupPayload } from "@admin/entities/questionGroup/model/types";
import { MEDIA_FIELD_BY_TYPE } from "@admin/entities/media/model/constants";
import { MediaTarget } from "@admin/shared/ui/modal/media/types";
import { MediaFields } from "@admin/shared/types/form";

export type OptionValues = {
    uuid: string;
    text?: string | null;
    matchKey?: string | null;
    orderIndex?: number | null;
    settings?: Record<string, unknown> | null;
};

export type QuestionValues = {
    uuid: string;
    text: string;
    type: QuestionType;
    explanation?: string | null;
    points: number;
    orderIndex?: number | null;
    settings?: Record<string, unknown> | null;
    mediaFiles: MediaFields;
    answer: {
        questionType: QuestionType;
        value: string[];
    };
    options: OptionValues[];
};

type FormValues = {
    title: string;
    description: string | null;
    meta: {
        fontSize: FontSize;
    };
    mediaFiles: MediaFields;
    questions: QuestionValues[];
};

function createEmptyQuestion(): QuestionValues {
    return {
        uuid: crypto.randomUUID(),
        text: "",
        type: "single_choice",
        explanation: "",
        points: 10,
        orderIndex: null,
        settings: null,
        mediaFiles: {
            audio: null,
            image: null,
            video: null,
        },
        answer: {
            questionType: "single_choice",
            value: [""],
        },
        options: [
            { uuid: crypto.randomUUID(), text: "" },
            { uuid: crypto.randomUUID(), text: "" },
        ],
    };
}

export function isQuestionEmpty(question: QuestionValues): boolean {
    const hasText = question.text.trim() !== "";
    const hasOptionText = question.options.some(
        (option) => (option.text ?? "").trim() !== "",
    );
    const hasMedia = Boolean(
        question.mediaFiles.audio ||
        question.mediaFiles.image ||
        question.mediaFiles.video,
    );

    return !hasText && !hasOptionText && !hasMedia;
}

export function isQuestionReadyForNext(question: QuestionValues): boolean {
    const hasText = question.text.trim() !== "";
    const filledOptionsCount = question.options.filter(
        (option) => (option.text ?? "").trim() !== "",
    ).length;

    return hasText && filledOptionsCount >= 2;
}

export function useQuestionGroupForm(initial?: Partial<FormValues>) {
    const [form, setForm] = useState<FormValues>({
        title: initial?.title ?? "",
        description: initial?.description ?? "",
        meta: {
            fontSize: initial?.meta?.fontSize ?? "small",
        },
        mediaFiles: {
            audio: initial?.mediaFiles?.audio ?? null,
            image: initial?.mediaFiles?.image ?? null,
            video: initial?.mediaFiles?.video ?? null,
        },
        questions: [createEmptyQuestion()],
    });

    const canAddQuestion = useMemo(() => {
        const lastQuestion = form.questions[form.questions.length - 1];
        return lastQuestion ? isQuestionReadyForNext(lastQuestion) : true;
    }, [form.questions]);

    const getFilledQuestions = (): QuestionValues[] => {
        const filled = form.questions.filter((q) => !isQuestionEmpty(q));
        return filled.length > 0 ? filled : form.questions.slice(0, 1);
    };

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

    const setMediaFile = (target: MediaTarget, file: MediaFile): void => {
        const field = MEDIA_FIELD_BY_TYPE[file.type];

        setForm((prev) => {
            if (target === "form") {
                return {
                    ...prev,
                    mediaFiles: { ...prev.mediaFiles, [field]: file },
                };
            }

            return {
                ...prev,
                questions: prev.questions.map((question) =>
                    question.uuid === target
                        ? {
                              ...question,
                              mediaFiles: {
                                  ...question.mediaFiles,
                                  [field]: file,
                              },
                          }
                        : question,
                ),
            };
        });
    };

    const setMetaValue = <K extends keyof NonNullable<FormValues["meta"]>>(
        key: K,
        value: NonNullable<FormValues["meta"]>[K],
    ) => {
        setForm((prev) => ({
            ...prev,
            meta: {
                ...prev.meta,
                [key]: value,
            },
        }));
    };

    const addQuestion = () => {
        setForm((prev) => {
            const lastQuestion = prev.questions[prev.questions.length - 1];
            if (lastQuestion && !isQuestionReadyForNext(lastQuestion)) {
                return prev;
            }

            return {
                ...prev,
                questions: [...prev.questions, createEmptyQuestion()],
            };
        });
    };

    const removeQuestion = (questionUuid: string): void => {
        setForm((prev) => {
            if (prev.questions.length <= 1) {
                return prev;
            }

            return {
                ...prev,
                questions: prev.questions.filter(
                    (question) => question.uuid !== questionUuid,
                ),
            };
        });
    };

    const addOption = (questionUuid: string) => {
        setForm((prev) => ({
            ...prev,
            questions: prev.questions.map((question) =>
                question.uuid === questionUuid
                    ? {
                          ...question,
                          options: [
                              ...question.options,
                              { uuid: crypto.randomUUID(), text: "" },
                          ],
                      }
                    : question,
            ),
        }));
    };

    const updateQuestion = <K extends keyof QuestionValues>(
        questionUuid: string,
        key: K,
        value: QuestionValues[K],
    ): void => {
        setForm((prev) => ({
            ...prev,
            questions: prev.questions.map((question) =>
                question.uuid === questionUuid
                    ? { ...question, [key]: value }
                    : question,
            ),
        }));
    };

    const updateOption = <K extends keyof OptionValues>(
        questionUuid: string,
        optionUuid: string,
        key: K,
        value: OptionValues[K],
    ): void => {
        setForm((prev) => ({
            ...prev,
            questions: prev.questions.map((question) => {
                if (question.uuid !== questionUuid) {
                    return question;
                }

                return {
                    ...question,
                    options: question.options.map((option) =>
                        option.uuid === optionUuid
                            ? { ...option, [key]: value }
                            : option,
                    ),
                };
            }),
        }));
    };

    const setCorrectOption = (
        questionUuid: string,
        optionUuid: string,
    ): void => {
        setForm((prev) => ({
            ...prev,
            questions: prev.questions.map((question) =>
                question.uuid === questionUuid
                    ? {
                          ...question,
                          answer: {
                              questionType: "single_choice",
                              value: [optionUuid],
                          },
                      }
                    : question,
            ),
        }));
    };

    const applyAiData = (aiData: AiGeneratedQuestionsGroupPayload) => {
        const generatedQuestions: QuestionValues[] = aiData.questions.map(
            (aiQ) => {
                const questionUuid = crypto.randomUUID();

                const optionsWithUuid = aiQ.options.map((opt) => ({
                    uuid: crypto.randomUUID(),
                    text: opt.text,
                    _originalAiId: opt.id,
                }));

                const correctOption = optionsWithUuid.find(
                    (opt) => opt._originalAiId === aiQ.correct_answer_id,
                );

                const cleanOptions: OptionValues[] = optionsWithUuid.map(
                    ({ uuid, text }) => ({ uuid, text }),
                );

                return {
                    uuid: questionUuid,
                    text: aiQ.question,
                    type: "single_choice",
                    explanation: aiQ.explanation,
                    points: 10,
                    orderIndex: null,
                    settings: null,
                    mediaFiles: { audio: null, image: null, video: null },
                    answer: {
                        questionType: "single_choice",
                        value: [correctOption ? correctOption.uuid : ""],
                    },
                    options: cleanOptions,
                };
            },
        );

        setForm((prev) => {
            const isInitialEmpty =
                prev.questions.length === 1 &&
                isQuestionEmpty(prev.questions[0]);

            const existingQuestions = isInitialEmpty ? [] : prev.questions;

            return {
                ...prev,
                title: prev.title.trim() === "" ? aiData.topic : prev.title,
                questions: [...existingQuestions, ...generatedQuestions],
            };
        });
    };

    const handleRemoveMediaFile = (
        target: MediaTarget,
        type: MediaType,
    ): void => {
        const field = MEDIA_FIELD_BY_TYPE[type];

        setForm((prev) => {
            if (target === "form") {
                return {
                    ...prev,
                    mediaFiles: { ...prev.mediaFiles, [field]: null },
                };
            }

            return {
                ...prev,
                questions: prev.questions.map((question) =>
                    question.uuid === target
                        ? {
                              ...question,
                              mediaFiles: {
                                  ...question.mediaFiles,
                                  [field]: null,
                              },
                          }
                        : question,
                ),
            };
        });
    };

    return {
        fields: form,
        meta: {
            canAddQuestion,
        },
        helpers: {
            getFilledQuestions,
        },
        handlers: {
            changeText: handleTextChange,
            setMediaFile,
            removeMediaFile: handleRemoveMediaFile,
            setMetaValue,
            addQuestion,
            removeQuestion,
            addOption,
            updateQuestion,
            updateOption,
            setCorrectOption,
            applyAiData,
        },
    };
}
