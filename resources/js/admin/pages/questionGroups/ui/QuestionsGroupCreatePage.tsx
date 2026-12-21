import PageLayout from "@admin/widgets/layout/PageLayout";
import { useMediaModalManager } from "@admin/shared/ui/modal/media/useMediaModalManager";
import { MediaFile } from "@admin/entities/media/model/types";
import { useCKEditor } from "@admin/shared/ui/modal/media/useCKEditor";
import MediaUploadModal from "@admin/shared/ui/modal/media/MediaUploadModal";
import { useQuestionGroupForm } from "@admin/features/questionGroup/model/useQuestionGroupForm";
import { useCreateQuestionGroup } from "@admin/entities/questionGroup/model/hooks";
import { useParams } from "react-router-dom";
import { AiQuestionGeneratorFormModal } from "@admin/shared/ui/modal/ai-generator/AiQuestionGeneratorFormModal";
import { useState } from "react";
import { AiGeneratedQuestionsGroupPayload } from "@admin/entities/questionGroup/model/types";
import { MediaTarget } from "@admin/shared/ui/modal/media/types";
import { QuestionGroupForm } from "./components/Form/QuestionGroupForm";

export function QuestionsGroupCreatePage() {
    const { quizUuid } = useParams();

    if (!quizUuid) {
        throw new Error("Quiz UUID is required");
    }

    const [isAiModalOpen, setIsAiModalOpen] = useState(false);

    const { execute, isSavingProcess, error, validationErrors } =
        useCreateQuestionGroup();

    const form = useQuestionGroupForm();
    const ckEditor = useCKEditor();

    const mediaModal = useMediaModalManager({
        onCKEditorSelect: ckEditor.handleSelectMediaFile,
        onFormSelect: (target: MediaTarget, file: MediaFile) => {
            form.handlers.setMediaFile(target, file);
        },
    });

    const handleSubmit = async (): Promise<void> => {
        await execute({
            uuid: crypto.randomUUID(),
            quizUuid: quizUuid,
            title: form.fields.title,
            questionType: "single_choice",
            description: form.fields.description,
            orderIndex: null,
            meta: form.fields.meta,
            questions: form.helpers.getFilledQuestions(),
        });
    };

    const handleAiGenerateSuccess = (
        payload: AiGeneratedQuestionsGroupPayload,
    ) => {
        form.handlers.applyAiData(payload);
        setIsAiModalOpen(false);
    };

    return (
        <PageLayout title="Новая группа вопросов">
            {error && (
                <div className="alert alert-danger" role="alert">
                    {error}
                </div>
            )}

            <QuestionGroupForm
                form={form}
                isSavingProgress={isSavingProcess}
                validationErrors={validationErrors}
                onSubmit={handleSubmit}
                openMediaModal={mediaModal.open}
                openAiModal={() => setIsAiModalOpen(true)}
            />

            <MediaUploadModal
                isOpen={mediaModal.isOpen}
                mediaType={mediaModal.mediaType}
                onClose={mediaModal.close}
                onSelect={mediaModal.handleSelect}
            />

            <AiQuestionGeneratorFormModal
                theme={form.fields.title}
                isOpen={isAiModalOpen}
                onClose={() => setIsAiModalOpen(false)}
                onSuccess={handleAiGenerateSuccess}
            />
        </PageLayout>
    );
}
