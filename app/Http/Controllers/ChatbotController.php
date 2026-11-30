<?php

namespace App\Http\Controllers;

use App\Services\Chatbot\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    /**
     * POST /api/chat — the customer assistant (session-based context).
     */
    public function chat(Request $request, ChatbotService $chatbot): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ], [
            'message.required' => 'Message vide.',
        ]);

        $context = $request->session()->get(ChatbotService::CONTEXT_KEY, []);
        $history = $request->session()->get(ChatbotService::HISTORY_KEY, []);

        $response = $chatbot->handle($validated['message'], $context, $history);

        $request->session()->put(ChatbotService::CONTEXT_KEY, $response['context']);
        $history[] = ['role' => 'user', 'text' => $validated['message']];
        $history[] = ['role' => 'model', 'text' => $response['reply']];
        $request->session()->put(ChatbotService::HISTORY_KEY, array_slice($history, -10));

        return response()->json([
            'reply' => $response['reply'],
            'products' => $response['products'],
            'quick_replies' => $response['quick_replies'],
            'action' => $response['action'],
        ]);
    }

    /**
     * Reset conversation context (quick reply "recommencer").
     */
    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget(ChatbotService::CONTEXT_KEY);
        $request->session()->forget(ChatbotService::HISTORY_KEY);

        return response()->json(['success' => true]);
    }
}
