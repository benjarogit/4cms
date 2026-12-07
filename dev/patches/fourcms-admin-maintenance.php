<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require ROOT_PATH . 'admin/admin_global.php';
require ROOT_PATH . 'includes/fourcms-maintenance.php';

fourcmsMaintenanceSchema();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (csrf_check() === false) {
        http_response_code(403);
        exit;
    }
    $action = is_string($_POST['job_action'] ?? null) ? $_POST['job_action'] : '';
    $name = is_string($_POST['job_name'] ?? null) ? $_POST['job_name'] : '';
    $jobs = fourcmsMaintenanceJobs();
    if ($action === 'token') {
        fourcmsMaintenanceToken(true);
    } elseif ($action === 'run_due') {
        foreach (fourcmsMaintenanceDue(5) as $due) {
            fourcmsMaintenanceRun($due);
        }
    } elseif (isset($jobs[$name]) && in_array($action, ['run', 'toggle'], true)) {
        if ($action === 'run') {
            fourcmsMaintenanceRun($name, true);
        } else {
            fourcmsMaintenanceQuery('UPDATE ' . fourcmsMaintenanceTable() . ' SET enabled = 1 - enabled WHERE name = ?', [$name]);
        }
    }
    header('Location: ' . $site_sess->url(ROOT_PATH . 'admin/fourcms-admin-maintenance.php?done=' . urlencode($action), '&'), true, 303);
    exit;
}

$copy = match ($config['language_dir'] ?? '') {
    'deutsch' => ['title' => 'Wartung', 'intro' => 'Geplante Aufträge und der Aufruf für System-Cron.',
        'run' => 'Jetzt ausführen', 'enable' => 'Aktivieren', 'disable' => 'Deaktivieren',
        'last' => 'Zuletzt', 'next' => 'Nächste Ausführung', 'never' => 'noch nie', 'token' => 'Cron-Token',
        'token_new' => 'Neuen Token erzeugen', 'none' => 'Keine Aufträge vorhanden.',
        'hint' => 'Aufruf ohne Sitzung: /cron.php?token=… oder über die Kommandozeile.', 'done' => 'Auftrag ausgeführt.',
        'run_due' => 'Alle fälligen ausführen', 'job' => 'Auftrag', 'jobs' => 'Aufträge', 'status' => 'Status', 'interval' => 'Intervall', 'actions' => 'Aktionen', 'ok' => 'ok', 'error' => 'Fehler', 'last_result' => 'Letztes Ergebnis', 'groups' => ['content' => 'Anzeigen aktualisieren', 'search' => 'Suchindex', 'system' => 'System']],
    'spanish' => ['title' => 'Mantenimiento', 'intro' => 'Tareas programadas y la llamada para cron del sistema.',
        'run' => 'Ejecutar ahora', 'enable' => 'Activar', 'disable' => 'Desactivar',
        'last' => 'Última', 'next' => 'Próxima ejecución', 'never' => 'nunca', 'token' => 'Token de cron',
        'token_new' => 'Generar token nuevo', 'none' => 'No hay tareas.',
        'hint' => 'Llamada sin sesión: /cron.php?token=… o desde la línea de comandos.', 'done' => 'Tarea ejecutada.',
        'run_due' => 'Ejecutar todas las pendientes', 'job' => 'Tarea', 'jobs' => 'Tareas', 'status' => 'Estado', 'interval' => 'Intervalo', 'actions' => 'Acciones', 'ok' => 'ok', 'error' => 'Error', 'last_result' => 'Último resultado', 'groups' => ['content' => 'Actualizar vistas', 'search' => 'Índice de búsqueda', 'system' => 'Sistema']],
    default => ['title' => 'Maintenance', 'intro' => 'Scheduled jobs and the entry for system cron.',
        'run' => 'Run now', 'enable' => 'Enable', 'disable' => 'Disable',
        'last' => 'Last run', 'next' => 'Next run', 'never' => 'never', 'token' => 'Cron token',
        'token_new' => 'Generate new token', 'none' => 'No jobs are registered.',
        'hint' => 'Sessionless call: /cron.php?token=… or use the command line.', 'done' => 'Job finished.',
        'run_due' => 'Run all due jobs', 'job' => 'Job', 'jobs' => 'Jobs', 'status' => 'Status', 'interval' => 'Interval', 'actions' => 'Actions', 'ok' => 'ok', 'error' => 'Error', 'last_result' => 'Last result', 'groups' => ['content' => 'Refresh displays', 'search' => 'Search index', 'system' => 'System']],
};
$escape = 'fourcmsAdminEscape';
$rows = fourcmsMaintenanceQuery('SELECT * FROM ' . fourcmsMaintenanceTable() . ' ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$jobs = fourcmsMaintenanceJobs();
$grouped = [];
foreach ($rows as $row) {
    $group = $jobs[$row['name']]['group'] ?? 'system';
    $grouped[$group][] = $row;
}
$sections = array_intersect_key($copy['groups'], $grouped);
$token = fourcmsMaintenanceToken();
$format = static fn (?int $stamp): string => $stamp === null ? '—'
    : date('d.m.Y H:i', $stamp);

$done = is_string($_GET['done'] ?? null) ? $_GET['done'] : '';
show_admin_header('', ['title' => $copy['title']]);
?>
<p class="fourcms-acp-lead"><?= $escape($copy['intro']) ?></p>
<div class="fourcms-acp-toolbar">
    <span class="fourcms-acp-toolbar-meta"><?= count($rows) ?> <?= $escape($copy['jobs']) ?></span>
    <div class="fourcms-acp-toolbar-actions">
        <form method="post">
            <input type="hidden" name="__csrf" value="<?= $escape(csrf_token()) ?>">
            <button class="btn btn-primary" name="job_action" value="run_due"><?= $escape($copy['run_due']) ?></button>
        </form>
    </div>
</div>
<?php if ($done !== ''): ?>
    <p class="alert alert-success" role="status"><?= $escape($copy['done']) ?></p>
<?php endif; ?>
<?php if (!$rows): ?>
    <section class="fourcms-acp-panel">
        <div class="fourcms-acp-empty">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7v5l3 2"/><circle cx="12" cy="12" r="9"/></svg>
            <p class="fourcms-acp-empty-title"><?= $escape($copy['none']) ?></p>
        </div>
    </section>
<?php else: ?>
    <?php foreach ($sections as $group => $label): ?>
        <section class="fourcms-acp-panel">
            <div class="fourcms-acp-panel-header">
                <h2 class="fourcms-acp-panel-title"><?= $escape($label) ?></h2>
            </div>
            <div class="table-responsive">
                <table class="table fourcms-acp-table" data-responsive>
                    <thead><tr>
                        <th scope="col"><?= $escape($copy['job']) ?></th>
                        <th scope="col"><?= $escape($copy['status']) ?></th>
                        <th scope="col"><?= $escape($copy['last']) ?></th>
                        <th scope="col"><?= $escape($copy['next']) ?></th>
                        <th scope="col"><?= $escape($copy['interval']) ?></th>
                        <th scope="col" class="fourcms-acp-cell-actions"><?= $escape($copy['actions']) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($grouped[$group] as $row):
                        $job = $jobs[$row['name']] ?? null; ?>
                        <tr>
                            <th scope="row" class="fourcms-acp-cell-primary" data-label="<?= $escape($copy['job']) ?>"><?= $escape($job ? fourcmsMaintenanceLabel($job) : $row['name']) ?></th>
                            <td data-label="<?= $escape($copy['status']) ?>">
                                <span class="badge <?= $row['last_status'] === 'ok' ? 'bg-success-lt' : ($row['last_status'] === 'error' ? 'bg-danger-lt' : 'bg-secondary-lt') ?>">
                                    <?= $escape($row['last_status'] === 'ok' ? $copy['ok'] : ($row['last_status'] === 'error' ? $copy['error'] : '—')) ?>
                                </span>
                                <?php if (!$row['enabled']): ?><span class="badge bg-warning-lt"><?= $escape($copy['disable']) ?></span><?php endif; ?>
                            </td>
                            <td data-label="<?= $escape($copy['last']) ?>" class="text-nowrap"><?= $escape($format($row['last_run'] === null ? null : (int) $row['last_run'])) ?></td>
                            <td data-label="<?= $escape($copy['next']) ?>" class="text-nowrap"><?= $escape($format($row['next_run'] === null ? null : (int) $row['next_run'])) ?></td>
                            <td data-label="<?= $escape($copy['interval']) ?>" class="text-nowrap"><?= (int) $row['interval_seconds'] ?> s</td>
                            <td class="fourcms-acp-cell-actions" data-label="<?= $escape($copy['actions']) ?>">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="__csrf" value="<?= $escape(csrf_token()) ?>">
                                    <input type="hidden" name="job_name" value="<?= $escape($row['name']) ?>">
                                    <button class="btn btn-sm btn-primary" name="job_action" value="run"><?= $escape($copy['run']) ?></button>
                                </form>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="__csrf" value="<?= $escape(csrf_token()) ?>">
                                    <input type="hidden" name="job_name" value="<?= $escape($row['name']) ?>">
                                    <button class="btn btn-sm btn-outline-secondary" name="job_action" value="toggle"><?= $escape($row['enabled'] ? $copy['disable'] : $copy['enable']) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
<section class="fourcms-acp-panel">
    <div class="fourcms-acp-panel-header">
        <h2 class="fourcms-acp-panel-title"><?= $escape($copy['token']) ?></h2>
    </div>
    <div class="fourcms-acp-panel-body">
        <p class="mb-2"><code><?= $escape($token) ?></code></p>
        <form method="post" class="mb-2">
            <input type="hidden" name="__csrf" value="<?= $escape(csrf_token()) ?>">
            <button class="btn btn-sm btn-outline-secondary" name="job_action" value="token"><?= $escape($copy['token_new']) ?></button>
        </form>
        <p class="text-secondary mb-0"><?= $escape($copy['hint']) ?></p>
        <?php if ($rows && $rows[0]['last_message']): ?>
            <p class="text-secondary mt-3 mb-0"><strong><?= $escape($copy['last_result']) ?>:</strong> <code><?= $escape($rows[0]['last_message']) ?></code></p>
        <?php endif; ?>
    </div>
</section>
<?php show_admin_footer();
