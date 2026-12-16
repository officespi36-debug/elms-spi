<?php

namespace App\Session;

use Illuminate\Session\DatabaseSessionHandler;

/**
 * Database sessions without two wasted round-trips (~143 ms each on production).
 *
 * Laravel's handler re-reads the row before writing whenever it does not know the
 * row exists, which is always the case right after login/logout gives the session a
 * new random id: SELECT then INSERT. It also sends a DELETE for an id that was never
 * stored (regenerate() followed by Auth::login()).
 *
 * Here a session that is not known to exist is inserted directly; if the row did
 * exist after all, performInsert() catches the duplicate key and updates instead,
 * so the result is the same as before.
 */
class FastDatabaseSessionHandler extends DatabaseSessionHandler
{
    /**
     * Laravel also rewrites the row at the end of every request, even when nothing in the
     * session changed (most Inertia page visits), just to move last_activity forward. Here an
     * unchanged session is rewritten only when last_activity is older than this many seconds,
     * which saves one database round-trip on most clicks. The session lifetime is counted in
     * minutes, so this does not shorten it, and "last active" stays accurate to two minutes.
     */
    private const TOUCH_INTERVAL_SECONDS = 120;

    /** The session as read at the start of this request: id, decoded data, last_activity. */
    private ?string $readId = null;
    private ?string $readData = null;
    private int $readActivity = 0;

    public function read($sessionId): string|false
    {
        // Same as the parent, but it remembers what was read so write() can skip a no-op update.
        $session = (object) $this->getQuery()->find($sessionId);

        if ($this->expired($session)) {
            $this->exists = true;

            return '';
        }

        if (isset($session->payload)) {
            $this->exists = true;
            $data = base64_decode($session->payload);
            $this->readId = (string) $sessionId;
            $this->readData = $data;
            $this->readActivity = (int) ($session->last_activity ?? 0);

            return $data;
        }

        return '';
    }

    public function write($sessionId, $data): bool
    {
        if ($this->exists
            && $this->readId !== null
            && (string) $sessionId === $this->readId
            && $data === $this->readData
            && $this->currentTime() - $this->readActivity < self::TOUCH_INTERVAL_SECONDS) {
            return true;
        }

        $payload = $this->getDefaultPayload($data);

        if ($this->exists) {
            $this->performUpdate($sessionId, $payload);
        } else {
            $this->performInsert($sessionId, $payload);
        }

        return $this->exists = true;
    }

    public function destroy($sessionId): bool
    {
        // exists === false: this id was not found when the session started, or it was
        // generated during this request and not written yet - there is no row to delete.
        if ($this->exists === false) {
            return true;
        }

        return parent::destroy($sessionId);
    }
}
