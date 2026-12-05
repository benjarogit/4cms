<?php

if (!defined('IN_CP') || !isset($copy, $route)) {
    http_response_code(404);
    exit;
}

$escape = 'fourcmsAdminEscape';
$auto = $error === null && $job !== null && !$job['done'] && $job['auto'];
$header = $auto || $completion !== null
    ? '<script defer src="' . $escape(ROOT_PATH . 'admin/fourcms-admin-search-index.js?v=5d70e1fab899') . '"></script>' : '';
if ($completion !== null) {
    $header .= '<link rel="stylesheet" href="' . $escape(ROOT_PATH . 'admin/fourcms-admin-snackbar.css?v=ea80abda88b3') . '">';
}
show_admin_header($header, ['title' => $copy['title']]);
?>
<?php if ($completion !== null): ?>
    <p class="fourcms-acp-snackbar" role="status" aria-atomic="true"
        data-index-completion="<?= $escape($completion) ?>"></p>
<?php endif; ?>
<?php if ($error !== null): ?>
    <p class="alert alert-warning" role="alert"><?= $escape($copy[$error]) ?></p>
<?php elseif ($notice !== null): ?>
    <p class="alert alert-success" role="status"><?= $escape($notice) ?></p>
<?php endif; ?>
<div class="row g-3">
    <div class="col-12 col-xl-8 d-grid gap-3">
        <?php if ($job !== null): ?>
            <section class="card">
                <div class="card-body">
                    <p class="mb-0" role="status"><?=
                        $escape($job['done'] ? sprintf($copy['done'], $job['count'])
                            : sprintf($copy['running'], $job['count'], $job['last'])) ?></p>
                    <?php if (!empty($job['images'])): ?>
                        <details class="mt-2">
                            <summary><?= $escape($copy['processed']) ?></summary>
                            <ul class="mt-2 mb-0">
                                <?php foreach ($job['images'] as $id => $name): ?>
                                    <li><a href="<?= $escape($site_sess->url(ROOT_PATH . 'admin/images.php?action=editimage&image_id=' . (int) $id, '&')) ?>">
                                        #<?= (int) $id ?> · <?= $escape($name) ?>
                                    </a></li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </div>
                <?php if (!$job['done']): ?>
                    <form class="card-footer d-flex gap-2 flex-wrap justify-content-end" method="post" action="<?= $escape($route) ?>"<?= $auto ? ' data-auto-continue' : '' ?>>
                        <?php fourcmsSearchIndexToken(); ?>
                        <input type="hidden" name="action" value="buildsearchindex">
                        <input type="hidden" name="cursor" value="<?= $escape($job['cursor']) ?>">
                        <?php if ($job['auto']): ?>
                            <button class="btn" type="submit" name="pause_auto" value="1"><?= $escape($copy['pause']) ?></button>
                        <?php endif; ?>
                        <button class="btn btn-primary" type="submit"><?= $escape($copy['continue']) ?></button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <form class="card" method="post" action="<?= $escape($route) ?>">
            <?php fourcmsSearchIndexToken(); ?>
            <input type="hidden" name="action" value="buildsearchindex">
            <div class="card-header">
                <h2 class="card-title"><?= $escape($copy['repair']) ?></h2>
            </div>
            <div class="card-body">
                <p><?= $escape($copy['hint']) ?></p>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="index-category"><?= $escape($copy['category']) ?></label>
                        <select class="form-select" id="index-category" name="cat_id">
                            <option value="0"><?= $escape($copy['all']) ?></option>
                            <?php foreach ($categories as $id => $name): ?>
                                <option value="<?= (int) $id ?>"<?= $id === $values['category'] ? ' selected' : '' ?>><?= $escape($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="index-start"><?= $escape($copy['start']) ?></label>
                        <input class="form-control" type="number" id="index-start" name="batchstart" min="0" max="4294967295" value="<?= $values['start'] ?? '' ?>" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="index-size"><?= $escape($copy['size']) ?></label>
                        <input class="form-control" type="number" id="index-size" name="batchsize" min="1" max="100" value="<?= $values['size'] ?? '' ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="subcat" value="1"<?= $values['branch'] ? ' checked' : '' ?>>
                            <span class="form-check-label"><?= $escape($copy['branch']) ?></span>
                        </label>
                        <label class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="autoredirect" value="1"<?= $values['auto'] ? ' checked' : '' ?>>
                            <span class="form-check-label"><?= $escape($copy['auto']) ?></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary" type="submit"><?= $escape($copy['repair']) ?></button>
            </div>
        </form>
    </div>
    <div class="col-12 col-xl-4">
        <section class="card mb-3">
            <div class="card-header">
                <h2 class="card-title"><?= $escape($copy['overview']) ?></h2>
            </div>
            <div class="card-body">
                <?php if ($counts !== null): ?>
                    <dl class="mb-3">
                        <?php foreach ($counts as $key => $count): ?>
                            <div class="d-flex justify-content-between align-items-baseline gap-2">
                                <dt class="text-secondary"><?= $escape($copy[$key]) ?></dt>
                                <dd class="fw-semibold" data-search-index-count="<?= $key ?>"><?= $count ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
                <a class="btn" href="<?= $escape($site_sess->url(ROOT_PATH . 'search.php', '&')) ?>"><?= $escape($copy['search']) ?></a>
            </div>
        </section>
        <details class="card"<?= $error === 'mark' || $error === 'clear_failed' ? ' open' : '' ?>>
            <summary class="card-header fw-medium"><?= $escape($copy['clear']) ?></summary>
            <form method="post" action="<?= $escape($route) ?>">
                <?php fourcmsSearchIndexToken(); ?>
                <input type="hidden" name="action" value="emptyindex">
                <div class="card-body">
                    <p><?= $escape($copy['clear_hint']) ?></p>
                    <label class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="confirm" value="1" required>
                        <span class="form-check-label"><?= $escape($copy['confirm']) ?></span>
                    </label>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button class="btn btn-outline-danger" type="submit"><?= $escape($copy['clear']) ?></button>
                </div>
            </form>
        </details>
    </div>
</div>
<?php
show_admin_footer();
