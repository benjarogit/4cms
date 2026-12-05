<?php

if (!defined('IN_CP')) {
    http_response_code(404);
    exit;
}

function fourcmsImagesViewCopy(): array
{
    global $config;
    return match ($config['language_dir'] ?? '') {
        'deutsch' => [
            'children' => 'Unterkategorien einbeziehen',
            'files' => 'Dateinamen',
            'view' => 'Ansicht',
            'list' => 'Liste',
            'grid' => 'Raster',
            'selected' => 'Ausgewählt',
            'no_preview' => 'Keine Vorschau',
            'returned_image_missing' => 'Dieses Bild steht auf dieser Ergebnisseite nicht mehr.',
            'ordering' => 'Sortierung und Seitenlänge', 'applied' => 'Angewendet',
            'advanced' => 'Erweiterte Filter', 'clear' => 'Filter zurücksetzen',
            'review' => 'Prüfe die markierten Felder.', 'sort_direction' => 'Sortierrichtung',
            'date_format' => 'Zeitzone %s. YYYY-MM-DD oder YYYY-MM-DD HH:MM:SS.',
            'range' => 'Bilder %d–%d von %d', 'page' => 'Seite %d von %d', 'previous' => 'Vorherige Seite',
            'select' => 'Bild auswählen', 'select_all' => 'Alle auf dieser Seite auswählen', 'delete_selected' => 'Ausgewählte Bilder löschen …', 'clear_selected' => 'Auswahl aufheben',
            'owner' => 'Hochgeladen von',
            'available' => 'Datei verfügbar', 'missing' => 'Datei fehlt', 'reference' => 'Dateiverweis',
            'media_file' => 'Mediendatei',
            'unrated' => 'Noch keine Bewertungen', 'rating_outside' => 'Außerhalb der Skala',
            'tag_filter' => ['' => 'Alle Bilder', 'with' => 'Mit Tags', 'without' => 'Ohne Tags'],
            'tag_count' => ['Keine Tags', '1 Tag', '%d Tags'],
            'exact_tag' => 'Genauer Tag', 'back_tags' => 'Zurück zu Tags',
        ],
        'spanish' => [
            'children' => 'Incluir subcategorías',
            'files' => 'Nombres de archivo',
            'view' => 'Vista',
            'list' => 'Lista',
            'grid' => 'Cuadrícula',
            'selected' => 'Selección',
            'no_preview' => 'Sin vista previa',
            'returned_image_missing' => 'Esta imagen ya no aparece en esta página de resultados.',
            'ordering' => 'Orden y tamaño de página', 'applied' => 'Aplicado',
            'advanced' => 'Filtros avanzados', 'clear' => 'Restablecer filtros',
            'review' => 'Revisa los campos marcados.', 'sort_direction' => 'Dirección de ordenación',
            'date_format' => 'Zona horaria %s. YYYY-MM-DD o YYYY-MM-DD HH:MM:SS.',
            'range' => 'Imágenes %d–%d de %d', 'page' => 'Página %d de %d', 'previous' => 'Página anterior',
            'select' => 'Seleccionar imagen', 'select_all' => 'Seleccionar todas en esta página', 'delete_selected' => 'Eliminar imágenes seleccionadas …', 'clear_selected' => 'Quitar selección',
            'owner' => 'Subida por',
            'available' => 'Archivo disponible', 'missing' => 'Archivo ausente', 'reference' => 'Referencia a archivo',
            'media_file' => 'Archivo multimedia',
            'unrated' => 'Sin valoraciones', 'rating_outside' => 'Fuera de la escala',
            'tag_filter' => ['' => 'Todas las imágenes', 'with' => 'Con etiquetas', 'without' => 'Sin etiquetas'],
            'tag_count' => ['Sin etiquetas', '1 etiqueta', '%d etiquetas'],
            'exact_tag' => 'Etiqueta exacta', 'back_tags' => 'Volver a las etiquetas',
        ],
        default => [
            'children' => 'Include subcategories',
            'files' => 'File names',
            'view' => 'View',
            'list' => 'List',
            'grid' => 'Grid',
            'selected' => 'Selected',
            'no_preview' => 'No preview',
            'returned_image_missing' => 'This image is no longer on this results page.',
            'ordering' => 'Sort and page size', 'applied' => 'Applied',
            'advanced' => 'Advanced filters', 'clear' => 'Clear filters',
            'review' => 'Review the marked fields.', 'sort_direction' => 'Sort direction',
            'date_format' => 'Time zone %s. YYYY-MM-DD or YYYY-MM-DD HH:MM:SS.',
            'range' => 'Images %d–%d of %d', 'page' => 'Page %d of %d', 'previous' => 'Previous page',
            'select' => 'Select image', 'select_all' => 'Select all on this page', 'delete_selected' => 'Delete selected images …', 'clear_selected' => 'Clear selection',
            'owner' => 'Uploaded by',
            'available' => 'File available', 'missing' => 'File missing', 'reference' => 'File reference',
            'media_file' => 'Media file',
            'unrated' => 'Not yet rated', 'rating_outside' => 'Outside the rating scale',
            'tag_filter' => ['' => 'All images', 'with' => 'With tags', 'without' => 'Without tags'],
            'tag_count' => ['No tags', '1 tag', '%d tags'],
            'exact_tag' => 'Exact tag', 'back_tags' => 'Back to tags',
        ],
    };
}

function fourcmsImagesFilterField(
    string $name,
    string $label,
    string $value,
    array $errors,
    ?array $options = null,
    string $hint = '',
    ?string $inputMode = null,
): void {
    $escape = 'fourcmsAdminEscape';
    $id = 'images-filter-' . $name;
    $error = $errors[$name] ?? null;
    $described = array_filter([$hint !== '' ? $id . '-hint' : '', $error !== null ? $id . '-error' : '']);
    $attributes = $described === [] ? '' : ' aria-describedby="' . implode(' ', $described) . '"';
    $attributes .= $error !== null ? ' aria-invalid="true"' : '';
    $invalid = $error !== null ? ' is-invalid' : '';
    ?>
    <div>
        <label class="form-label" for="<?= $id ?>"><?= $escape($label) ?></label>
        <?php if ($options !== null): ?>
            <select class="form-select<?= $invalid ?>" id="<?= $id ?>" name="<?= $name ?>"<?= $attributes ?>>
                <?php foreach ($options as $key => $title): ?>
                    <option value="<?= $escape((string) $key) ?>"<?= (string) $key === $value ? ' selected' : '' ?>><?= $escape($title) ?></option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <input class="form-control<?= $invalid ?>" type="text" id="<?= $id ?>" name="<?= $name ?>" value="<?= $escape($value) ?>"<?= $attributes ?>
                <?= $inputMode !== null ? 'inputmode="' . $escape($inputMode) . '"' : '' ?>>
        <?php endif; ?>
        <?php if ($hint !== ''): ?>
            <p class="form-hint mb-0" id="<?= $id ?>-hint"><?= $escape($hint) ?></p>
        <?php endif; ?>
        <?php if ($error !== null): ?>
            <p class="invalid-feedback d-block mb-0" id="<?= $id ?>-error"><?= $escape($error) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

function fourcmsImagesActiveFilters(array $filters, array $fields, array $categories, array $copy): void
{
    $skip = array_fill_keys(['orderby', 'direction', 'limitnumber', 'tag_query', 'tag_sort', 'tag_direction', 'tag_page', 'tag_exact', 'tag_usage'], true);
    if ($filters['cat_id'] === '0') {
        $skip += ['cat_id' => true, 'include_children' => true];
    }
    $active = array_filter(array_diff_key($filters, $skip), static fn (string $value): bool => $value !== '');
    if ($active === []) {
        return;
    }

    $links = [];
    foreach ($active as $name => $value) {
        $caption = match ($name) {
            'cat_id' => $fields['cat_id'] . ' · ' . $categories[$value],
            'include_children' => $copy['children'],
            'tag_status' => $copy['tag_filter'][$value],
            'exact_tag_id' => $copy['exact_tag'] . ' · ' . $copy['exact_tag_name'],
            default => $fields[$name] . ' · ' . $value,
        };
        $remaining = $filters;
        unset($remaining[$name]);
        if ($name === 'cat_id') {
            unset($remaining['include_children']);
        }
        $links[] = [$caption, fourcmsImagesRoute($remaining, 1) . '#image-search-results'];
    }
    fourcmsAdminActiveFilters($links);
}

function fourcmsImagesResult(array $row, array $copy, ?string $source, bool $isReturnTarget): void
{
    global $lang, $config, $url_show_profile;
    $escape = 'fourcmsAdminEscape';
    $id = (int) $row['image_id'];
    $category = (int) $row['cat_id'];
    $user = (int) $row['user_id'];
    $name = (string) $row['image_name'];
    $preview = $row['preview'] ?? null;
    $media = $row['media_state'];
    [$galleryState, $galleryRoute] = fourcmsImagesGalleryDestination($row, $row['category_name'] !== null);
    $date = (int) $row['image_date'];
    $votes = (int) $row['image_votes'];
    $rating = (float) $row['image_rating'];
    $onScale = $rating >= 0 && $rating <= MAX_RATING;
    $tags = $row['tag_count'];
    ?>
    <li class="card fourcms-images-result<?= $preview !== null ? ' fourcms-images-result-with-preview' : '' ?>"<?= $isReturnTarget ? ' id="image-search-return" tabindex="-1"' : '' ?>>
        <input class="form-check-input" type="checkbox" name="deleteimages[]" value="<?= $id ?>" data-fourcms-select-row
            aria-label="<?= $escape($copy['select'] . ' · ' . $name . ' · ' . $id) ?>">
        <?php if ($preview !== null): ?>
            <img class="fourcms-images-preview" src="<?= $escape($preview) ?>" alt="" loading="lazy" decoding="async">
        <?php else: ?>
            <span class="fourcms-images-no-preview"><?= $escape($copy['no_preview']) ?></span>
        <?php endif; ?>
        <div class="fourcms-images-result-content">
            <h3>
                <?php if ($galleryRoute !== null): ?>
                    <a href="<?= fourcmsImagesHref($galleryRoute) ?>"><?= $escape($name) ?></a>
                <?php else: ?>
                    <?= $escape($name) ?>
                <?php endif; ?>
            </h3>
            <p class="fourcms-images-status">
                <span class="badge <?= $galleryRoute !== null ? 'fourcms-images-visible' : '' ?>"><?= $escape($galleryState) ?></span>
                <span class="badge <?= $media === 'missing' ? 'fourcms-images-missing' : '' ?>"><?= $escape($copy[$media]) ?></span>
                <span class="badge fourcms-images-tag-count" data-count="<?= $tags ?>"><?= $escape(sprintf($copy['tag_count'][min($tags, 2)], $tags)) ?></span>
                <span class="text-secondary">ID <?= $id ?></span>
            </p>
            <dl class="fourcms-images-meta">
                <div>
                    <dt><?= $escape($lang['field_category']) ?></dt>
                    <dd>
                        <?php if ($row['category_name'] !== null): ?>
                            <a href="<?= fourcmsImagesHref('../categories.php?' . URL_CAT_ID . '=' . $category) ?>"><?= $escape((string) $row['category_name']) ?></a>
                        <?php else: ?>
                            <?= $category > 0 ? 'ID ' . $category : $escape($lang['no_category']) ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt><?= $escape($copy['owner']) ?></dt>
                    <dd>
                        <?php if ($row['owner_name'] !== null && $user > 0 && !defined('USER_INTEGRATION') && empty($url_show_profile)): ?>
                            <a href="<?= fourcmsImagesHref('../member.php?action=showprofile&' . URL_USER_ID . '=' . $user) ?>"><?= $escape((string) $row['owner_name']) ?></a>
                        <?php else: ?>
                            <?= $row['owner_name'] !== null ? $escape((string) $row['owner_name']) : ($user > 0 ? 'ID ' . $user : '—') ?>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt><?= $escape($lang['field_date']) ?></dt>
                    <dd><time datetime="<?= $escape(date('c', $date)) ?>"><?= $escape(format_date($config['date_format'], $date)) ?></time></dd>
                </div>
                <div class="fourcms-images-rating">
                    <dt><?= $escape($lang['field_rating']) ?></dt>
                    <dd>
                        <?php if ($votes > 0): ?>
                            <data value="<?= $escape((string) $row['image_rating']) ?>"><?= $escape($row['image_rating'] . ($onScale ? ' / ' . MAX_RATING : '')) ?></data>
                            <small class="text-secondary"><?= $escape($lang['field_votes']) ?> <?= $votes ?></small>
                            <?php if (!$onScale): ?><small class="text-secondary"><?= $escape($copy['rating_outside']) ?></small><?php endif; ?>
                        <?php else: ?>
                            <span class="text-secondary"><?= $escape($copy['unrated']) ?></span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
            <?php if ($row['image_media_file'] !== '' || $row['image_thumb_file'] !== ''): ?>
                <details class="fourcms-images-files">
                    <summary><?= $escape($copy['files']) ?></summary>
                    <dl class="fourcms-images-meta">
                        <?php foreach (['image_media_file' => $copy['media_file'], 'image_thumb_file' => $lang['field_thumb_file']] as $key => $label): ?>
                            <?php if ($row[$key] !== ''): ?>
                                <div><dt><?= $escape($label) ?></dt><dd><?= $escape((string) $row[$key]) ?></dd></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </dl>
                </details>
            <?php endif; ?>
        </div>
        <div class="fourcms-images-row-actions">
            <a class="btn btn-icon btn-outline-secondary" title="<?= $escape($lang['edit']) ?>"
                aria-label="<?= $escape($lang['edit'] . ' · ' . $name . ' · ' . $id) ?>" href="<?= fourcmsImagesHref(fourcmsImagesActionRoute('editimage', $source, $id)) ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M4 20l5-.8L20 8l-4-4L4.8 15zM13.5 6.5l4 4"/>
                </svg>
            </a>
            <a class="btn btn-icon btn-outline-danger" title="<?= $escape($lang['delete']) ?>"
                aria-label="<?= $escape($lang['delete'] . ' · ' . $name . ' · ' . $id) ?>" href="<?= fourcmsImagesHref(fourcmsImagesActionRoute('removeimage', $source, $id)) ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5m4-5v5"/>
                </svg>
            </a>
        </div>
    </li>
    <?php
}

function fourcmsImagesRender(
    array $filters,
    array $labels,
    array $categories,
    array $rows,
    int $total,
    int $page,
    array $errors = [],
    ?string $source = null,
    ?int $returnImage = null,
): never {
    global $lang, $site_sess, $l;
    $escape = 'fourcmsAdminEscape';
    $copy = fourcmsImagesViewCopy();
    $copy['exact_tag_name'] = $labels['tag_name'] ?? '';
    $tagOverview = array_intersect_key($filters, array_fill_keys(['tag_query', 'tag_sort', 'tag_direction', 'tag_page', 'tag_exact', 'tag_usage'], true));
    $tagRoute = 'images.php?' . http_build_query(['action' => 'tags'] + $tagOverview, '', '&', PHP_QUERY_RFC3986);
    $resultsFragment = '#image-search-results';
    $list = fourcmsImagesHref('images.php?action=modifyimages') . $resultsFragment;
    $limit = max(1, (int) ($filters['limitnumber'] !== '' ? $filters['limitnumber'] : '50'));
    $lastPage = intdiv(max(0, $total - 1), $limit) + 1;
    $start = ($page - 1) * $limit + 1;
    $fields = $labels['fields'];
    $advancedText = ['image_description', 'image_keywords', 'image_media_file', 'image_thumb_file'];
    $advancedNumber = ['downloadsupper', 'downloadslower', 'ratingupper', 'ratinglower', 'votesupper', 'voteslower', 'hitsupper', 'hitslower'];
    $advancedKeys = ['image_id', ...$advancedText, ...$advancedNumber, 'dateafter', 'datebefore'];
    $advancedFields = array_flip($advancedKeys);
    $advancedCount = count(array_filter(array_intersect_key($filters, $advancedFields),
        static fn ($value) => $value !== ''));
    $advancedOpen = $errors !== [] && ($advancedCount > 0 || array_intersect_key($errors, $advancedFields) !== []);
    $orderOpen = array_intersect_key($errors, array_flip(['orderby', 'direction', 'limitnumber'])) !== [];
    $orderSummary = implode(' · ', [
        $labels['order'][$filters['orderby']],
        $filters['direction'] === 'ASC' ? $lang['asc'] : $lang['desc'],
        $limit,
    ]);
    $pageHref = static fn (int $number): string => fourcmsImagesHref(fourcmsImagesRoute($filters, $number)) . $resultsFragment;
    $showReturnHint = $returnImage !== null && !in_array($returnImage, array_map('intval', array_column($rows, 'image_id')), true);
    show_admin_header('<link rel="stylesheet" href="' . $escape(ROOT_PATH . 'admin/fourcms-admin-images.css?v=6a56efec8bdf') . '">');
    ?>
    <div class="fourcms-images">
        <div class="fourcms-images-heading">
            <?php if ($filters['exact_tag_id'] !== ''): ?>
                <a class="btn" href="<?= fourcmsImagesHref($tagRoute) ?>"><?= $escape($copy['back_tags']) ?></a>
            <?php endif; ?>
            <a class="btn btn-primary" href="<?= fourcmsImagesHref('images.php?action=addimages') ?>"><?= $escape($lang['nav_images_add']) ?></a>
        </div>
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger mb-0" role="alert">
                <p class="fw-semibold mb-1" id="image-search-results" tabindex="-1"><?= $escape($copy['review']) ?></p>
                <ul class="mb-0">
                    <?php foreach (array_unique($errors) as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form class="card card-body fourcms-images-search" method="get" action="<?= fourcmsImagesHref('images.php') . $resultsFragment ?>">
            <input type="hidden" name="action" value="findimages">
            <?php if ($filters['exact_tag_id'] !== ''): ?>
                <input type="hidden" name="exact_tag_id" value="<?= $escape($filters['exact_tag_id']) ?>">
                <?php foreach ($tagOverview as $name => $value): ?>
                    <input type="hidden" name="<?= $escape($name) ?>" value="<?= $escape($value) ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if ($site_sess->mode === 'get'): ?>
                <input type="hidden" name="<?= $escape(SESSION_NAME) ?>" value="<?= $escape($site_sess->session_id) ?>">
            <?php endif; ?>
            <?php if (is_string($l) && $l !== ''): ?>
                <input type="hidden" name="l" value="<?= $escape($l) ?>">
            <?php endif; ?>
            <div class="fourcms-images-query">
                <?php
                fourcmsImagesFilterField('image_name', $fields['image_name'], $filters['image_name'], $errors);
                fourcmsImagesFilterField('cat_id', $fields['cat_id'], $filters['cat_id'], $errors, $categories);
                ?>
                <label class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="include_children" value="1"<?= $filters['include_children'] === '1' ? ' checked' : '' ?>>
                    <span class="form-check-label"><?= $escape($copy['children']) ?></span>
                </label>
                <?php fourcmsImagesFilterField('tag_status', $lang['field_keywords'], $filters['tag_status'], $errors, $copy['tag_filter']); ?>
                <div class="fourcms-images-actions">
                    <button class="btn btn-primary" type="submit"><?= $escape($lang['search']) ?></button>
                    <a class="btn" href="<?= $list ?>"><?= $escape($copy['clear']) ?></a>
                </div>
            </div>
            <div class="fourcms-images-options">
                <details class="fourcms-images-advanced"<?= $advancedOpen ? ' open' : '' ?>>
                    <summary><?= $escape($copy['advanced']) ?><?= $advancedCount && !$errors ? ' · ' . $escape($copy['applied']) . ' ' . $advancedCount : '' ?></summary>
                    <div class="fourcms-images-fields">
                        <?php
                        fourcmsImagesFilterField('image_id', $fields['image_id'], $filters['image_id'], $errors, inputMode: 'numeric');
                        foreach ($advancedText as $field) {
                            fourcmsImagesFilterField($field, $fields[$field], $filters[$field], $errors);
                        }
                        ?>
                    </div>
                    <div class="fourcms-images-ranges">
                        <?php foreach ([['dateafter', 'datebefore'], ...array_chunk($advancedNumber, 2)] as $pair): ?>
                            <div class="fourcms-images-pair">
                                <?php foreach ($pair as $field) {
                                    $dateField = str_starts_with($field, 'date');
                                    $mode = str_starts_with($field, 'rating') ? 'decimal' : 'numeric';
                                    fourcmsImagesFilterField($field, $fields[$field], $filters[$field], $errors,
                                        hint: $dateField ? sprintf($copy['date_format'], fourcmsImagesDateZone()) : '',
                                        inputMode: $dateField ? null : $mode);
                                } ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
                <details class="fourcms-images-order"<?= $orderOpen ? ' open' : '' ?>>
                    <summary><?= $escape($copy['ordering']) ?> <?php if (!$errors): ?><span><?= $escape($copy['applied'] . ' · ' . $orderSummary) ?></span><?php endif; ?></summary>
                    <div class="fourcms-images-fields">
                        <?php
                        fourcmsImagesFilterField('orderby', $fields['orderby'] ?? $lang['order_by'], $filters['orderby'], $errors, $labels['order']);
                        fourcmsImagesFilterField('direction', $copy['sort_direction'], $filters['direction'], $errors, ['ASC' => $lang['asc'], 'DESC' => $lang['desc']]);
                        fourcmsImagesFilterField('limitnumber', $fields['limitnumber'] ?? $lang['results_per_page'], $filters['limitnumber'], $errors, inputMode: 'numeric');
                        ?>
                    </div>
                </details>
            </div>
            <button class="btn btn-primary fourcms-images-apply" type="submit"><?= $escape($lang['search']) ?></button>
        </form>
        <?php if ($showReturnHint): ?>
            <p class="alert alert-info mb-0" id="image-search-return" tabindex="-1"><?= $escape($copy['returned_image_missing']) ?></p>
        <?php endif; ?>
        <?php if ($rows === [] && $errors === []): ?>
            <section class="card card-body fourcms-images-empty">
                <h2 id="image-search-results" tabindex="-1"><?= $escape($lang['no_search_results']) ?></h2>
                <?php fourcmsImagesActiveFilters($filters, $fields, $categories, $copy); ?>
            </section>
        <?php elseif ($rows !== []): ?>
            <h2 class="fourcms-images-results-title" id="image-search-results" tabindex="-1"><?= $escape(sprintf($copy['range'], $start, $start + count($rows) - 1, $total)) ?></h2>
            <?php fourcmsImagesActiveFilters($filters, $fields, $categories, $copy); ?>
            <form class="fourcms-images-results" method="post" action="<?= fourcmsImagesHref(fourcmsImagesActionRoute('removeimage', $source)) ?>" data-fourcms-bulk>
                <?php fourcmsImagesToken(); ?>
                <div class="fourcms-images-results-header">
                    <fieldset class="fourcms-images-layout">
                        <legend class="visually-hidden"><?= $escape($copy['view']) ?></legend>
                        <?php foreach (['list', 'grid'] as $layout): ?>
                            <label>
                                <input type="radio" name="images_layout" value="<?= $layout ?>"<?= $layout === 'list' ? ' checked' : '' ?>>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <?php if ($layout === 'grid'): ?>
                                        <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
                                    <?php else: ?>
                                        <path d="M3 5h3M9 5h12M3 12h3M9 12h12M3 19h3M9 19h12"/>
                                    <?php endif; ?>
                                </svg>
                                <span><?= $escape($copy[$layout]) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>
                    <div class="fourcms-images-actions">
                        <label class="fourcms-images-select-all" hidden>
                            <input class="form-check-input" type="checkbox" data-fourcms-select-all>
                            <span><?= $escape($copy['select_all']) ?></span>
                        </label>
                        <span role="status" aria-atomic="true" data-fourcms-selected="<?= $escape($copy['selected']) ?>"></span>
                        <button class="btn" type="button" data-fourcms-clear-selection hidden><?= $escape($copy['clear_selected']) ?></button>
                        <button class="btn btn-outline-danger" type="submit"><?= $escape($copy['delete_selected']) ?></button>
                    </div>
                </div>
                <ul class="fourcms-images-list" role="list">
                    <?php foreach ($rows as $row): ?>
                        <?php fourcmsImagesResult($row, $copy, $source, (int) $row['image_id'] === $returnImage); ?>
                    <?php endforeach; ?>
                </ul>
            </form>
            <script defer src="<?= $escape(ROOT_PATH . 'admin/fourcms-admin-comments.js') ?>"></script>
        <?php endif; ?>
        <?php if ($errors === [] && $lastPage > 1): ?>
            <nav class="fourcms-images-pagination" aria-label="<?= $escape(sprintf($copy['page'], $page, $lastPage)) ?>">
                <?php if ($page > 1): ?>
                    <a class="btn" rel="prev" href="<?= $pageHref($page - 1) ?>"><?= $escape($copy['previous']) ?></a>
                <?php endif; ?>
                <span><?= $escape(sprintf($copy['page'], $page, $lastPage)) ?></span>
                <?php if ($page < $lastPage): ?>
                    <a class="btn" rel="next" href="<?= $pageHref($page + 1) ?>"><?= $escape($lang['search_next_page']) ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
    show_admin_footer();
    exit;
}
