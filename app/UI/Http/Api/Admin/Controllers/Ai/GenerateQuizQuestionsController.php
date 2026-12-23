<?php
declare(strict_types=1);

namespace App\UI\Http\Api\Admin\Controllers\Ai;

use App\Application\Ai\Handlers\GenerateQuizQuestionsHandlerInterface;
use App\Http\Controllers\Controller;
use App\Integration\Ai\Exception\AiClientException;
use App\UI\Http\Api\Admin\Requests\Ai\GenerateQuizQuestionsRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class GenerateQuizQuestionsController extends Controller
{
    public function __invoke(
        GenerateQuizQuestionsRequest $request,
        GenerateQuizQuestionsHandlerInterface $handler,
    ): JsonResponse {
        try {
            $result = $handler->handle($request->dto());

            return response()->json($result->toArray(), Response::HTTP_OK);
        } catch (AiClientException $e) {
            if (
                $e->errorCode === AiClientException::ERROR_TIMEOUT
                || $e->getStatusCode() === Response::HTTP_GATEWAY_TIMEOUT
            ) {
                return response()->json([
                    'code' => AiClientException::ERROR_TIMEOUT,
                    'message' => 'Превышено время ожидания ответа от ИИ. Попробуйте уменьшить количество вопросов и повторить запрос.',
                ], Response::HTTP_GATEWAY_TIMEOUT);
            }

            return response()->json([
                'code' => AiClientException::ERROR_GENERATION_FAILED,
                'message' => 'Не удалось сгенерировать вопросы. Попробуйте изменить инструкции или повторить запрос.',
            ], Response::HTTP_BAD_GATEWAY);
        }
    }
}
