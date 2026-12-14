<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database-backed Helpful votes, thread likes and unique views for the
 * student Discussions module.
 *
 * Counters are changed with the base query builder (not Eloquent) so that
 * votes and views never touch updated_at, which the UI shows as the
 * "answered ..." time.
 *
 * Every toggle is race-safe: a counter moves only when a row was really
 * inserted (insertOrIgnore → INSERT IGNORE / ON CONFLICT DO NOTHING) or
 * really deleted, so double clicks and parallel requests cannot drift it.
 */
class DiscussionEngagementService
{
    public const VOTES_TABLE = 'student_question_votes';
    public const LIKES_TABLE = 'discussion_thread_likes';
    public const VIEWS_TABLE = 'discussion_views';

    /** @var array<string, bool> */
    private static array $tableReady = [];

    public function ready(string $table): bool
    {
        return self::$tableReady[$table] ??= Schema::hasTable($table);
    }

    /**
     * @param  array<int, int>  $questionIds
     * @return array<int, true>  question ids the user marked helpful, as a set
     */
    public function votedQuestionIds(int $userId, array $questionIds): array
    {
        return $this->idSet(self::VOTES_TABLE, 'question_id', $userId, $questionIds);
    }

    /**
     * @param  array<int, int>  $threadIds
     * @return array<int, true>  thread ids the user liked, as a set
     */
    public function likedThreadIds(int $userId, array $threadIds): array
    {
        return $this->idSet(self::LIKES_TABLE, 'thread_id', $userId, $threadIds);
    }

    /**
     * Toggle the user's Helpful vote on a question.
     *
     * $legacySessionVote: the user voted under the old session-only system,
     * so helpful_votes already counts them; record the row without counting
     * them a second time.
     *
     * @return array{helpful: bool, helpful_votes: int}
     */
    public function toggleHelpful(int $questionId, int $userId, bool $legacySessionVote = false): array
    {
        $deleted = DB::table(self::VOTES_TABLE)
            ->where('question_id', $questionId)
            ->where('user_id', $userId)
            ->delete();

        if ($deleted > 0) {
            $this->decrementCounter('student_questions', $questionId, 'helpful_votes');
            $helpful = false;
        } else {
            $now = Carbon::now();
            $inserted = DB::table(self::VOTES_TABLE)->insertOrIgnore([
                'question_id' => $questionId,
                'user_id'     => $userId,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            if ($inserted > 0 && !$legacySessionVote) {
                DB::table('student_questions')->where('id', $questionId)->increment('helpful_votes');
            }
            $helpful = true;
        }

        return [
            'helpful'       => $helpful,
            'helpful_votes' => (int) DB::table('student_questions')->where('id', $questionId)->value('helpful_votes'),
        ];
    }

    /**
     * Toggle the user's like on a discussion thread.
     *
     * @return array{liked: bool, likes_count: int}
     */
    public function toggleThreadLike(int $threadId, int $userId): array
    {
        $deleted = DB::table(self::LIKES_TABLE)
            ->where('thread_id', $threadId)
            ->where('user_id', $userId)
            ->delete();

        if ($deleted > 0) {
            $this->decrementCounter('discussion_threads', $threadId, 'likes_count');
            $liked = false;
        } else {
            $now = Carbon::now();
            $inserted = DB::table(self::LIKES_TABLE)->insertOrIgnore([
                'thread_id'  => $threadId,
                'user_id'    => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($inserted > 0) {
                DB::table('discussion_threads')->where('id', $threadId)->increment('likes_count');
            }
            $liked = true;
        }

        return [
            'liked'       => $liked,
            'likes_count' => (int) DB::table('discussion_threads')->where('id', $threadId)->value('likes_count'),
        ];
    }

    /**
     * Count the user as a viewer of a question or thread, once per user.
     *
     * @param  'question'|'thread'  $type
     * @return array{counted: bool, views: int}
     */
    public function recordView(string $type, int $id, int $userId): array
    {
        $table = $type === 'thread' ? 'discussion_threads' : 'student_questions';
        $counted = false;

        if ($this->ready(self::VIEWS_TABLE)) {
            $now = Carbon::now();
            $inserted = DB::table(self::VIEWS_TABLE)->insertOrIgnore([
                'viewable_type' => $type,
                'viewable_id'   => $id,
                'user_id'       => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            if ($inserted > 0) {
                DB::table($table)->where('id', $id)->increment('views_count');
                $counted = true;
            }
        }

        return [
            'counted' => $counted,
            'views'   => (int) DB::table($table)->where('id', $id)->value('views_count'),
        ];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, true>
     */
    private function idSet(string $table, string $column, int $userId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === [] || !$this->ready($table)) {
            return [];
        }

        $set = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            DB::table($table)
                ->where('user_id', $userId)
                ->whereIn($column, $chunk)
                ->pluck($column)
                ->each(function ($id) use (&$set) {
                    $set[(int) $id] = true;
                });
        }

        return $set;
    }

    private function decrementCounter(string $table, int $id, string $column): void
    {
        DB::table($table)->where('id', $id)->where($column, '>', 0)->decrement($column);
    }
}
