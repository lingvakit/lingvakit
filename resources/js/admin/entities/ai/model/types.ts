type AiRole = "assistant" | "system" | "user";

type AiUsage = {
    promptTokens: number;
    completionTokens: number;
    totalTokens: number;
    precachedPromptTokens: number;
};

export type AiMessage = {
    content: string;
    role: AiRole;
};

type AiChoice = {
    message: AiMessage;
    index: number;
    finishReason: string;
};

export type AiChatPayload = {
    messages: AiMessage[];
};

export type AiChatResponseDto = {
    choices: AiChoice[];
    created: number;
    model: string;
    object: string;
    usage: AiUsage;
};

export type ChineseLevel =
    | "hskk_1_2"
    | "hskk_3_4"
    | "hsk_1"
    | "hsk_2"
    | "hsk_3"
    | "hsk_4";

export type AiPersonaRole = "methodologist" | "teacher" | "student";

export type GenerateQuizQuestionsPayload = {
    theme: string;
    level: ChineseLevel;
    role: AiPersonaRole;
    additionalInstructions?: string | null;
    questionsQty: number;
    questionOptionsQty: number;
};
