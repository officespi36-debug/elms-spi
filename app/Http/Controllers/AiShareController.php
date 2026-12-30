<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AiPictureService;
use App\Services\AiTutorChatService;
use App\Services\AiWorkspace;
use App\Services\AiResearchService;
use App\Services\ElmsAiService;
use App\Services\StoredFiles;
use App\Support\PageFigures;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * A chat with the AI that its student chose to show to others: anybody with the link can read it.
 * It never holds the student's name, their own records (scores, deadlines), pictures or files.
 */
class AiShareController extends Controller
{
    public function store(Request $request, AiConversation $conversation)
    {
        Gate::forUser($request->user())->authorize('update', $conversation);
        $last = $conversation->messages()->reorder()->max('id');
        if (! $last || $this->messages($conversation, (int) $last)->isEmpty()) {
            throw ValidationException::withMessages(['conversation' => ['ការសន្ទនានេះមានតែទិន្នន័យផ្ទាល់ខ្លួន មិនអាចចែករំលែកបានទេ (This chat holds only personal records and cannot be shared)']]);
        }
        $conversation->forceFill(['share_token' => $conversation->share_token ?: Str::random(32), 'shared_to_id' => $last])->save();

        return response()->json(['url' => self::url($conversation)]);
    }

    public function destroy(Request $request, AiConversation $conversation)
    {
        Gate::forUser($request->user())->authorize('update', $conversation);
        $conversation->forceFill(['share_token' => null, 'shared_to_id' => null])->save();

        return response()->json(['url' => null]);
    }

    public function show(Request $request, string $token, AiTutorChatService $chatService)
    {
        $conversation = AiConversation::where('share_token', $token)->firstOrFail();
        $messages = $this->messages($conversation, (int) $conversation->shared_to_id);
        abort_if($messages->isEmpty(), 404);
        $title = Str::limit(trim((string) preg_replace('/\s+/u', ' ', (string) $messages->firstWhere('role', 'user')?->body)), 80) ?: 'E-LMS AI';
        $answer = trim((string) preg_replace('/\s+/u', ' ', strip_tags($chatService->renderSafeHtml(PageFigures::without((string) $messages->firstWhere('role', 'assistant')?->body)))));

        return Inertia::render('Shared/AiChat', [
            'title' => $title,
            'mode' => AiWorkspace::mode($conversation->mode),
            'messages' => $messages->map(fn (AiMessage $m) => [
                'id' => (int) $m->id,
                'role' => $m->role,
                'body' => PageFigures::without($m->body), // the photo of the page stays with the student
                'html' => $m->role === 'assistant' ? $this->withoutSourceNumbers($chatService->renderSafeHtml(PageFigures::without($m->body)), array_filter($m->sources ?? [], fn ($source) => empty($source['web']))) : null,
                'provider' => $m->provider,
                'model' => $m->model,
                // Pages on the web are for everybody; the student's lessons are not.
                'sources' => array_values(array_filter($m->sources ?? [], fn ($source) => ! empty($source['web']))) ?: null,
                'picture' => AiPictureService::isPicture($m) ? route('ai.shared.picture', [$token, $m->id], false) : null,
                'my_rating' => null,
                'created_at_iso' => null,
                'had_image' => $m->image !== null,
            ])->values(),
        ])->withViewData(['share' => ['title' => $title.' · E-LMS AI', 'description' => Str::limit(html_entity_decode($answer, ENT_QUOTES), 180), 'url' => self::url($conversation)]])
            ->toResponse($request)->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function picture(string $token, int $message)
    {
        $conversation = AiConversation::where('share_token', $token)->firstOrFail();
        abort_unless($this->messages($conversation, (int) $conversation->shared_to_id)->contains(fn (AiMessage $m) => $m->id === $message && AiPictureService::isPicture($m)), 404);

        return StoredFiles::picture(AiPictureService::slot($message));
    }

    public static function url(AiConversation $conversation): ?string
    {
        return $conversation->share_token ? url('/shared/ai/'.$conversation->share_token) : null;
    }

    /** The messages up to the last shared one, without answers from the student's own records and their questions. */
    private function messages(AiConversation $conversation, int $until): Collection
    {
        $rows = $conversation->messages()->where('id', '<=', $until)->get()->values();

        return $rows->reject(function (AiMessage $m, int $i) use ($rows) {
            $answer = $m->role === 'assistant' ? $m : $rows->get($i + 1);

            return $answer?->provider === ElmsAiService::PROVIDER && ! in_array($answer->model, ['lessons', AiResearchService::QUOTED], true);
        })->values();
    }

    /** "[1]" points to a lesson only the student can open. Code such as list[1] is left alone. */
    private function withoutSourceNumbers(string $html, array $sources): string
    {
        $numbers = implode('|', array_map(fn ($source) => (int) ($source['no'] ?? 0), $sources));
        if ($numbers === '') {
            return $html;
        }
        $parts = preg_split('#(<code[^>]*>.*?</code>)#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];

        return implode('', array_map(fn (string $part, int $i) => $i % 2 ? $part : preg_replace('/\s?\[(?:'.$numbers.')\]/', '', $part), $parts, array_keys($parts)));
    }
}
