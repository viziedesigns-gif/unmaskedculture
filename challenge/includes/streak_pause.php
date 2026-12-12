<?php
/** A pause covers full local calendar dates. Logs remain available during a pause. */
function ensureStreakPauseTable(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        dbQuery("CREATE TABLE IF NOT EXISTS user_streak_pause_days (
            user_id INT UNSIGNED NOT NULL,
            user_date DATE NOT NULL,
            PRIMARY KEY (user_id, user_date),
            CONSTRAINT fk_streak_pause_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        return $ready = true;
    } catch (PDOException $error) {
        error_log('Streak pause is unavailable.');
        return $ready = false;
    }
}

function isStreakPausedOn(int $userId, string $date): bool {
    return ensureStreakPauseTable() && (bool) dbFetchOne(
        'SELECT 1 FROM user_streak_pause_days WHERE user_id = ? AND user_date = ?', [$userId, $date]
    );
}

/** Last date in the active, contiguous rest period. */
function getActiveStreakPauseEnd(int $userId, string $date): ?string {
    if (!ensureStreakPauseTable()) return null;
    $days = dbFetchAll('SELECT user_date FROM user_streak_pause_days WHERE user_id = ? AND user_date >= ? ORDER BY user_date', [$userId, $date]);
    $next = new DateTimeImmutable($date);
    $end = null;
    foreach ($days as $day) {
        if ($day['user_date'] !== $next->format('Y-m-d')) break;
        $end = $day['user_date'];
        $next = $next->modify('+1 day');
    }
    return $end;
}

/** Missed days strictly between two dates, excluding scheduled rest days. */
function getStreakGap(int $userId, string $last, string $date): array {
    if ($date <= $last) return ['count' => 0, 'first' => null];
    $start = (new DateTimeImmutable($last))->modify('+1 day');
    $end = new DateTimeImmutable($date);
    $count = (int) $end->diff($start)->days;
    if ($count === 0) return ['count' => 0, 'first' => null];

    $paused = [];
    if (ensureStreakPauseTable()) {
        $dates = dbFetchAll(
            'SELECT user_date FROM user_streak_pause_days WHERE user_id = ? AND user_date > ? AND user_date < ?',
            [$userId, $last, $date]
        );
        $paused = array_fill_keys(array_column($dates, 'user_date'), true);
    }
    $count -= count($paused);
    if ($count <= 0) return ['count' => 0, 'first' => null];
    while (isset($paused[$start->format('Y-m-d')])) $start = $start->modify('+1 day');
    return ['count' => $count, 'first' => $start->format('Y-m-d')];
}
