<?php

/** Compare two seven-day windows in the member's calendar. */
function getMoodWeekTrend(array $entries, string $userDate): array
{
    $today = new DateTimeImmutable($userDate);
    $recentStart = $today->modify('-6 days')->format('Y-m-d');
    $previousStart = $today->modify('-13 days')->format('Y-m-d');
    $recent = [];
    $previous = [];
    foreach ($entries as $entry) {
        $date = $entry['user_date'];
        if ($date >= $recentStart && $date <= $userDate) {
            $recent[] = (int) $entry['mood_level'];
        } elseif ($date >= $previousStart && $date < $recentStart) {
            $previous[] = (int) $entry['mood_level'];
        }
    }

    $recentCount = count($recent);
    $previousCount = count($previous);
    if ($recentCount < 3 || $previousCount < 3) {
        return ['state' => 'insufficient', 'value' => 0, 'recent' => $recentCount, 'previous' => $previousCount];
    }

    $value = round(array_sum($recent) / $recentCount - array_sum($previous) / $previousCount, 1);
    $state = $value > 0.5 ? 'up' : ($value < -0.5 ? 'down' : 'stable');
    return ['state' => $state, 'value' => $value, 'recent' => $recentCount, 'previous' => $previousCount];
}
