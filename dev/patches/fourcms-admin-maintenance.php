<?php

define('IN_CP', 1);
define('ROOT_PATH', './../');
require ROOT_PATH . 'admin/admin_global.php';
require ROOT_PATH . 'includes/fourcms-maintenance.php';

fourcmsMaintenanceSchema();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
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
        'run_due' => 'Alle fälligen ausführen', 'groups' => ['content' => 'Anzeigen aktualisieren', 'search' => 'Suchindex', 'system' => 'System']],
    'spanish' => ['title' => 'Mantenimiento', 'intro' => 'Tareas programadas y la llamada para cron del sistema.',
        'run' => 'Ejecutar ahora', 'enable' => 'Activar', 'disable' => 'Desactivar',
        'last' => 'Última', 'next' => 'Próxima ejecución', 'never' => 'nunca', 'token' => 'Token de cron',
        'token_new' => 'Generar token nuevo', 'none' => 'No hay tareas.',
        'hint' => 'Llamada sin sesión: /cron.php?token=… o desde la línea de comandos.', 'done' => 'Tarea ejecutada.',
        'run_due' => 'Ejecutar todas las pendientes', 'groups' => ['content' => 'Actualizar vistas', 'search' => 'Índice de búsqueda', 'system' => 'Sistema']],
    default => ['title' => 'Maintenance', 'intro' => 'Scheduled jobs and the entry for system cron.',
        'run' => 'Run now', 'enable' => 'Enable', 'disable' => 'Disable',
        'last' => 'Last run', 'next' => 'Next run', 'never' => 'never', 'token' => 'Cron token',
        'token_new' => 'Generate new token', 'none' => 'No jobs are registered.',
        'hint' => 'Sessionless call: /cron.php?token=… or use the command line.', 'done' => 'Job finished.',
        'run_due' => 'Run all due jobs', 'groups' => ['content' => 'Refresh displays', 'search' => 'Search index', 'system' => 'System']],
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
<div class="card">
    <div class="card-body">
        <p class="text-secondary"><?= $escape($copy['intro']) ?></p>
        <?php if ($done !== ''): ?>
            <p class="alert alert-success" role="status"><?= $escape($copy['done']) ?></p>
        <?php endif; ?>
        <form method="post" class="mb-3">
            <button class="btn btn-primary" name="job_action" value="run_due"><?= $escape($copy['run_due']) ?></button>
        </form>
        <?php if (!$rows): ?>
            <p><?= $escape($copy['none']) ?></p>
        <?php else: ?>
            <?php foreach ($sections as $group => $label): ?>
            <h2 class="h4 mt-4"><?= $escape($label) ?></h2>
            <div class="table-responsive">
                <table class="table table-vcenter">
                    <thead><tr>
                        <th>Auftrag</th><th>Status</th><th><?= $escape($copy['last']) ?></th>
                        <th><?= $escape($copy['next']) ?></th><th>Intervall</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($grouped[$group] as $row):
                        $job = $jobs[$row['name']] ?? null; ?>
                        <tr>
                            <th scope="row"><?= $escape($job ? fourcmsMaintenanceLabel($job) : $row['name']) ?></th>
                            <td>
                                <?php if ($row['last_status'] === 'ok'): ?><span class="badge bg-success-lt">ok</span>
                                <?php elseif ($row['last_status'] === 'error'): ?><span class="badge bg-danger-lt">Fehler</span>
                                <?php else: ?><span class="badge bg-secondary-lt">—</span><?php endif; ?>
                                <?php if (!$row['enabled']): ?><span class="badge bg-warning-lt"><?= $escape($copy['disable']) ?></span><?php endif; ?>
                            </td>
                            <td><?= $escape($format($row['last_run'] === null ? null : (int) $row['last_run'])) ?></td>
                            <td><?= $escape($format($row['next_run'] === null ? null : (int) $row['next_run'])) ?></td>
                            <td><?= (int) $row['interval_seconds'] ?> s</td>
                            <td class="text-end">
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="job_name" value="<?= $escape($row['name']) ?>">
                                    <button class="btn btn-sm btn-primary" name="job_action" value="run"><?= $escape($copy['run']) ?></button>
                                </form>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="job_name" value="<?= $escape($row['name']) ?>">
                                    <button class="btn btn-sm btn-outline-secondary" name="job_action" value="toggle"><?= $escape($row['enabled'] ? $copy['disable'] : $copy['enable']) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <dl class="row mt-4">
            <dt class="col-sm-3"><?= $escape($copy['token']) ?></dt>
            <dd class="col-sm-9"><code><?= $escape($token) ?></code>
                <form method="post" class="mt-2">
                    <button class="btn btn-sm btn-outline-secondary" name="job_action" value="token"><?= $escape($copy['token_new']) ?></button>
                </form>
                <p class="text-secondary mt-2 mb-0"><?= $escape($copy['hint']) ?></p>
            </dd>
        </dl>
        <?php if ($rows && $rows[0]['last_message']): ?>
            <p class="text-secondary mb-0"><strong>Letztes Ergebnis:</strong> <code><?= $escape($rows[0]['last_message']) ?></code></p>
        <?php endif; ?>
    </div>
</div>
<?php show_admin_footer();
