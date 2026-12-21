import {
    isQuestionEmpty,
    useQuestionGroupForm,
} from "@admin/features/questionGroup/model/useQuestionGroupForm";
import { InputTextField } from "@admin/shared/ui/form/InputTextField";
import { InputMediaFiles } from "@admin/shared/ui/form/InputMediaFiles";
import { MediaTarget } from "@admin/shared/ui/modal/media/types";
import { MediaType } from "@admin/entities/media/model/types";
import { InputNumberField } from "@admin/shared/ui/form/InputNumberField";
import { OptionField } from "./OptionField";

type Props = {
    form: ReturnType<typeof useQuestionGroupForm>;
    validationErrors?: Record<string, string[]>;
    openMediaModal: (target: MediaTarget, type: MediaType) => void;
    openAiModal?: () => void;
};

export function SingleChoiceQuestionsFields({
    form,
    validationErrors,
    openMediaModal,
    openAiModal,
}: Props) {
    const handleOpenMediaModal = (
        target: MediaTarget,
        type: MediaType,
    ): void => {
        openMediaModal(target, type);
    };

    const filledQuestions = form.helpers.getFilledQuestions();
    const payloadIndexByUuid = new Map(
        filledQuestions.map((q, index) => [q.uuid, index]),
    );

    return (
        <div className="col-12">
            <div className="widget has-shadow">
                <div className="widget-header bordered no-actions d-flex justify-content-between align-items-center">
                    <h4>Вопросы</h4>
                    <button
                        className="btn btn-gradient-04"
                        type="button"
                        onClick={openAiModal}
                    >
                        ИИ-генерация вопросов
                    </button>
                </div>

                <div className="widget-body">
                    {validationErrors?.questions && (
                        <div className="alert alert-danger" role="alert">
                            {validationErrors.questions.join(" ")}
                        </div>
                    )}

                    {form.fields.questions.map((question, questionIndex) => {
                        const payloadIndex = payloadIndexByUuid.get(
                            question.uuid,
                        );
                        const isRequired =
                            questionIndex === 0 || !isQuestionEmpty(question);

                        const answerError =
                            payloadIndex !== undefined
                                ? (validationErrors?.[
                                      `questions.${payloadIndex}.answer.value`
                                  ] ??
                                  validationErrors?.[
                                      `questions.${payloadIndex}.answer.value.0`
                                  ])
                                : undefined;

                        return (
                            <div
                                key={question.uuid}
                                className="row flex-row my-5"
                            >
                                <div className="col-12 mb-3">
                                    <div className="d-flex justify-content-between align-items-center mb-3">
                                        <h4>{`Вопрос ${questionIndex + 1}`}</h4>

                                        {form.fields.questions.length > 1 && (
                                            <button
                                                type="button"
                                                className="btn btn-outline-danger btn-sm"
                                                onClick={() =>
                                                    form.handlers.removeQuestion(
                                                        question.uuid,
                                                    )
                                                }
                                            >
                                                Удалить вопрос
                                            </button>
                                        )}
                                    </div>
                                </div>

                                <div className="col-md-6 col-12">
                                    <InputTextField
                                        label="Текст вопроса"
                                        name={`questions.${questionIndex}.text`}
                                        value={question.text}
                                        onChange={(e) =>
                                            form.handlers.updateQuestion(
                                                question.uuid,
                                                "text",
                                                e.target.value,
                                            )
                                        }
                                        isRequired={isRequired}
                                        placeholder="Введите текст вопроса"
                                        isVertical={true}
                                        error={
                                            payloadIndex !== undefined
                                                ? validationErrors?.[
                                                      `questions.${payloadIndex}.text`
                                                  ]
                                                : undefined
                                        }
                                    />

                                    <InputMediaFiles
                                        target={question.uuid}
                                        mediaFiles={question.mediaFiles}
                                        onOpenMediaModal={handleOpenMediaModal}
                                        onRemoveMediaFile={
                                            form.handlers.removeMediaFile
                                        }
                                    />

                                    <InputNumberField
                                        label="Баллы"
                                        name={`questions.${questionIndex}.points`}
                                        value={question.points}
                                        onChange={(e) =>
                                            form.handlers.updateQuestion(
                                                question.uuid,
                                                "points",
                                                Number(e.target.value),
                                            )
                                        }
                                        isRequired={isRequired}
                                        isVertical={true}
                                        error={
                                            payloadIndex !== undefined
                                                ? validationErrors?.[
                                                      `questions.${payloadIndex}.points`
                                                  ]
                                                : undefined
                                        }
                                    />
                                </div>

                                <div className="col-md-6 col-12">
                                    <span className="form-control-label">
                                        Варианты ответов
                                    </span>

                                    {question.options.map(
                                        (option, optionIndex) => (
                                            <OptionField
                                                key={option.uuid}
                                                questionUuid={question.uuid}
                                                optionUuid={option.uuid}
                                                name={`questions.${questionIndex}.options.${optionIndex}.text`}
                                                label={`Вариант ${optionIndex + 1}`}
                                                value={option.text ?? ""}
                                                checked={
                                                    question.answer.value[0] ===
                                                    option.uuid
                                                }
                                                error={
                                                    payloadIndex !== undefined
                                                        ? validationErrors?.[
                                                              `questions.${payloadIndex}.options.${optionIndex}.text`
                                                          ]
                                                        : undefined
                                                }
                                                onTextChange={(
                                                    optionUuid,
                                                    value,
                                                ) =>
                                                    form.handlers.updateOption(
                                                        question.uuid,
                                                        optionUuid,
                                                        "text",
                                                        value,
                                                    )
                                                }
                                                onCheckedChange={(optionUuid) =>
                                                    form.handlers.setCorrectOption(
                                                        question.uuid,
                                                        optionUuid,
                                                    )
                                                }
                                            />
                                        ),
                                    )}

                                    {answerError && (
                                        <div className="invalid-feedback d-block mb-3">
                                            {answerError.join(" ")}
                                        </div>
                                    )}

                                    <div className="text-left add-option-container">
                                        <button
                                            type="button"
                                            className="btn btn-shadow"
                                            onClick={() =>
                                                form.handlers.addOption(
                                                    question.uuid,
                                                )
                                            }
                                        >
                                            Добавить вариант
                                        </button>
                                    </div>
                                </div>
                            </div>
                        );
                    })}

                    <div className="d-flex justify-content-between align-items-center gap-3">
                        <button
                            className="btn btn-primary"
                            type="button"
                            disabled={!form.meta.canAddQuestion}
                            onClick={form.handlers.addQuestion}
                        >
                            Добавить вопрос
                        </button>
                        {!form.meta.canAddQuestion && (
                            <small className="text-muted">
                                Заполните текст и минимум 2 варианта ответа
                                текущего вопроса, чтобы добавить следующий.
                            </small>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
