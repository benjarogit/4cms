<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsAdminDateOffset(): int
{
    return defined('TIME_OFFSET') ? (int) (3600 * TIME_OFFSET) : 0;
}

function fourcmsAdminDateZone(): string
{
    $zone = date_default_timezone_get();
    $offset = fourcmsAdminDateOffset();
    return $offset === 0 ? $zone : sprintf('%s (%+g h)', $zone, $offset / 3600);
}

function fourcmsAdminNormalizeEditorTime(string $value): string
{
    if (!preg_match('/\A([0-9]{4}-[0-9]{2}-[0-9]{2})T([0-9]{2}:[0-9]{2})(:[0-9]{2})?\z/', $value, $parts)) {
        return $value;
    }
    return $parts[1] . ' ' . $parts[2] . ($parts[3] ?? ':00');
}

/** @return array{0: string, 1: string} Native control type and its value. */
function fourcmsAdminEditorTimeInput(string $value, bool $invalid = false): array
{
    if ($invalid || ($value !== '' && !preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}[ T][0-9]{2}:[0-9]{2}(?::[0-9]{2})?\z/', $value))) {
        return ['text', $value];
    }
    return ['datetime-local', str_replace(' ', 'T', $value)];
}

function fourcmsAdminCalendarDay(string $value): ?DateTimeImmutable
{
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
        return null;
    }
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    return $day && $day->format('Y-m-d') === $value ? $day : null;
}

/**
 * Compare local calendar bounds within each constant-offset part of the timeline.
 * A clock rollback across midnight may split one calendar day into two intervals.
 *
 * @return list<array{0: int, 1: int}>
 */
function fourcmsAdminCalendarIntervals(?int $fromDay, ?int $untilDay, int $from, int $until, DateTimeZone $zone, int $offset): array
{
    if ($fromDay !== null) {
        $from = max($from, $fromDay - $offset - 86400);
    }
    if ($untilDay !== null) {
        $until = min($until, $untilDay - $offset + 86400);
    }
    if ($from >= $until) {
        return [];
    }
    $transitions = $zone->getTransitions($from + $offset, $until + $offset)
        ?: [['ts' => $from + $offset, 'offset' => $zone->getOffset(new DateTimeImmutable('@' . ($from + $offset)))]];
    $intervals = [];
    foreach ($transitions as $index => $transition) {
        $localOffset = $transition['offset'] + $offset;
        $first = max($transition['ts'] - $offset, $fromDay === null ? $from : $fromDay - $localOffset);
        $next = isset($transitions[$index + 1]) ? $transitions[$index + 1]['ts'] - $offset : $until;
        $last = min($next, $untilDay === null ? $until : $untilDay - $localOffset);
        if ($first >= $last) {
            continue;
        }
        $previous = array_key_last($intervals);
        if ($previous !== null && $intervals[$previous][1] === $first) {
            $intervals[$previous][1] = $last;
        } else {
            $intervals[] = [$first, $last];
        }
    }
    return $intervals;
}

function fourcmsAdminPreciseDate(string $value, DateTimeZone $zone, int $offset, ?callable $legacyTimestamp): ?int
{
    $value = str_replace('T', ' ', $value);
    $format = strlen($value) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
    $date = DateTimeImmutable::createFromFormat(
        '!' . $format, $value, $legacyTimestamp === null ? $zone : new DateTimeZone('UTC'),
    );
    if (!$date || $date->format($format) !== $value) {
        return null;
    }
    $time = $legacyTimestamp === null ? $date->getTimestamp() - $offset : $legacyTimestamp($date->format('Y-m-d H:i:s'));
    return $time !== null && $time >= 0 && $time <= 4294967295 ? $time : null;
}

function fourcmsAdminDateCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'from' => 'Von', 'until' => 'Bis einschließlich', 'after_time' => 'Nach', 'before_time' => 'Vor',
            'zone' => 'Kalendertage in %s.', 'legacy_zone' => 'Uhrzeiten in bestehenden Filtern nutzen die Datenbank-Zeitzone.', 'date_error' => 'Gib ein gültiges Datum ein.',
            'order_error' => 'Das Ende muss nach dem Beginn liegen oder denselben Kalendertag einschließen.',
        ],
        'es' => [
            'from' => 'Desde', 'until' => 'Hasta inclusive', 'after_time' => 'Después de', 'before_time' => 'Antes de',
            'zone' => 'Días naturales en %s.', 'legacy_zone' => 'Las horas de los filtros existentes usan la zona horaria de la base de datos.', 'date_error' => 'Introduce una fecha válida.',
            'order_error' => 'El final debe ser posterior al inicio o incluir el mismo día.',
        ],
        default => [
            'from' => 'From', 'until' => 'Through', 'after_time' => 'After', 'before_time' => 'Before',
            'zone' => 'Calendar dates in %s.', 'legacy_zone' => 'Times in existing filters use the database time zone.', 'date_error' => 'Enter a valid date.',
            'order_error' => 'The end must follow the start or include the same calendar day.',
        ],
    };
}

/** @param array{0: string, 1: string} $fields
 *  @return array{values: array, intervals: array, errors: array}
 */
function fourcmsAdminDateRange(
    array $input, ?callable $legacyTimestamp = null, array $fields = ['dateafter', 'datebefore'],
): array {
    [$startField, $endField] = $fields;
    $copy = fourcmsAdminDateCopy();
    $zone = new DateTimeZone(date_default_timezone_get());
    $offset = fourcmsAdminDateOffset();
    $limit = 4294967296;
    $fromDay = $untilDay = null;
    $from = 0;
    $until = $limit;
    $values = $errors = [];
    foreach ([$startField => false, $endField => true] as $field => $upper) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || strlen($value) > 19 || !preg_match('//u', $value) || str_contains($value, "\0")) {
            $errors[$field] = $copy['date_error'];
            $value = '';
        }
        $values[$field] = trim($value);
        if ($values[$field] === '') {
            continue;
        }
        $day = fourcmsAdminCalendarDay($values[$field]);
        if ($day !== null) {
            $start = $day->getTimestamp();
            $end = $day->modify('+1 day')->getTimestamp();
            if (fourcmsAdminCalendarIntervals($start, $end, 0, $limit, $zone, $offset) === []) {
                $errors[$field] = $copy['date_error'];
            } elseif ($upper) {
                $untilDay = $end;
            } else {
                $fromDay = $start;
            }
            continue;
        }
        $time = fourcmsAdminPreciseDate($values[$field], $zone, $offset, $legacyTimestamp);
        if ($time === null) {
            $errors[$field] = $copy['date_error'];
        } elseif ($upper) {
            $until = $time;
        } else {
            $from = $time + 1;
        }
    }

    $intervals = [];
    if ($errors === [] && ($values[$startField] !== '' || $values[$endField] !== '')) {
        $intervals = fourcmsAdminCalendarIntervals($fromDay, $untilDay, $from, $until, $zone, $offset);
        $orderedTimes = $fromDay === null && $untilDay === null && $from - 1 <= $until;
        if ($intervals === [] && !$orderedTimes && $values[$startField] !== '' && $values[$endField] !== '') {
            $errors[$endField] = $copy['order_error'];
        }
        // An exclusive time at the edge of storage can validly match nothing.
        if ($intervals === [] && $errors === []) {
            $intervals = [[0, 0]];
        }
    }
    return ['values' => $values, 'intervals' => $intervals, 'errors' => $errors];
}

function fourcmsAdminDateCondition(string $column, array $intervals): string
{
    return '(' . implode(' OR ', array_fill(0, count($intervals), "($column >= ? AND $column < ?)")) . ')';
}

function fourcmsAdminDateLabels(string $group, array $filters, array $fields = ['dateafter', 'datebefore']): array
{
    $copy = fourcmsAdminDateCopy();
    $labels = [];
    foreach ([$fields[0] => ['from', 'after_time'], $fields[1] => ['until', 'before_time']] as $name => [$day, $time]) {
        $label = preg_match('/[ T][0-9]{2}:[0-9]{2}/', $filters[$name] ?? '') ? $time : $day;
        $labels[$name] = $group . ' · ' . $copy[$label];
    }
    return $labels;
}

function fourcmsAdminDateFields(
    string $prefix, string $group, array $filters, array $errors, bool $databaseTimes = false,
    array $fields = ['dateafter', 'datebefore'],
): void {
    $copy = fourcmsAdminDateCopy();
    $labels = fourcmsAdminDateLabels($group, $filters, $fields);
    $escape = 'fourcmsAdminEscape';
    $hint = $prefix . 'date-range-hint';
    $zoneHint = sprintf($copy['zone'], fourcmsAdminDateZone());
    if ($databaseTimes && (strlen($filters[$fields[0]] ?? '') > 10 || strlen($filters[$fields[1]] ?? '') > 10)) {
        $zoneHint .= ' ' . $copy['legacy_zone'];
    }
    ?>
    <fieldset class="m-0 p-0 border-0" aria-describedby="<?= $escape($hint) ?>">
        <legend class="form-label mb-2"><?= $escape($group) ?></legend>
        <div class="row g-2">
            <?php foreach ($labels as $name => $label):
                $value = $filters[$name] ?? '';
                $error = $errors[$name] ?? null;
                $id = $prefix . $name;
                $type = $value === '' || (fourcmsAdminCalendarDay($value) !== null && !str_starts_with($value, '0000-')) ? 'date' : 'text';
                if ($type === 'text' && $error === null) {
                    $type = 'datetime-local';
                    $value = str_replace(' ', 'T', $value);
                }
                $shortLabel = substr($label, strlen($group . ' · '));
                ?>
                <div class="col-12 col-sm-6">
                    <label class="form-label" for="<?= $escape($id) ?>"><?= $escape($shortLabel) ?></label>
                    <input class="form-control<?= $error !== null ? ' is-invalid' : '' ?>" type="<?= $type ?>"
                        id="<?= $escape($id) ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"
                        <?= $type === 'datetime-local' ? 'step="1"' : '' ?>
                        <?= $error !== null ? 'aria-invalid="true"' : '' ?>
                        aria-describedby="<?= $escape($hint . ($error !== null ? ' ' . $id . '-error' : '')) ?>">
                    <?php if ($error !== null): ?>
                        <p class="invalid-feedback d-block mb-0" id="<?= $escape($id) ?>-error"><?= $escape($error) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="form-hint mb-0" id="<?= $escape($hint) ?>"><?= $escape($zoneHint) ?></p>
    </fieldset>
    <?php
}
