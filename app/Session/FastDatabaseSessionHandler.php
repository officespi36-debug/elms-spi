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
    public function write($sessionId, $data): bool
    {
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
