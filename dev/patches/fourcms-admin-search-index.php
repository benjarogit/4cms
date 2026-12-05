<?php

if (!defined('IN_CP') || !isset($site_sess, $user_info) || $user_info['user_level'] != ADMIN) {
    http_response_code(404);
    exit;
}

require_once ROOT_PATH . 'admin/fourcms-admin-images.php';
require_once ROOT_PATH . 'includes/fourcms-category-upload-guard.php';
require_once ROOT_PATH . 'includes/fourcms-index-storage.php';

function fourcmsSearchIndexCopy(): array
{
    return match (fourcmsAdminLabels()[0]) {
        'de' => [
            'title' => 'Suchindex neu aufbauen', 'overview' => 'Bestand des Suchindex', 'words' => 'Suchbegriffe',
            'matches' => 'Verknüpfungen mit Bildern', 'search' => 'Galeriesuche öffnen',
            'repair' => 'Index aktualisieren', 'hint' => 'Aktualisiert die Suchbegriffe aus Bildtitel, Beschreibung und Tags. Die Suche bleibt zwischen den Durchgängen verfügbar.',
            'category' => 'Kategorie', 'all' => 'Alle Kategorien', 'branch' => 'Unterkategorien einbeziehen',
            'start' => 'Erste Bild-ID', 'size' => 'Bilder pro Durchgang', 'auto' => 'Automatisch fortfahren',
            'continue' => 'Nächsten Durchgang starten', 'pause' => 'Automatik anhalten',
            'clear' => 'Suchindex leeren', 'confirm' => 'Ich möchte alle Suchbegriffe und Bildverknüpfungen entfernen.',
            'clear_hint' => 'Die Galeriesuche nach Begriffen liefert danach erst wieder Treffer, wenn Bilder neu indiziert wurden.',
            'cleared' => 'Der Suchindex wurde geleert.', 'done' => 'Aktualisierung abgeschlossen. Verarbeitete Bilder: %d.',
            'completion' => 'Suchindex aktualisiert · Verarbeitete Bilder: %d.',
            'progress' => 'Suchindex läuft · Verarbeitete Bilder: %d.',
            'progress_link' => 'Zum Fortschritt',
            'paused' => 'Automatik angehalten.',
            'connection' => 'Die Antwort zum letzten Schritt fehlt. Der gespeicherte Stand wird geprüft.',
            'check_failed' => 'Der gespeicherte Stand konnte nicht abgerufen werden.',
            'recovered' => 'Der gespeicherte Stand wurde geladen. Du kannst den nächsten Durchgang manuell starten.',
            'check_status' => 'Stand erneut prüfen',
            'open_status' => 'Statusseite öffnen',
            'running' => 'Verarbeitete Bilder: %d. Letzte Bild-ID: %d.', 'processed' => 'Bilder im letzten Durchgang',
            'invalid' => 'Prüfe die Kategorie, die Bild-ID und die Anzahl. Pro Durchgang sind 1 bis 100 Bilder möglich.',
            'resume' => 'Der Durchgang wurde unterbrochen. Versuche ihn erneut. Bereits abgeschlossene Durchgänge sind gespeichert.',
            'unavailable' => 'Der Suchindex ist gerade nicht verfügbar. Versuche es erneut.',
            'clear_failed' => 'Das Leeren ist fehlgeschlagen. Bei älteren Indextabellen können bereits Einträge entfernt worden sein. Prüfe den Bestand und baue den Suchindex bei Bedarf neu auf.',
            'busy' => 'Ein anderer Vorgang schreibt gerade Mediendaten. Versuche es erneut.',
            'post' => 'Starte diese Aktion über das Formular.', 'session' => 'Lade die Seite neu und versuche es erneut.',
            'mark' => 'Bestätige das Leeren des Suchindex.',
            'stale' => 'Der Suchindex wurde seit dem Start geleert. Starte die Aktualisierung erneut ab der gewünschten Bild-ID.',
        ],
        'es' => [
            'title' => 'Reconstruir el índice de búsqueda', 'overview' => 'Estado del índice de búsqueda', 'words' => 'Términos de búsqueda',
            'matches' => 'Coincidencias con imágenes', 'search' => 'Abrir búsqueda en la galería',
            'repair' => 'Actualizar índice', 'hint' => 'Actualiza los términos a partir del título, la descripción y las etiquetas. La búsqueda sigue disponible entre lotes.',
            'category' => 'Categoría', 'all' => 'Todas las categorías', 'branch' => 'Incluir subcategorías',
            'start' => 'Primer ID de imagen', 'size' => 'Imágenes por lote', 'auto' => 'Continuar automáticamente',
            'continue' => 'Procesar el siguiente lote', 'pause' => 'Detener avance automático',
            'clear' => 'Vaciar el índice', 'confirm' => 'Quiero eliminar todos los términos y sus coincidencias con imágenes.',
            'clear_hint' => 'La búsqueda por términos volverá a mostrar resultados cuando se vuelvan a indexar las imágenes.',
            'cleared' => 'Se vació el índice.', 'done' => 'Actualización terminada. Imágenes procesadas: %d.',
            'completion' => 'Índice de búsqueda actualizado · Imágenes procesadas: %d.',
            'progress' => 'Actualizando el índice · Imágenes procesadas: %d.',
            'progress_link' => 'Ver el progreso',
            'paused' => 'Avance automático en pausa.',
            'connection' => 'Falta la respuesta del último paso. Se está comprobando el estado guardado.',
            'check_failed' => 'No se pudo consultar el estado guardado.',
            'recovered' => 'Se cargó el estado guardado. Puedes iniciar el siguiente lote manualmente.',
            'check_status' => 'Volver a comprobar el estado',
            'open_status' => 'Abrir página de estado',
            'running' => 'Imágenes procesadas: %d. Último ID de imagen: %d.', 'processed' => 'Imágenes del último lote',
            'invalid' => 'Comprueba la categoría, el ID y la cantidad. Se permiten entre 1 y 100 imágenes por lote.',
            'resume' => 'Se interrumpió el lote. Vuelve a intentarlo. Los lotes anteriores se han guardado.',
            'unavailable' => 'El índice no está disponible en este momento. Vuelve a intentarlo.',
            'clear_failed' => 'No se completó el vaciado. En tablas antiguas pueden haberse eliminado algunas entradas. Comprueba el estado del índice y actualízalo si es necesario.',
            'busy' => 'Otra operación está modificando las imágenes. Inténtalo de nuevo.',
            'post' => 'Inicia esta acción desde el formulario.', 'session' => 'Recarga la página y vuelve a intentarlo.',
            'mark' => 'Confirma que quieres vaciar el índice.',
            'stale' => 'El índice se vació después de iniciar el lote. Vuelve a empezar desde el ID que quieras actualizar.',
        ],
        default => [
            'title' => 'Rebuild search index', 'overview' => 'Search index inventory', 'words' => 'Search terms',
            'matches' => 'Image matches', 'search' => 'Open gallery search',
            'repair' => 'Update index', 'hint' => 'Update search terms from image titles, descriptions and tags. Search stays available between batches.',
            'category' => 'Category', 'all' => 'All categories', 'branch' => 'Include subcategories',
            'start' => 'First image ID', 'size' => 'Images per batch', 'auto' => 'Continue automatically',
            'continue' => 'Process the next batch', 'pause' => 'Pause automatic updates',
            'clear' => 'Clear search index', 'confirm' => 'I want to remove all search terms and image matches.',
            'clear_hint' => 'Keyword searches can return results again after images have been indexed.',
            'cleared' => 'Search index cleared.', 'done' => 'Update complete. Images processed: %d.',
            'completion' => 'Search index updated · Images processed: %d.',
            'progress' => 'Rebuilding search index · Images processed: %d.',
            'progress_link' => 'View progress',
            'paused' => 'Automatic updates paused.',
            'connection' => 'The last step did not return a response. Checking the saved status.',
            'check_failed' => 'Could not retrieve the saved status.',
            'recovered' => 'The saved status was loaded. You can start the next batch manually.',
            'check_status' => 'Check status again',
            'open_status' => 'Open status page',
            'running' => 'Images processed: %d. Last image ID: %d.', 'processed' => 'Images in the last batch',
            'invalid' => 'Check the category, image ID and batch size. A batch can contain 1 to 100 images.',
            'resume' => 'This batch was interrupted. Try it again. Earlier batches have been saved.',
            'unavailable' => 'The search index is unavailable right now. Try again.',
            'clear_failed' => 'The clear failed. Older index tables may have already lost entries. Check the inventory and rebuild the index if needed.',
            'busy' => 'Another operation is updating media. Try again.',
            'post' => 'Start this action from the form.', 'session' => 'Reload the page and try again.',
            'mark' => 'Confirm that you want to clear the search index.',
            'stale' => 'The index was cleared after this job started. Restart the update from the first image ID you want to process.',
        ],
    };
}

function fourcmsSearchIndexInteger(mixed $value, int $min, int $max): ?int
{
    if (!is_string($value) || !preg_match('/\A[0-9]{1,10}\z/', $value)) {
        return null;
    }
    $number = (int) $value;
    return $number >= $min && $number <= $max ? $number : null;
}

function fourcmsSearchIndexWork(array $job, bool $transactional): array
{
    $category = $job['category'];
    $query = 'SELECT * FROM ' . IMAGES_TABLE . ' WHERE image_id > ? AND image_id <= ?';
    $values = [$job['last'], $job['upper']];
    if ($category !== 0) {
        [$paths, , $branch] = fourcmsImagesCategories($category);
        if (!isset($paths[$category])) {
            throw new InvalidArgumentException('Category unavailable.');
        }
        $ids = $job['branch'] ? $branch : [$category];
        $query .= ' AND cat_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        array_push($values, ...$ids);
    }
    $values[] = $job['size'] + 1;
    $rows = fourcmsImagesQuery($query . ' ORDER BY image_id LIMIT ?', $values)->fetch_all(MYSQLI_ASSOC);
    $job['done'] = count($rows) <= $job['size'];
    $job['images'] = [];
    foreach (array_slice($rows, 0, $job['size']) as $row) {
        $id = (int) $row['image_id'];
        fourcmsIndexStorageReplace($row, $transactional);
        $job['last'] = $id;
        $job['count']++;
        $job['images'][$id] = $row['image_name'];
    }
    return $job;
}

function fourcmsSearchIndexWrite(?array $job): ?array
{
    $transactional = fourcmsIndexStorageTransactional([WORDMATCH_TABLE, WORDLIST_TABLE]);
    if ($transactional) {
        fourcmsContentQuery('START TRANSACTION');
    } else {
        $readTables = $job !== null ? ', ' . IMAGES_TABLE . ' READ, ' . CATEGORIES_TABLE . ' READ' : '';
        fourcmsContentQuery('LOCK TABLES ' . WORDMATCH_TABLE . ' WRITE, ' . WORDLIST_TABLE . ' WRITE' . $readTables);
    }

    try {
        if ($job === null) {
            fourcmsContentQuery('DELETE FROM ' . WORDMATCH_TABLE);
            fourcmsContentQuery('DELETE FROM ' . WORDLIST_TABLE);
        } else {
            $job = fourcmsSearchIndexWork($job, $transactional);
        }
        if ($transactional) {
            fourcmsContentQuery('COMMIT');
        }
        return $job;
    } catch (RuntimeException | LogicException $exception) {
        if ($transactional) {
            fourcmsContentQuery('ROLLBACK');
        }
        throw $exception;
    } finally {
        if (!$transactional) {
            fourcmsContentQuery('UNLOCK TABLES');
        }
    }
}

function fourcmsSearchIndexToken(): void
{
    global $csrf_protection_enable, $csrf_protection_backend;
    if (!$csrf_protection_enable || !$csrf_protection_backend) {
        echo csrf_form_input();
    }
}

header('Cache-Control: no-store');
$copy = fourcmsSearchIndexCopy();
$route = $site_sess->url(ROOT_PATH . 'admin/plugins/rebuild_searchindex.php', '&');
$method = $_SERVER['REQUEST_METHOD'] ?? '';
$requestedAction = $_POST['action'] ?? '';
$record = 'fourcms_search_index_job';
$clearReceipt = 'fourcms_search_index_cleared';
$generationKey = 'fourcms_search_index_generation';
$job = $site_sess->get_session_var($record);
if (($job['owner'] ?? null) !== (int) $user_info['user_id']) {
    $job = null;
}
$error = $notice = $completion = null;
$values = ['category' => 0, 'size' => 50, 'start' => 1, 'branch' => true, 'auto' => false];

try {
    [$categories] = fourcmsImagesCategories();
} catch (RuntimeException | mysqli_sql_exception) {
    $categories = [];
    $error = 'unavailable';
    http_response_code(503);
}

if ($error === null && $method === 'POST') {
    if (!is_string($_POST[$csrf_protection_name] ?? null)) {
        http_response_code(403);
        $error = 'session';
    } elseif (!in_array($requestedAction, ['buildsearchindex', 'emptyindex'], true)) {
        http_response_code(400);
        $error = 'post';
    } else {
        if (!$csrf_protection_enable || !$csrf_protection_backend) {
            csrf_check();
        }

        if ($requestedAction === 'buildsearchindex') {
            if (isset($_POST['cursor'])) {
                if (!is_array($job) || $job['done'] || !is_string($_POST['cursor']) || $_POST['cursor'] !== $job['cursor']) {
                    $error = 'post';
                }
            } else {
                $values = [
                    'category' => fourcmsSearchIndexInteger($_POST['cat_id'] ?? null, 0, 4294967295),
                    'size' => fourcmsSearchIndexInteger($_POST['batchsize'] ?? null, 1, 100),
                    'start' => fourcmsSearchIndexInteger($_POST['batchstart'] ?? null, 0, 4294967295),
                    'branch' => ($_POST['subcat'] ?? '') === '1', 'auto' => ($_POST['autoredirect'] ?? '') === '1',
                ];
                if (in_array(null, $values, true) || ($values['category'] !== 0 && !isset($categories[$values['category']]))) {
                    $error = 'invalid';
                }
            }
        } elseif (($_POST['confirm'] ?? '') !== '1') {
            $error = 'mark';
        }
        if ($error !== null) {
            http_response_code(422);
        } elseif ($requestedAction === 'buildsearchindex' && isset($_POST['cursor']) && ($_POST['pause_auto'] ?? '') === '1') {
            $job['auto'] = false;
            $job['paused'] = true;
            $site_sess->set_session_var($record, $job);
            header('Location: ' . $route, true, 303);
            exit;
        } else {
            $destination = $route;
            $lock = fourcmsCategoryWriteLock();
            if ($lock === null) {
                $error = 'busy';
                http_response_code(503);
            } else {
                try {
                    if ($requestedAction === 'emptyindex') {
                        // Invalidate queued continuations in other ACP sessions as well.
                        fourcmsContentQuery('REPLACE INTO ' . SETTINGS_TABLE . ' (setting_name, setting_value) VALUES (?, ?)',
                            [$generationKey, bin2hex(random_bytes(16))]);
                        fourcmsSearchIndexWrite(null);
                        $site_sess->drop_session_var($record);
                        $site_sess->set_session_var($clearReceipt, true);
                    } else {
                        $generation = fourcmsImagesQuery('SELECT setting_value FROM ' . SETTINGS_TABLE . ' WHERE setting_name = ?',
                            [$generationKey])->fetch_row()[0] ?? '';
                        if (!isset($_POST['cursor'])) {
                            $upper = (int) fourcmsImagesQuery('SELECT MAX(image_id) FROM ' . IMAGES_TABLE)->fetch_row()[0];
                            $job = $values + ['count' => 0, 'last' => max(0, $values['start'] - 1), 'upper' => $upper,
                                'owner' => (int) $user_info['user_id'], 'cursor' => bin2hex(random_bytes(16)), 'done' => false,
                                'generation' => $generation];
                            $site_sess->set_session_var($record, $job);
                        } elseif ($job['generation'] !== $generation) {
                            $site_sess->drop_session_var($record);
                            $job = null;
                            throw new InvalidArgumentException('Index generation changed.');
                        }
                        $job = fourcmsSearchIndexWrite($job);
                        $job['cursor'] = bin2hex(random_bytes(16));
                        if ($job['done']) {
                            $job['completion'] = bin2hex(random_bytes(16));
                            $destination .= (str_contains($route, '?') ? '&' : '?') . 'index_receipt=' . $job['completion'];
                        }
                        $site_sess->set_session_var($record, $job);
                    }
                } catch (RuntimeException | mysqli_sql_exception) {
                    $error = $requestedAction === 'emptyindex' ? 'clear_failed' : 'resume';
                    http_response_code(503);
                } catch (InvalidArgumentException) {
                    $error = $job === null ? 'stale' : 'invalid';
                    http_response_code(422);
                } finally {
                    // This is the same named lock used by gallery and ACP media writers.
                    fourcmsUploadCategoryRelease($lock);
                }
                if ($error === null) {
                    header('Location: ' . $destination, true, 303);
                    exit;
                }
            }
        }
    }
} elseif (!in_array($method, ['GET', 'HEAD'], true)
    || in_array($_GET['action'] ?? '', ['buildsearchindex', 'emptyindex'], true)) {
    header('Allow: ' . (isset($_GET['action']) ? 'POST' : 'GET, HEAD, POST'));
    http_response_code(405);
    $error = 'post';
} elseif ($method === 'GET' && $site_sess->get_session_var($clearReceipt)) {
    $site_sess->drop_session_var($clearReceipt);
    $notice = $copy['cleared'];
}

$counts = null;
try {
    $counts = [
        'words' => (int) fourcmsImagesQuery('SELECT COUNT(*) FROM ' . WORDLIST_TABLE)->fetch_row()[0],
        'matches' => (int) fourcmsImagesQuery('SELECT COUNT(*) FROM ' . WORDMATCH_TABLE)->fetch_row()[0],
    ];
} catch (RuntimeException | mysqli_sql_exception) {
    if ($error === null) {
        $error = 'unavailable';
        http_response_code(503);
    }
}
if ($method === 'GET' && $error === null && ($job['done'] ?? false)
    && is_string($_GET['index_receipt'] ?? null) && isset($job['completion'])
    && hash_equals($job['completion'], $_GET['index_receipt'])) {
    $completion = sprintf($copy['completion'], $job['count']);
    unset($job['completion']);
    $site_sess->set_session_var($record, $job);
}
require ROOT_PATH . 'admin/fourcms-admin-search-index-view.php';
