<?php
/** Member safety settings and the private report queue. */
require_once __DIR__ . '/functions.php';

function ensureSafetyTables(): void {
    static $ready = false;
    if ($ready) return;
    dbQuery("CREATE TABLE IF NOT EXISTS kinto_safety_controls (
        user_id INT UNSIGNED NOT NULL,
        kind VARCHAR(32) NOT NULL,
        target_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (user_id, kind, target_id),
        CONSTRAINT fk_safety_actor FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    dbQuery("CREATE TABLE IF NOT EXISTS kinto_safety_reports (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        reporter_id INT UNSIGNED NULL,
        kind ENUM('message', 'jar') NOT NULL,
        content_id INT UNSIGNED NOT NULL,
        author_id INT UNSIGNED NOT NULL,
        circle_id INT UNSIGNED NULL,
        excerpt TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_at DATETIME NULL,
        UNIQUE KEY unique_safety_report (reporter_id, kind, content_id),
        CONSTRAINT fk_safety_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $column = dbFetchOne("SHOW COLUMNS FROM kinto_safety_controls LIKE 'kind'");
    if (str_starts_with((string) ($column['Type'] ?? ''), 'enum')) {
        dbQuery("ALTER TABLE kinto_safety_controls MODIFY kind VARCHAR(32) NOT NULL");
    }
    $ready = true;
}

function hasBlockedContact(int $a, int $b): bool {
    if ($a < 1 || $b < 1 || $a === $b) return false;
    ensureSafetyTables();
    return (bool) dbFetchOne('SELECT 1 FROM kinto_safety_controls WHERE kind = ? AND
        ((user_id = ? AND target_id = ?) OR (user_id = ? AND target_id = ?)) LIMIT 1',
        ['block', $a, $b, $b, $a]);
}

function canNotifyCircleMember(int $member, int $sender, int $circle, bool $mentioned = false): bool {
    ensureSafetyTables();
    if (hasBlockedContact($member, $sender)) return false;
    $preferences = array_column(dbFetchAll(
        "SELECT kind FROM kinto_safety_controls WHERE user_id = ? AND
         ((target_id = ? AND kind IN ('mute_circle', 'mentions_only')) OR (target_id = 0 AND kind = 'circle_quiet_hours'))",
        [$member, $circle]
    ), 'kind');
    if (in_array('mute_circle', $preferences, true) || (!$mentioned && in_array('mentions_only', $preferences, true))) return false;
    if (!in_array('circle_quiet_hours', $preferences, true)) return true;
    $local = new DateTimeImmutable('now', new DateTimeZone(getUserTimezone($member)));
    $hour = (int) $local->format('G');
    return $hour >= 8 && $hour < 22;
}

/** The caller supplies trusted SQL column expressions and a verified viewer ID. */
function circleVisibilitySql(int $viewer, string $author = 'cm.user_id'): string {
    ensureSafetyTables();
    return "NOT EXISTS (SELECT 1 FROM kinto_safety_controls sc WHERE sc.kind = 'block'
        AND ((sc.user_id = $viewer AND sc.target_id = $author) OR (sc.target_id = $viewer AND sc.user_id = $author)))";
}
