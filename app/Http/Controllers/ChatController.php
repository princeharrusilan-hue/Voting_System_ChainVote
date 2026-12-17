<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    public function send(ChatMessageRequest $request, ChatbotService $bot): JsonResponse
    {
        $result = $bot->reply($request->validated('message'), $request->user(), $request->session());

        return response()->json([
            'reply' => $result['reply'],
            'source' => $result['source']->value,
        ]);
    }
}
