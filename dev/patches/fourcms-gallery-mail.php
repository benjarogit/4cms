<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsGallerySendMail(Email $mail, string $operation): bool
{
    $mail->no_error = 1;
    set_error_handler(static function (int $severity, string $message): bool {
        if (!(error_reporting() & $severity)
            || !preg_match('/\A(?:mail|fsockopen|fgets|fputs|stream_set_timeout|fclose)\(\): /', $message)) {
            return false;
        }
        throw new RuntimeException('The local mail transport rejected the message.');
    }, E_WARNING);
    try {
        if ($mail->send_email()) {
            return true;
        }
    } catch (Throwable) {
        // Report transport errors without logging the message or address.
    } finally {
        restore_error_handler();
    }
    error_log('4cms ' . $operation . ' mail delivery failed.');
    return false;
}
