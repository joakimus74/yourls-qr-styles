<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('QRS_TESTING')) {
    http_response_code(403);
    exit;
}

function qrs_use_lang(string $lang): void
{
    $GLOBALS['qrs_forced_lang'] = $lang === 'sv' ? 'sv' : 'en';
}

function qrs_lang(): string
{
    $forced = $GLOBALS['qrs_forced_lang'] ?? '';
    if ($forced === 'sv' || $forced === 'en') {
        return $forced;
    }
    $saved = function_exists('qrs_option') ? (string) qrs_option('qrs_ui_lang', '') : '';
    if ($saved === 'sv' || $saved === 'en') {
        return $saved;
    }
    $site = defined('YOURLS_LANG') ? (string) YOURLS_LANG : '';

    return str_starts_with($site, 'sv') ? 'sv' : 'en';
}

function qrs_t(string $key): string
{
    $strings = qrs_strings();
    $lang = qrs_lang();

    return $strings[$lang][$key] ?? $strings['en'][$key] ?? $key;
}

/**
 * @return array<string, array<string, string>>
 */
function qrs_strings(): array
{
    return [
        'en' => [
            'title' => 'QR styles',
            'intro' => 'Choose how a short link’s QR code looks. Plain is black on white and stays the default until you pick something else.',
            'language' => 'Language',
            'english' => 'English',
            'swedish' => 'Svenska',
            'styles' => 'Styles',
            'name' => 'Name',
            'label' => 'Label',
            'description' => 'Description',
            'modules' => 'Module colour',
            'background' => 'Background colour',
            'eyes' => 'Eye colour',
            'shape' => 'Module shape',
            'square' => 'Square',
            'rounded' => 'Rounded',
            'dot' => 'Dot',
            'margin' => 'Quiet zone',
            'logo' => 'Centre logo, SVG',
            'logo_hint' => 'Optional. Scripts are removed. A logo uses error correction H. Remote addresses are not fetched.',
            'contrast' => 'Contrast',
            'logo_contrast' => 'Logo',
            'save' => 'Save style',
            'preview' => 'Preview without saving',
            'delete' => 'Delete',
            'builtin' => 'Built in',
            'custom' => 'Custom',
            'default' => 'Default style',
            'make_default' => 'Use as default',
            'make_default_named' => 'Use %s as the default',
            'edit' => 'Edit',
            'new' => 'New style',
            'links' => 'Style for one short link',
            'keyword' => 'Keyword',
            'keyword_hint' => 'The short keyword, such as demo.',
            'apply' => 'Save link style',
            'clear' => 'Use the default style',
            'download_svg' => 'Download SVG',
            'download_png' => 'Download PNG',
            'problem' => 'There is a problem with the form',
            'saved' => 'Style saved.',
            'deleted' => 'Style deleted.',
            'default_saved' => 'Default style saved.',
            'link_saved' => 'Link style saved.',
            'previewing' => 'Preview only. Nothing was saved.',
            'refused' => 'This style was not saved.',
            'back' => 'Back to plugins',
            'eye_hint' => 'Leave empty to use the module colour. Finder eyes stay square so scanners can find them.',
            'shape_hint' => 'Dots and rounded corners apply to data modules. Finder eyes stay square.',
            'helsingborg_note' => 'Helsingborg styles use the city shield when optional/helsingborg-marks is installed. The coat of arms is protected. It was supplied for this installation by someone with the right to use it. Anyone else needs their own right. Delete that folder if you do not have it. Modules stay dark on a light ground, and every pair is at least 7:1.',
            'on_this_page' => 'On this page',
        ],
        'sv' => [
            'title' => 'QR-stilar',
            'intro' => 'Välj hur QR-koden för en kort länk ska se ut. Enkel är svart på vitt och förblir standard tills du väljer något annat.',
            'language' => 'Språk',
            'english' => 'English',
            'swedish' => 'Svenska',
            'styles' => 'Stilar',
            'name' => 'Namn',
            'label' => 'Etikett',
            'description' => 'Beskrivning',
            'modules' => 'Modulens färg',
            'background' => 'Bakgrundens färg',
            'eyes' => 'Ögats färg',
            'shape' => 'Modulens form',
            'square' => 'Fyrkant',
            'rounded' => 'Rundad',
            'dot' => 'Prick',
            'margin' => 'Lugn zon',
            'logo' => 'Logotyp i mitten, SVG',
            'logo_hint' => 'Valfritt. Skript tas bort. En logotyp använder felkorrigering H. Inga adresser hämtas.',
            'contrast' => 'Kontrast',
            'logo_contrast' => 'Logotyp',
            'save' => 'Spara stil',
            'preview' => 'Förhandsvisa utan att spara',
            'delete' => 'Ta bort',
            'builtin' => 'Inbyggd',
            'custom' => 'Egen',
            'default' => 'Standardstil',
            'make_default' => 'Använd som standard',
            'make_default_named' => 'Använd %s som standard',
            'edit' => 'Redigera',
            'new' => 'Ny stil',
            'links' => 'Stil för en kort länk',
            'keyword' => 'Nyckelord',
            'keyword_hint' => 'Det korta nyckelordet, till exempel demo.',
            'apply' => 'Spara länkens stil',
            'clear' => 'Använd standardstilen',
            'download_svg' => 'Hämta SVG',
            'download_png' => 'Hämta PNG',
            'problem' => 'Det är ett problem med formuläret',
            'saved' => 'Stilen sparades.',
            'deleted' => 'Stilen togs bort.',
            'default_saved' => 'Standardstilen sparades.',
            'link_saved' => 'Länkens stil sparades.',
            'previewing' => 'Bara förhandsvisning. Ingenting sparades.',
            'refused' => 'Den här stilen sparades inte.',
            'back' => 'Tillbaka till tillägg',
            'eye_hint' => 'Lämna tomt för att använda modulens färg. Sökarögonen förblir fyrkantiga så att läsare hittar dem.',
            'shape_hint' => 'Prickar och rundade hörn gäller datamoduler. Sökarögonen förblir fyrkantiga.',
            'helsingborg_note' => 'Helsingborgsstilarna använder stadsvapnet när optional/helsingborg-marks finns. Vapnet är skyddat. Det lämnades för den här installationen av någon som har rätt att använda det. Andra behöver egen rätt. Ta bort mappen om du saknar den rätten. Modulerna är mörka på ljus botten, och varje färgpar är minst 7:1.',
            'on_this_page' => 'På den här sidan',
        ],
    ];
}
