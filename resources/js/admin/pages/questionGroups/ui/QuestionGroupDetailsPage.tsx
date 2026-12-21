import PageLayout from "@admin/widgets/layout/PageLayout";
import { Link, useLoaderData, useParams } from "react-router-dom";
import { QuestionGroup } from "@admin/entities/questionGroup/model/types";
import { questionTypeDictionary } from "@admin/entities/question/model/constants";
import { Question } from "@admin/entities/question/model/types";
import QuestionRow from "./components/Table/QuestionRow";
import { useState } from "react";
import { usePatchQuestionAnswer } from "@admin/entities/question/model/hooks";
import { CreateQuestionModal } from "@admin/shared/ui/modal/question/ui/CreateQuestionModal";

export default function QuestionGroupDetailsPage() {
    const initialQuestionGroup = useLoaderData() as QuestionGroup;

    const { courseId, moduleId, quizUuid } = useParams();

    const [questionGroup, setQuestionGroup] =
        useState<QuestionGroup>(initialQuestionGroup);

    const [isNewQuestionModalOpen, setIsNewQuestionModalOpen] = useState(false);

    const { execute, isSavingProcess } = usePatchQuestionAnswer();

    const handleOpenNewQuestionFormModal = (): void => {
        setIsNewQuestionModalOpen(true);
    };

    const handleCloseNewQuestionFormModal = (): void => {
        setIsNewQuestionModalOpen(false);
    };

    const handleQuestionCreated = (newQuestion: Question | null): void => {
        if (!newQuestion) return;

        setQuestionGroup((prev) => ({
            ...prev,
            questions: [...(prev.questions ?? []), newQuestion],
        }));
    };

    const handleOptionChange = async (
        questionUuid: string,
        optionUuid: string,
    ): Promise<void> => {
        if (isSavingProcess) return;

        try {
            await execute({
                questionUuid: questionUuid,
                payload: {
                    questionType: questionGroup.questionType,
                    value: [optionUuid],
                },
            });

            setQuestionGroup((prev) => ({
                ...prev,
                questions: prev.questions.map((q) =>
                    q.uuid === questionUuid
                        ? {
                              ...q,
                              answer: {
                                  questionType: prev.questionType,
                                  value: [optionUuid],
                              },
                          }
                        : q,
                ),
            }));
        } catch (error) {
            console.error("Ошибка при сохранении ответа", error);
        }
    };

    return (
        <PageLayout title="Группа вопросов">
            <div className="row flex-row">
                <div className="col-xl-12">
                    <div className="widget has-shadow">
                        <div className="widget-header bordered no-actions d-flex align-items-center justify-content-between">
                            <h4>
                                Тип вопросов:{" "}
                                {
                                    questionTypeDictionary[
                                        questionGroup.questionType
                                    ]
                                }
                            </h4>
                            <Link
                                to={`/dashboard/coursesReact/${courseId}/modules/${moduleId}/quizzes/${quizUuid}/questionGroups/${initialQuestionGroup.uuid}/edit`}
                                className="btn btn-primary mr-1 mb-2"
                            >
                                Редактирование
                            </Link>
                        </div>
                        <div className="widget-body">
                            <div className="row flex-row">
                                <div className="col-xl-12">
                                    <div className="about-infos d-flex flex-column mb-3">
                                        <div className="about-title">
                                            <h5>Заголовок:</h5>
                                        </div>
                                        <div className="about-text">
                                            {questionGroup.title}
                                        </div>
                                    </div>

                                    <div className="about-infos d-flex flex-column mb-3">
                                        <div className="about-text">
                                            <audio
                                                src="https://lingvakit.local/ms/media/catalog_course_audio_f0/f0203e1b4588.mp3"
                                                preload="auto"
                                            ></audio>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="col-xl-12">
                    <div className="accordion">
                        <div className="widget has-shadow">
                            <div className="widget-header bordered no-actions d-flex align-items-center justify-content-between">
                                <h4>Вопросы</h4>

                                <button
                                    type="button"
                                    className="btn btn-primary mr-1 mb-2"
                                    onClick={handleOpenNewQuestionFormModal}
                                >
                                    Добавить вопрос
                                </button>
                            </div>

                            <div className="widget-body">
                                <div className="table-responsive">
                                    <table className="table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Ответ</th>
                                                <th>Правильный ответ</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            {(
                                                questionGroup.questions ?? []
                                            ).map((question: Question) => (
                                                <QuestionRow
                                                    key={question.uuid}
                                                    question={question}
                                                    isUpdating={isSavingProcess}
                                                    onChangeCorrectOption={
                                                        handleOptionChange
                                                    }
                                                />
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <CreateQuestionModal
                questionGroupUuid={initialQuestionGroup.uuid}
                isOpen={isNewQuestionModalOpen}
                onClose={handleCloseNewQuestionFormModal}
                onCreated={handleQuestionCreated}
            />
        </PageLayout>
    );
}
