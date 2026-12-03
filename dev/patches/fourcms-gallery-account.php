<?php

if (!defined('ROOT_PATH')) {
    http_response_code(404);
    exit;
}

function fourcmsGalleryLoginDestination(string $destination): string
{
    $destination = html_entity_decode($destination, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (!preg_match('/\A(?:categories|details|search|top|lightbox)\.php(?:\?[a-zA-Z0-9_%&=+.,~-]*)?\z/', $destination)) {
        return 'index.php';
    }
    return $destination;
}

function fourcmsGalleryRegistrationFields(array $definitions, array $submitted): string
{
    global $site_db, $lang;
    if (!$definitions) {
        return '';
    }

    $columns = $site_db->get_table_fields(USERS_TABLE);
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '';
    foreach ($definitions as $name => $definition) {
        if (!isset($columns[$name]) || !preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $name)) {
            continue;
        }
        $label = $escape((string)$definition[0]);
        $value = isset($submitted[$name]) && is_string($submitted[$name]) ? stripslashes($submitted[$name]) : '';
        if ($definition[1] === 'radio') {
            $selected = $value === '' ? 1 : (int)$value;
            $html .= '<fieldset class="fourcms-account-choice"><legend>' . $label . '</legend>';
            foreach ([1 => 'yes', 0 => 'no'] as $option => $key) {
                $html .= '<label><input type="radio" name="' . $name . '" value="' . $option . '"'
                    . ($selected === $option ? ' checked' : '') . '> ' . $escape($lang[$key]) . '</label>';
            }
            $html .= '</fieldset>';
        } else {
            $html .= '<label>' . $label . '<input type="text" name="' . $name . '" value="' . $escape($value) . '"'
                . (!empty($definition[2]) ? ' required' : '') . '></label>';
        }
    }
    return $html;
}
