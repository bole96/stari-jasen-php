<?php
declare(strict_types=1);

function siteLanguage(): string
{
    return $GLOBALS['siteLanguage'];
}

function tr(string $text): string
{
    if ($text === '') {
        return $text;
    }

    static $dictionary;
    $dictionary ??= require __DIR__ . '/translations.php';
    if (siteLanguage() === 'en') {
        return $dictionary[$text] ?? $text;
    }

    // Keep technical names and photo credits in their original spelling.
    return preg_replace_callback(
        '~config\.php|MySQL|RSD|URL|(?:Vacant0|ZhengZhou), Wikimedia Commons \(CC BY(?:-SA)? 4\.0\)|%s|[A-Za-zČĆŽŠĐčćžšđ]+~u',
        static function (array $match): string {
            static $letters;
            $letters ??= array_combine(
                explode(' ', 'DŽ Dž dž LJ Lj lj NJ Nj nj A B C Č Ć D Đ E F G H I J K L M N O P R S Š T U V Z Ž a b c č ć d đ e f g h i j k l m n o p r s š t u v z ž'),
                explode(' ', 'Џ Џ џ Љ Љ љ Њ Њ њ А Б Ц Ч Ћ Д Ђ Е Ф Г Х И Ј К Л М Н О П Р С Ш Т У В З Ж а б ц ч ћ д ђ е ф г х и ј к л м н о п р с ш т у в з ж')
            );
            return preg_match('~^(?:config\.php|MySQL|RSD|URL|%s)$|Wikimedia Commons~', $match[0])
                ? $match[0]
                : strtr($match[0], $letters);
        },
        $text
    ) ?? $text;
}

function languageLinks(): string
{
    $links = [];
    foreach (['sr-Cyrl' => 'Српски', 'en' => 'English'] as $code => $label) {
        $query = http_build_query(array_replace($_GET, ['lang' => $code]), '', '&', PHP_QUERY_RFC3986);
        $current = siteLanguage() === $code ? ' aria-current="true"' : '';
        $links[] = '<a href="?' . e($query) . '" lang="' . $code . '"' . $current . '>' . $label . '</a>';
    }
    $label = siteLanguage() === 'en' ? 'Language' : 'Језик';
    return '<span class="language-links" role="group" aria-label="' . $label . '">' . implode(' ', $links) . '</span>';
}

$requestedLanguage = $_GET['lang'] ?? null;
$storedLanguage = $_COOKIE['stari_jasen_demo_language'] ?? null;
$GLOBALS['siteLanguage'] = in_array($requestedLanguage, ['sr-Cyrl', 'en'], true)
    ? $requestedLanguage
    : ($storedLanguage === 'en' ? 'en' : 'sr-Cyrl');

if (in_array($requestedLanguage, ['sr-Cyrl', 'en'], true) && $requestedLanguage !== $storedLanguage) {
    setcookie('stari_jasen_demo_language', $requestedLanguage, [
        'expires' => time() + 31536000,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
