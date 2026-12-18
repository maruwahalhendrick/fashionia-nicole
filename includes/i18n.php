<?php
declare(strict_types=1);

/**
 * Bilingual UI helpers (English default, Indonesian optional).
 */
function available_languages(): array
{
    return ['en', 'id'];
}

function current_lang(): string
{
    $lang = (string) ($_SESSION['lang'] ?? 'en');
    return in_array($lang, available_languages(), true) ? $lang : 'en';
}

function set_lang_from_request(): void
{
    $lang = (string) ($_GET['lang'] ?? '');
    if (in_array($lang, available_languages(), true)) {
        $_SESSION['lang'] = $lang;
    }
}

function translation_dictionary(): array
{
    static $dictionary = null;
    if ($dictionary === null) {
        $dictionary = require __DIR__ . '/translations.php';
    }
    return $dictionary;
}

function t(string $key, array $params = []): string
{
    $dictionary = translation_dictionary();
    $lang = current_lang();
    $text = $dictionary[$lang][$key] ?? $dictionary['en'][$key] ?? $key;
    return $params ? strtr($text, $params) : $text;
}

function lang_url(string $lang): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $parts = parse_url($uri);
    $path = $parts['path'] ?? '/';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    $query['lang'] = $lang;
    return $path . '?' . http_build_query($query);
}

function language_switcher(): string
{
    $current = current_lang();
    $html = '<div class="lang-switch" role="group" aria-label="' . e(t('lang.label')) . '">';
    foreach (['en' => 'EN', 'id' => 'ID'] as $code => $label) {
        $active = $code === $current;
        $html .= '<a href="' . e(lang_url($code)) . '" class="' . ($active ? 'active' : '') . '"'
            . ($active ? ' aria-current="true"' : '')
            . ' lang="' . $code . '" title="' . e($code === 'id' ? 'Bahasa Indonesia' : 'English') . '">'
            . $label . '</a>';
    }
    return $html . '</div>';
}

function category_label(string $name): string
{
    $key = 'category.' . strtolower(trim($name));
    $dictionary = translation_dictionary();
    if (isset($dictionary[current_lang()][$key]) || isset($dictionary['en'][$key])) {
        return t($key);
    }
    return $name;
}

function status_label(string $status): string
{
    $key = 'status.' . strtolower(trim($status));
    $dictionary = translation_dictionary();
    if (isset($dictionary[current_lang()][$key]) || isset($dictionary['en'][$key])) {
        return t($key);
    }
    return $status;
}

function payment_method_label(string $method): string
{
    $key = 'payment.' . strtolower(str_replace([' ', '-'], '_', trim($method)));
    $dictionary = translation_dictionary();
    if (isset($dictionary[current_lang()][$key]) || isset($dictionary['en'][$key])) {
        return t($key);
    }
    return $method;
}
