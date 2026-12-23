import { GenerateQuizQuestionsPayload } from "@admin/entities/ai/model/types";
import { AiGeneratedQuestionsGroupPayload } from "@admin/entities/questionGroup/model/types";
import { fetchJson } from "@admin/shared/api/fetchJson";
import { baseApiUrl } from "@admin/shared/constants/api";

export async function generateQuizQuestions(
    payload: GenerateQuizQuestionsPayload,
): Promise<AiGeneratedQuestionsGroupPayload> {
    return fetchJson<AiGeneratedQuestionsGroupPayload>(
        `${baseApiUrl}/ai/generateQuizQuestions`,
        {
            method: "POST",
            body: payload,
        },
    );
}
