<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiFeedback;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AiContextService;
use App\Services\AiTutorChatService;
use App\Services\AiWorkspace;
use App\Services\CourseKnowledgeService;
use App\Services\ElmsAiService;
use App\Services\StudentLearningFacts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AiTutorController extends Controller
{
    /** The newest conversations, or those whose title or text holds the search words. */
    private const LISTED = 60;

    public function index(Request $request, AiTutorChatService $chatService)
    {
        /** @var User $user */
        $user = $request->user();
        $chatService->ensureTablesExist();
        $open = is_numeric($request->query('conversation'))
            ? AiConversation::where('user_id', $user->id)->with('course:id,title,title_kh')->find((int) $request->query('conversation'))
            : null;
        $open?->load(['messages', 'messages.feedbacks' => fn ($q) => $q->where('user_id', $user->id)]);

        return Inertia::render('Student/AiTutor/Index', [
            'courses' => StudentLearningFacts::courses($user)->map(fn (array $c) => ['id' => $c['id'], 'km' => $c['km'], 'en' => $c['en']]
                + ['lessons' => $c['lessons']->map(fn (array $l) => ['id' => $l['id'], 'km' => $l['km'], 'en' => $l['en'], 'done' => $l['done']])]),
            'conversations' => $this->listed($user, ''),
            'open' => $open ? $this->serializeConversation($open, $chatService, true) : null,
            'quota' => $chatService->getQuotaStatus($user),
            'saved' => $this->savedCount($user),
        ]);
    }

    private function savedCount(User $user): int
    {
        return AiMessage::whereNotNull('saved_at')->whereHas('conversation', fn ($q) => $q->where('user_id', $user->id))->count();
    }

    /** The answers the student kept, newest first. */
    public function saved(Request $request, AiTutorChatService $chatService)
    {
        $chatService->ensureTablesExist();
        $rows = AiMessage::whereNotNull('saved_at')->where('role', 'assistant')
            ->whereHas('conversation', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('conversation:id,title,mode')->orderByDesc('saved_at')->limit(100)->get();

        return response()->json(['answers' => $rows->map(fn (AiMessage $m) => $this->serializeMessage($m, $chatService) + [
            'conversation' => ['id' => (int) $m->conversation_id, 'title' => $m->conversation?->title, 'mode' => AiWorkspace::mode($m->conversation?->mode)],
        ])->values()]);
    }

    public function save(Request $request, AiMessage $message, AiTutorChatService $chatService)
    {
        $chatService->ensureTablesExist();
        $message->load('conversation');
        abort_if(! $message->conversation || (int) $message->conversation->user_id !== (int) $request->user()->id, 403, 'Unauthorized.');
        abort_if($message->role !== 'assistant', 422, 'Only answers can be saved.');
        $on = (bool) $request->validate(['saved' => 'required|boolean'])['saved'];
        $message->update(['saved_at' => $on ? ($message->saved_at ?? now()) : null]);

        return response()->json(['ok' => true, 'saved' => $on, 'count' => $this->savedCount($request->user())]);
    }

    /** The text of a Word, Excel, PowerPoint, CSV or text file, for the chat to read. */
    public function readFile(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240|extensions:docx,pptx,xlsx,xls,csv,txt,md,json,html,xml,sql,py,js,ts,php,java,c,cpp,cs,css']);
        $file = $request->file('file');
        try {
            $text = AiWorkspace::read($file);
        } catch (\Throwable $e) {
            Log::info('AI chat could not read a file: '.$e->getMessage());
            throw ValidationException::withMessages(['file' => ['មិនអាចអានឯកសារនេះបានទេ។ សូមសាកល្បងឯកសារផ្សេង។']]);
        }
        if (mb_strlen($text) < 20) {
            throw ValidationException::withMessages(['file' => ['ឯកសារនេះគ្មានអត្ថបទដែលអាចអានបាន។']]);
        }

        return response()->json(['name' => mb_strimwidth($file->getClientOriginalName(), 0, 150, '…'), 'text' => mb_substr($text, 0, AiWorkspace::DOCUMENT_LIMIT), 'chars' => mb_strlen($text), 'cut' => mb_strlen($text) > AiWorkspace::DOCUMENT_LIMIT]);
    }

    public function conversations(Request $request)
    {
        $find = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:80']])['q'] ?? ''));

        return response()->json(['conversations' => $this->listed($request->user(), $find)]);
    }

    private function listed(User $user, string $find)
    {
        $like = '%'.addcslashes($find, '%_\\').'%';

        return AiConversation::where('user_id', $user->id)->whereHas('messages')
            ->when($find !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', $like)->orWhereHas('messages', fn ($q) => $q->where('body', 'like', $like))))
            ->with('course:id,title,title_kh')->orderByDesc('last_message_at')->orderByDesc('id')->limit(self::LISTED)->get()
            ->map(fn (AiConversation $c) => $this->serializeConversation($c));
    }

    public function storeConversation(
        Request $request,
        AiContextService $contextService,
        AiTutorChatService $chatService
    ) {
        $chatService->ensureTablesExist();

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'course_id' => 'nullable|integer',
            'title'     => 'nullable|string|max:120',
            'mode'      => 'nullable|string|in:'.implode(',', array_keys(AiWorkspace::MODES)),
        ]);

        $courseId = isset($data['course_id']) ? (int) $data['course_id'] : null;
        if ($courseId !== null && !$contextService->isCourseEnrolled($user, $courseId)) {
            abort(403, 'You are not enrolled in the selected course.');
        }

        $conversation = AiConversation::create([
            'user_id'         => $user->id,
            'course_id'       => $courseId,
            'title'           => trim((string) ($data['title'] ?? '')) ?: 'ការសន្ទនាថ្មី',
            'mode'            => AiWorkspace::mode($data['mode'] ?? null),
            'last_message_at' => now(),
        ]);

        $conversation->load('course');
        $conversation->setRelation('messages', collect());

        return response()->json([
            'ok'           => true,
            'conversation' => $this->serializeConversation($conversation, $chatService, true),
        ], 201);
    }

    public function showConversation(
        Request $request,
        AiConversation $conversation,
        AiTutorChatService $chatService
    ) {
        $chatService->ensureTablesExist();

        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('view', $conversation);

        $conversation->load([
            'course',
            'messages' => fn ($q) => $q->orderBy('id'),
            'messages.feedbacks' => fn ($q) => $q->where('user_id', $user->id),
        ]);

        return response()->json([
            'ok'           => true,
            'conversation' => $this->serializeConversation($conversation, $chatService, true),
        ]);
    }

    public function destroyConversation(
        Request $request,
        AiConversation $conversation,
        AiTutorChatService $chatService
    ) {
        $chatService->ensureTablesExist();

        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('delete', $conversation);

        $conversation->delete();

        return response()->json([
            'ok' => true,
        ]);
    }

    public function storeMessage(
        Request $request,
        AiConversation $conversation,
        AiContextService $contextService,
        AiTutorChatService $chatService,
        CourseKnowledgeService $knowledge,
        ElmsAiService $elms
    ) {
        $chatService->ensureTablesExist();
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('update', $conversation);

        $data = $request->validate([
            'quick_action' => 'nullable|string|in:explain_lesson,generate_quiz,summarize_topic,give_example',
            'message'      => 'required_without:quick_action|nullable|string|min:2|max:1000',
            'course_id'    => 'nullable|integer',
            'lesson_id'    => 'nullable|integer',
            'lang'         => 'nullable|string|in:km,en',
            'document'      => 'nullable|string|max:'.AiWorkspace::DOCUMENT_LIMIT,
            'document_name' => 'nullable|string|max:160',
            'image'         => 'nullable|string',
            'image_thumb'   => 'nullable|string',
            'model'         => 'nullable|string|in:auto,'.implode(',', array_keys(AiWorkspace::MODELS)),
        ]);
        $image = $data['image'] ?? null;
        if ($image !== null && ! AiWorkspace::isImage($image, 2_000_000)) {
            throw ValidationException::withMessages(['image' => ['រូបភាពនេះមិនអាចប្រើបានទេ។ សូមប្រើ PNG, JPG ឬ WebP។']]);
        }
        $thumb = AiWorkspace::isImage($data['image_thumb'] ?? null, 120_000) ? $data['image_thumb'] : null;
        $mode = AiWorkspace::mode($conversation->mode);
        if (! empty($data['document'])) {
            // A new file replaces the one before it; the chat goes on reading it in later questions.
            $conversation->update(['document' => $chatService->scrubPii((string) $data['document']), 'document_name' => trim((string) ($data['document_name'] ?? '')) ?: 'document']);
        }

        if (isset($data['course_id']) && $data['course_id'] !== null) {
            if (!$contextService->isCourseEnrolled($user, (int) $data['course_id'])) {
                abort(403, 'You are not enrolled in the selected course.');
            }
        }

        $quota = $chatService->getQuotaStatus($user);
        if ($quota['remaining'] <= 0) {
            return response()->json([
                'ok'         => false,
                'error_code' => 'quota_exceeded',
                'message'    => "អ្នកបានប្រើប្រាស់គ្រប់កូតា {$quota['limit']} សារសម្រាប់ថ្ងៃនេះហើយ។ សូមត្រឡប់មកវិញនៅថ្ងៃស្អែក។",
                'quota'      => $quota,
            ], 429);
        }

        $effectiveCourseId = isset($data['course_id']) && $data['course_id'] !== null
            ? (int) $data['course_id']
            : ($conversation->course_id ? (int) $conversation->course_id : null);
        $selectedLessonId = isset($data['lesson_id']) && $data['lesson_id'] !== null
            ? (int) $data['lesson_id']
            : null;

        $context = $contextService->getStudentContext($user, $effectiveCourseId, $selectedLessonId);
        $lang = $data['lang'] ?? 'km';

        if (!empty($data['quick_action'])) {
            if (!$context['has_course'] || empty($context['active_course'])) {
                return response()->json([
                    'ok'         => false,
                    'error_code' => 'no_course',
                    'message'    => 'សូមចុះឈ្មោះ ឬជ្រើសរើសវគ្គសិក្សាជាមុនសិន មុននឹងប្រើសកម្មភាពរហ័ស។',
                ], 422);
            }
            $rawPrompt = $chatService->buildQuickActionMessage(
                (string) $data['quick_action'],
                $context['active_course'],
                $lang
            );
        } else {
            $rawPrompt = trim((string) ($data['message'] ?? ''));
        }

        $cleanPrompt = $chatService->scrubPii($rawPrompt);
        if (mb_strlen($cleanPrompt, 'UTF-8') < 2) {
            throw ValidationException::withMessages([
                'message' => ['សំណួរត្រូវមានយ៉ាងតិច ២ តួអក្សរ។'],
            ]);
        }

        $historyRows = $conversation->messages()
            ->reorder()
            ->orderByDesc('id')
            ->limit(AiTutorChatService::MAX_HISTORY)
            ->get()
            ->reverse()
            ->values();
        // Answers from the student's own records hold scores and a name: they, and the questions they answer, stay here.
        $historyRows = $historyRows
            ->reject(fn (AiMessage $m, int $i) => ($m->role === 'assistant' ? $m : $historyRows->get($i + 1))?->provider === ElmsAiService::PROVIDER)
            ->values()
            ->map(fn (AiMessage $m) => [
                'role' => $m->role,
                'body' => $m->body,
            ])
            ->all();

        $own = empty($data['quick_action']) && $image === null && in_array($mode, ['general', 'tutor'], true) && ! $conversation->document ? $elms->answer($user, $cleanPrompt, $lang) : null;
        if ($own !== null) {
            return $this->reply($conversation, $chatService, $user, $cleanPrompt, $own, null, ['provider' => ElmsAiService::PROVIDER, 'model' => 'records', 'latency_ms' => 1, 'tokens' => null], $effectiveCourseId);
        }

        // Without a chosen course the question is about no course in particular, so none is named to the model.
        $safeCoursePayload = $effectiveCourseId ? $contextService->buildSafeAiCoursePayload($context['active_course'] ?? null) : null;
        $lessonId = $selectedLessonId ?? (empty($data['quick_action']) ? null : ($context['active_course']['lesson_id'] ?? null));
        // A follow-up such as "why?" says little on its own, so the question before it helps the search.
        $before = mb_strlen($cleanPrompt) < 25 ? (string) (collect($historyRows)->where('role', 'user')->last()['body'] ?? '') : '';
        $passages = in_array($mode, AiWorkspace::WITH_LESSONS, true) && ! $conversation->document && $image === null
            ? $knowledge->search($user, trim($before.' '.$cleanPrompt), $effectiveCourseId, $lessonId, ! empty($data['quick_action']) && $lessonId !== null)
            : null;

        try {
            $aiResult = $chatService->generateReply($historyRows, $cleanPrompt, $safeCoursePayload, $passages, $lang, AiWorkspace::prompt($conversation->document ? 'document' : $mode, $conversation->document_name, $conversation->document), $image, $image === null ? AiWorkspace::engine($data['model'] ?? null, $mode, $lang) : null);
        } catch (\RuntimeException $e) {
            // No model can be reached: the student's own lessons can still answer.
            $quoted = $passages ? $elms->fromLessons($passages, $lang) : null;
            if ($quoted !== null) {
                [$answer, $sources] = CourseKnowledgeService::cite($quoted, $passages);

                return $this->reply($conversation, $chatService, $user, $cleanPrompt, $answer, $sources, ['provider' => ElmsAiService::PROVIDER, 'model' => 'lessons', 'latency_ms' => 1, 'tokens' => null], $effectiveCourseId);
            }

            return response()->json([
                'ok'         => false,
                'error_code' => 'provider_unavailable',
                'message'    => 'សេវា AI បច្ចុប្បន្នមិនអាចឆ្លើយតបបានទេ សូមសាកល្បងម្ដងទៀត។',
            ], 503);
        }

        // Outside the lesson workspaces an answer has no lesson sources to name, and says nothing about them.
        [$answer, $sources] = $passages === null ? [$aiResult['body'], null] : CourseKnowledgeService::cite($aiResult['body'], $passages);
        if (! $sources && $passages && ! empty($data['quick_action']) && $lessonId !== null) {
            // The student asked about this very lesson and the model was given its text, even if it forgot the number.
            $sources = CourseKnowledgeService::cite('[1]', $passages)[1];
        }

        return $this->reply($conversation, $chatService, $user, $cleanPrompt, $answer, $sources, $aiResult, $effectiveCourseId, $thumb);
    }

    /** Saves the question with its answer and sends both back. */
    private function reply(AiConversation $conversation, AiTutorChatService $chatService, User $user, string $cleanPrompt, string $answer, ?array $sources, array $aiResult, ?int $effectiveCourseId, ?string $thumb = null)
    {
        [$userMsg, $assistantMsg] = DB::transaction(function () use (
            $conversation,
            $cleanPrompt,
            $aiResult,
            $answer,
            $sources,
            $effectiveCourseId,
            $thumb
        ) {
            $existingCount = $conversation->messages()->count();
            $normalizedTitle = preg_replace('/\s+/u', ' ', $cleanPrompt) ?? $cleanPrompt;
            $shortTitle = mb_strimwidth(trim($normalizedTitle), 0, 80, '…', 'UTF-8');

            $updatePayload = [
                'last_message_at' => now(),
            ];
            if ($existingCount === 0 && $shortTitle !== '') {
                $updatePayload['title'] = $shortTitle;
            }
            if ($effectiveCourseId !== null && $conversation->course_id === null) {
                $updatePayload['course_id'] = $effectiveCourseId;
            }
            $conversation->update($updatePayload);

            $userMsg = AiMessage::create([
                'conversation_id' => $conversation->id,
                'role'            => 'user',
                'body'            => $cleanPrompt,
                'image'           => $thumb,
            ]);

            $assistantMsg = AiMessage::create([
                'conversation_id' => $conversation->id,
                'role'            => 'assistant',
                'body'            => $answer,
                'sources'         => $sources,
                'provider'        => $aiResult['provider'],
                'model'           => $aiResult['model'],
                'latency_ms'      => $aiResult['latency_ms'],
                'tokens'          => $aiResult['tokens'],
            ]);

            return [$userMsg, $assistantMsg];
        });

        $conversation->load('course');
        $userMsg->setRelation('feedbacks', collect());
        $assistantMsg->setRelation('feedbacks', collect());

        return response()->json([
            'ok'                => true,
            'conversation'      => $this->serializeConversation($conversation, $chatService, false),
            'user_message'      => $this->serializeMessage($userMsg, $chatService),
            'assistant_message' => $this->serializeMessage($assistantMsg, $chatService),
            'quota'             => $chatService->getQuotaStatus($user),
        ]);
    }

    public function storeFeedback(Request $request, AiMessage $message, AiTutorChatService $chatService)
    {
        $chatService->ensureTablesExist();
        /** @var User $user */
        $user = $request->user();
        $message->load('conversation');

        abort_if(
            !$message->conversation || (int) $message->conversation->user_id !== (int) $user->id,
            403,
            'Unauthorized.'
        );
        abort_if($message->role !== 'assistant', 422, 'Feedback is only allowed on assistant messages.');

        $data = $request->validate([
            'rating' => 'required|string|in:up,down',
            'note'   => 'nullable|string|max:500',
        ]);

        $fb = AiFeedback::updateOrCreate(
            [
                'message_id' => $message->id,
                'user_id'    => $user->id,
            ],
            [
                'rating' => $data['rating'],
                'note'   => isset($data['note']) ? trim($data['note']) : null,
            ]
        );

        return response()->json([
            'ok'     => true,
            'rating' => $fb->rating,
        ]);
    }

    public function askTutor(Request $request, AiTutorChatService $chatService)
    {
        $request->validate([
            'message'        => 'required|string|min:2|max:2000',
            'context_course' => 'nullable|string|max:255',
            'major'          => 'nullable|string|max:100',
            'lesson'         => 'nullable|string|max:255',
            'progress'       => 'nullable|integer|min:0|max:100',
            // Earlier turns of the dashboard's inline chat, so follow-up questions keep their context.
            'history'        => 'nullable|array|max:12',
            'history.*.role' => 'required|string|in:user,assistant',
            'history.*.body' => 'required|string|max:4000',
        ]);

        $message = $chatService->scrubPii(trim((string) $request->input('message')));
        $course = trim((string) $request->input('context_course', ''));
        $major = trim((string) $request->input('major', ''));
        $lesson = trim((string) $request->input('lesson', ''));

        $safeContext = $course !== ''
            ? [
                'course_title'     => $course,
                'module_title'     => $major !== '' ? $major : null,
                'lesson_title'     => $lesson !== '' ? $lesson : null,
                'progress_percent' => (int) $request->input('progress', 0),
            ]
            : null;

        $history = [];
        foreach ((array) $request->input('history', []) as $turn) {
            $body = $chatService->scrubPii(trim((string) ($turn['body'] ?? '')));
            if ($body !== '') {
                $history[] = [
                    'role' => ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user',
                    'body' => $body,
                ];
            }
        }

        try {
            $aiResult = $chatService->generateReply($history, $message, $safeContext);

            return response()->json([
                'success'  => true,
                'reply'    => $aiResult['body'],
                'html'     => $chatService->renderSafeHtml($aiResult['body']),
                'provider' => $aiResult['provider'],
                'model'    => $aiResult['model'],
            ]);
        } catch (\Throwable $e) {
            Log::warning('AI Tutor endpoint unavailable: ' . $e->getMessage());

            return response()->json([
                'success'    => false,
                'error_code' => 'provider_unavailable',
                'message'    => 'សេវា AI បច្ចុប្បន្នមិនអាចឆ្លើយតបបានទេ សូមសាកល្បងម្ដងទៀត។',
            ], 503);
        }
    }

    protected function serializeConversation(
        AiConversation $conv,
        ?AiTutorChatService $chatService = null,
        bool $includeMessages = false
    ): array {
        $data = [
            'id'              => (int) $conv->id,
            'course_id'       => $conv->course_id ? (int) $conv->course_id : null,
            'course_title'    => $conv->course?->title,
            'course_title_kh' => $conv->course?->title_kh ?: $conv->course?->title,
            'title'           => $conv->title,
            'mode'            => AiWorkspace::mode($conv->mode),
            'document_name'   => $conv->document_name,
            'last_message_at' => $conv->last_message_at?->toIso8601String(),
        ];

        if ($includeMessages) {
            $msgs = $conv->relationLoaded('messages') ? $conv->messages : collect();
            $data['messages'] = $msgs
                ->map(fn (AiMessage $m) => $this->serializeMessage($m, $chatService))
                ->values()
                ->all();
        }

        return $data;
    }

    protected function serializeMessage(AiMessage $msg, AiTutorChatService $chatService): array
    {
        $myRating = null;
        if ($msg->relationLoaded('feedbacks')) {
            $myRating = $msg->feedbacks->first()?->rating;
        }

        return [
            'id'             => (int) $msg->id,
            'role'           => $msg->role,
            'body'           => $msg->body,
            'html'           => $msg->role === 'assistant' ? $chatService->renderSafeHtml($msg->body) : null,
            'sources'        => $msg->sources, // null: an answer from before sources were kept
            'provider'       => $msg->provider,
            'model'          => $msg->model,
            'my_rating'      => $myRating,
            'saved'          => $msg->saved_at !== null,
            'image'          => $msg->role === 'user' ? $msg->image : null,
            'created_at_iso' => $msg->created_at?->toIso8601String(),
        ];
    }
}
