<?php

if (!defined('IN_CP') || !isset($url, $values)) {
    http_response_code(404);
    exit;
}

$copy = match (fourcmsAdminLabels()[0]) {
    'de' => [
        'title' => 'E-Mail senden', 'write' => 'Nachricht', 'subject' => 'Betreff', 'message' => 'Nachrichtentext',
        'recipientsTitle' => 'Empfänger', 'search' => 'Nach Name oder E-Mail suchen', 'filter' => 'Filtern',
        'scope' => 'Die Liste prüft die ersten 50 Treffer auf gültige Adressen. Aktive Konten können ausgewählt werden, wenn sie E-Mails erlauben. Die Auswahl bleibt beim Filtern erhalten.',
        'selected' => 'Zusätzlich ausgewählt', 'empty' => 'Keine passenden Empfänger.', 'preview' => 'Versand prüfen',
        'review' => 'Nachricht vor dem Versand prüfen', 'send' => 'Jetzt senden', 'edit' => 'Entwurf bearbeiten', 'new' => 'Neue Nachricht',
        'copy' => 'Das Galerie-Postfach ist als Empfänger sichtbar. Weitere Adressen bleiben verborgen.',
        'sent' => 'Der Maildienst hat die Nachricht angenommen.',
        'unknown' => 'Die Annahme durch den Maildienst ist unbestätigt. Prüfe den Versand vor einem neuen Versuch.',
        'request' => 'Öffne die Aktion über das Formular.', 'input' => 'Gib einen einzeiligen Betreff und einen Nachrichtentext innerhalb der Feldgrenzen ein.',
        'line' => 'Eine Zeile ist zu lang für den Mailversand. Teile die Zeile mit einem Absatz.',
        'limit' => 'Wähle höchstens 50 Empfänger.', 'recipients' => 'Wähle aktive Konten, die E-Mails erlauben.',
        'sender' => 'Hinterlege eine gültige E-Mail-Adresse in den allgemeinen Einstellungen.',
        'expired' => 'Diese Versandvorschau ist abgelaufen. Prüfe einen aktuellen Entwurf.',
        'changed' => 'Empfänger oder Versandeinstellungen haben sich geändert. Prüfe den Entwurf erneut.',
        'unavailable' => 'Der E-Mail-Versand ist gerade nicht verfügbar.',
    ],
    'es' => [
        'title' => 'Enviar correo', 'write' => 'Mensaje', 'subject' => 'Asunto', 'message' => 'Texto del mensaje',
        'recipientsTitle' => 'Destinatarios', 'search' => 'Buscar por nombre o correo', 'filter' => 'Filtrar',
        'scope' => 'Se comprueban las direcciones de las primeras 50 coincidencias. Puedes elegir cuentas activas que aceptan correo. El filtro conserva la selección.',
        'selected' => 'También seleccionados', 'empty' => 'No hay destinatarios que coincidan.', 'preview' => 'Revisar el envío',
        'review' => 'Revisar el mensaje antes de enviarlo', 'send' => 'Enviar ahora', 'edit' => 'Editar borrador', 'new' => 'Nuevo mensaje',
        'copy' => 'El buzón de la galería es un destinatario visible. Las demás direcciones permanecen ocultas.',
        'sent' => 'El servicio de correo ha aceptado el mensaje.',
        'unknown' => 'El servicio de correo no ha confirmado la aceptación. Comprueba el envío antes de volver a intentarlo.',
        'request' => 'Inicia la acción desde el formulario.', 'input' => 'Introduce un asunto de una sola línea y un texto dentro de los límites.',
        'line' => 'Una línea es demasiado larga para el envío. Divídela con un salto de línea.',
        'limit' => 'Selecciona un máximo de 50 destinatarios.', 'recipients' => 'Selecciona cuentas activas que aceptan correo.',
        'sender' => 'Introduce una dirección de correo válida en la configuración general.',
        'expired' => 'Esta revisión ha caducado. Revisa un borrador actualizado.',
        'changed' => 'Los destinatarios o la configuración han cambiado. Revisa el borrador de nuevo.',
        'unavailable' => 'El envío de correo no está disponible en este momento.',
    ],
    default => [
        'title' => 'Send email', 'write' => 'Message', 'subject' => 'Subject', 'message' => 'Message text',
        'recipientsTitle' => 'Recipients', 'search' => 'Search by name or email', 'filter' => 'Filter',
        'scope' => 'The first 50 matches are checked for valid addresses. You can select active accounts that accept email. Filtering keeps your selection.',
        'selected' => 'Also selected', 'empty' => 'No matching recipients.', 'preview' => 'Review email',
        'review' => 'Review the message before sending', 'send' => 'Send now', 'edit' => 'Edit draft', 'new' => 'New message',
        'copy' => 'The gallery mailbox is a visible recipient. Other selected addresses stay hidden.',
        'sent' => 'The mail transport accepted the message.',
        'unknown' => 'Acceptance by the mail transport is unconfirmed. Verify the delivery before trying again.',
        'request' => 'Start this action from the form.', 'input' => 'Enter a single-line subject and a message within the field limits.',
        'line' => 'A line is too long to send. Split it with a line break.',
        'limit' => 'Select up to 50 recipients.', 'recipients' => 'Select active accounts that allow email.',
        'sender' => 'Set a valid email address in General settings.',
        'expired' => 'This email review has expired. Review a current draft.',
        'changed' => 'The recipients or mail settings have changed. Review the draft again.',
        'unavailable' => 'Email is unavailable right now.',
    ],
};
$escape = 'fourcmsAdminEscape';
$recipientList = static function (array $accounts) use ($escape): void {
    foreach ($accounts as $account) {
        ?><li class="list-group-item text-break">
            <span class="fw-semibold"><?= $escape($account['name']) ?></span>
            <span class="text-secondary d-block"><?= $escape($account['address']) ?></span>
        </li><?php
    }
};
show_admin_header('', ['title' => $copy['title']]);
?>
<?php if ($error !== null): ?>
    <p class="alert alert-warning" role="alert"><?= $escape($copy[$error]) ?></p>
<?php endif; ?>
<?php if ($receipt !== null): ?>
    <p class="alert <?= $receipt === 'sent' ? 'alert-success' : 'alert-warning' ?>" role="status"><?= $escape($copy[$receipt]) ?></p>
    <a class="btn btn-primary" href="<?= $escape($url) ?>"><?= $escape($copy['new']) ?></a>
<?php elseif ($review !== null): ?>
    <form class="card" method="post" action="<?= $escape($url) ?>">
        <?php fourcmsUsersToken(); ?>
        <input type="hidden" name="ticket" value="<?= $escape($review['ticket']) ?>">
        <header class="card-header">
            <h2 class="card-title"><?= $escape($copy['review']) ?></h2>
        </header>
        <div class="card-body row g-3">
            <div class="col-lg-7">
                <h3 class="h4"><?= $escape($copy['subject']) ?></h3>
                <p class="fw-semibold text-break"><?= $escape($review['subject']) ?></p>
                <h3 class="h4"><?= $escape($copy['message']) ?></h3>
                <div class="border rounded p-3 text-break bg-body-tertiary" style="white-space: pre-wrap"
                    data-mail-preview><?= $escape($review['body']) ?></div>
            </div>
            <div class="col-lg-5">
                <h3 class="h4"><?= $escape($copy['recipientsTitle']) ?> <span class="badge bg-secondary-lt"><?= count($review['recipients']) ?></span></h3>
                <p class="text-secondary text-break">
                    <bdi class="d-block fw-semibold"><?= $escape($review['from']) ?></bdi>
                    <?= $escape($copy['copy']) ?>
                </p>
                <ul class="list-group"><?php $recipientList($review['recipients']); ?></ul>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
            <button type="submit" class="btn" name="action" value="editdraft"><?= $escape($copy['edit']) ?></button>
            <button type="submit" class="btn btn-primary" name="action" value="sendemails"><?= $escape($copy['send']) ?></button>
        </div>
    </form>
<?php else: ?>
    <form class="card" method="post" action="<?= $escape($url) ?>">
        <?php fourcmsUsersToken(); ?>
        <div class="card-body row g-4">
            <section class="col-lg-7" aria-labelledby="mail-message">
                <h2 id="mail-message" class="h3"><?= $escape($copy['write']) ?></h2>
                <label class="form-label" for="mail-subject"><?= $escape($copy['subject']) ?></label>
                <input class="form-control mb-3" id="mail-subject" name="subject" maxlength="240" required value="<?= $escape($values['subject']) ?>">
                <label class="form-label" for="mail-body"><?= $escape($copy['message']) ?></label>
                <textarea class="form-control" id="mail-body" name="message" rows="10" maxlength="16000" required><?= $escape($values['message']) ?></textarea>
            </section>
            <section class="col-lg-5" aria-labelledby="mail-recipients">
                <h2 id="mail-recipients" class="h3"><?= $escape($copy['recipientsTitle']) ?></h2>
                <p class="text-secondary"><?= $escape($copy['scope']) ?></p>
                <label class="form-label" for="mail-query"><?= $escape($copy['search']) ?></label>
                <div class="input-group mb-3">
                    <input class="form-control" id="mail-query" name="query" maxlength="240" value="<?= $escape($values['search']) ?>">
                    <button class="btn" type="submit" name="action" value="emailusers" formnovalidate><?= $escape($copy['filter']) ?></button>
                </div>
                <?php $outside = array_diff_key($selected, $matches); ?>
                <?php foreach (['selected' => $outside, 'recipientsTitle' => $matches] as $group => $accounts): ?>
                    <?php if ($accounts === []) { continue; } ?>
                    <?php if ($group === 'selected'): ?><h3 class="h4"><?= $escape($copy[$group]) ?></h3><?php endif; ?>
                    <ul class="list-group mb-3">
                    <?php foreach ($accounts as $id => $account): ?>
                        <li class="list-group-item">
                            <label class="form-check mb-0 text-break">
                                <input class="form-check-input" type="checkbox" name="recipients[]" value="<?= $id ?>"
                                    <?= isset($selected[$id]) ? 'checked' : '' ?>>
                                <span class="form-check-label fw-semibold"><?= $escape($account['name']) ?></span>
                                <span class="form-check-description"><?= $escape($account['address']) ?></span>
                            </label>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endforeach; ?>
                <?php if ($matches === []): ?>
                    <p class="text-secondary mb-0"><?= $escape($copy['empty']) ?></p>
                <?php endif; ?>
            </section>
        </div>
        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary" name="action" value="previewemail"><?= $escape($copy['preview']) ?></button>
        </div>
    </form>
<?php endif; ?>
<?php show_admin_footer(); ?>
