<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function render_availability(array $row, string $kind): void
{
    $state = availability_state($row, $kind);
    echo '<span class="badge avail-' . e($state) . '">' . e(availability_label($state)) . '</span>';
}

function render_training_list(array $sessions): void
{
    if ($sessions === []) {
        echo '<p class="empty">Nincs a feltételeknek megfelelő edzés.</p>';
        return;
    }
    echo '<div class="session-list">';
    foreach ($sessions as $session) {
        $state = availability_state($session, 'training');
        echo '<article class="session-row">';
        echo '<div class="session-when"><span class="session-date">' . e(format_date($session['session_date'])) . '</span>';
        echo '<span class="session-time">' . e(format_time($session['start_time'])) . '–' . e(format_time($session['end_time'])) . '</span></div>';
        echo '<div class="session-main"><h2><a href="' . e(url('edzes.php?id=' . (int) $session['id'])) . '">' . e($session['name']) . '</a></h2>';
        echo '<p class="session-meta">' . e(label_of(skill_levels(), $session['skill_level'])) . ' · ' . e(label_of(audiences(), $session['target_audience']));
        if (!empty($session['age_groups'])) {
            $names = array_map(static fn (array $group): string => $group['name'], $session['age_groups']);
            echo ' · ' . e(implode(', ', $names));
        }
        if (!empty($session['instructor_name'])) {
            echo ' · Oktató: ' . e($session['instructor_name']);
        }
        echo '</p></div>';
        echo '<div class="session-side">';
        render_availability($session, 'training');
        echo '<span class="places">' . (int) $session['remaining_places'] . ' szabad hely</span>';
        echo '<span class="fee">' . e(format_money($session['fee_amount'])) . '</span>';
        if ($state === 'open' || $state === 'few') {
            echo '<a class="button" href="' . e(url('jelentkezes.php?id=' . (int) $session['id'])) . '">Jelentkezés</a>';
        }
        echo '</div></article>';
    }
    echo '</div>';
}

function render_program_list(array $programs): void
{
    if ($programs === []) {
        echo '<p class="empty">Jelenleg nincs meghirdetett program.</p>';
        return;
    }
    echo '<div class="program-list">';
    foreach ($programs as $program) {
        echo '<article class="program-row">';
        if (!empty($program['cover_image'])) {
            echo '<img src="' . e(url($program['cover_image'])) . '" alt="" loading="lazy">';
        }
        echo '<div><p class="kicker">' . ($program['program_type'] === 'esemeny' ? 'Esemény' : 'Program') . '</p>';
        echo '<h3><a href="' . e(url('program.php?id=' . (int) $program['id'])) . '">' . e($program['name']) . '</a></h3>';
        echo '<p>' . e($program['short_description']) . '</p>';
        echo '<p class="session-meta">' . e(format_datetime($program['starts_at'] ?? '')) . '</p></div>';
        echo '<div class="session-side">';
        render_availability($program, 'program');
        echo '<span class="places">' . (int) $program['remaining_places'] . ' szabad hely</span>';
        echo '</div></article>';
    }
    echo '</div>';
}

function field(string $id, string $label, string $type, string $name, mixed $value, bool $required = false, string $extra = ''): void
{
    echo '<label class="field" for="' . e($id) . '"><span>' . e($label) . ($required ? ' *' : '') . '</span>';
    echo '<input id="' . e($id) . '" type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . ($required ? ' required' : '') . ' ' . $extra . '>';
    echo '</label>';
}
