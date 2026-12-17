<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Services\DokunAssistantService;
use Illuminate\Http\Request;
use RuntimeException;

class AssistantController extends Controller
{
    public function index(Request $request)
    {
        $messages = AiConversation::where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->reverse()
            ->values();

        $sessionId = $messages->last()?->session_id;

        return view('assistant.index', compact('messages', 'sessionId'));
    }

    public function chat(Request $request, DokunAssistantService $assistant)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'session_id' => 'nullable|string|max:80',
        ]);

        try {
            $result = $assistant->chat(
                $request->user(),
                trim($validated['message']),
                $validated['session_id'] ?? null
            );

            return response()->json(['status' => 'success', ...$result]);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    public function confirmBooking(Request $request, DokunAssistantService $assistant)
    {
        $validated = $request->validate([
            'token' => 'required|string|max:80',
        ]);

        try {
            $reservation = $assistant->confirmBooking($request->user(), $validated['token']);
        } catch (RuntimeException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'reservation' => [
                'reference' => $reservation->reference,
                'status' => $reservation->status,
                'total_amount' => $reservation->total_amount !== null ? (float) $reservation->total_amount : null,
                'currency' => $reservation->currency,
                'receipt_url' => route('reservations.receipt', $reservation->qr_code_token),
            ],
        ]);
    }
}
