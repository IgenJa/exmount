<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function calendar_month_matrix(DateTime $month): array
{
    $start = (clone $month)->modify('first day of this month')->setTime(0, 0);
    $end = (clone $month)->modify('last day of this month')->setTime(0, 0);
    $gridStart = clone $start;
    $shift = (int) $gridStart->format('N') - 1;
    if ($shift > 0) {
        $gridStart->modify('-' . $shift . ' days');
    }
    $gridEnd = clone $end;
    $endShift = 7 - (int) $gridEnd->format('N');
    if ($endShift < 7) {
        $gridEnd->modify('+' . $endShift . ' days');
    }
    $weeks = [];
    $cursor = clone $gridStart;
    while ($cursor <= $gridEnd) {
        $week = [];
        for ($i = 0; $i < 7; $i++) {
            $week[] = [
                'date' => $cursor->format('Y-m-d'),
                'day' => (int) $cursor->format('j'),
                'in_month' => $cursor->format('Y-m') === $month->format('Y-m'),
            ];
            $cursor->modify('+1 day');
        }
        $weeks[] = $week;
    }
    return $weeks;
}

function week_dates(DateTime $day): array
{
    $start = clone $day;
    $start->setTime(0, 0);
    $shift = (int) $start->format('N') - 1;
    if ($shift > 0) {
        $start->modify('-' . $shift . ' days');
    }
    $dates = [];
    for ($i = 0; $i < 7; $i++) {
        $dates[] = $start->format('Y-m-d');
        $start->modify('+1 day');
    }
    return $dates;
}

function parse_calendar_date(?string $value): DateTime
{
    if ($value && valid_date($value)) {
        return new DateTime($value, app_timezone());
    }
    return now_local();
}

function group_sessions_by_date(array $sessions): array
{
    $grouped = [];
    foreach ($sessions as $session) {
        $grouped[$session['session_date']][] = $session;
    }
    return $grouped;
}
