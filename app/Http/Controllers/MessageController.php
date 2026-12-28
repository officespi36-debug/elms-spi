<?php

namespace App\Http\Controllers;

use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Messages, for the student and the teacher alike; MessageService decides who belongs where. */
class MessageController extends Controller
{
    public function __construct(private MessageService $messages) {}

    public function index(Request $request): Response
    {
        return Inertia::render(($request->user()->role === 'teacher' ? 'Teacher' : 'Student').'/Messages/Index', ['desk' => $this->messages->desk($request->user())]);
    }

    public function desk(Request $request): JsonResponse
    {
        return response()->json($this->messages->desk($request->user()));
    }

    public function open(Request $request): JsonResponse
    {
        $data = $request->validate(['kind' => ['required', Rule::in(['direct', 'class'])], 'id' => ['required', 'integer']]);
        $talk = $this->messages->open($request->user(), $data['kind'], (int) $data['id']);

        return response()->json(['talk' => $this->messages->card($talk, $request->user())]);
    }

    public function show(Request $request, int $conversation): JsonResponse
    {
        $talk = $this->messages->find($request->user(), $conversation);

        return response()->json($this->messages->messages($request->user(), $talk, $request->integer('before') ?: null, $request->integer('after') ?: null));
    }

    public function store(Request $request, int $conversation): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], ['body.*' => 'សូមសរសេរសារ មិនលើស 3000 តួអក្សរ។ (Write a message of up to 3000 characters.)']);
        $talk = $this->messages->find($request->user(), $conversation);

        return response()->json(['message' => $this->messages->send($request->user(), $talk, trim($data['body']))]);
    }

    public function destroy(Request $request, int $message): JsonResponse
    {
        $this->messages->remove($request->user(), $message);

        return response()->json(['ok' => true]);
    }

    public function report(Request $request, int $message): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', Rule::in(MessageService::REASONS)], 'note' => ['nullable', 'string', 'max:300']]);
        $this->messages->report($request->user(), $message, $data['reason'], trim((string) ($data['note'] ?? '')) ?: null);

        return response()->json(['ok' => true]);
    }

    public function history(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1', 'max:1000']]);
        $page = (int) ($data['page'] ?? 1);

        return response()->json($this->messages->history($request->user(), trim((string) ($data['q'] ?? '')), $page) + ($page === 1 ? ['reports' => $this->messages->reports($request->user())] : []));
    }
}
