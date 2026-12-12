<?php

declare(strict_types=1);

/**
 * Waliduje statyczny program nauczania GLQuest.
 *
 * GLQuest nie uruchamia kodu: sprawdzamy strukturę modułów i lekcji,
 * unikalność identyfikatorów, obecność listingów i podglądów oraz to,
 * czy każdy odwołany obraz istnieje na dysku.
 *
 * Użycie: php scripts/validate.php [--module=id]
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Curriculum;

$onlyModule = null;
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--module=')) {
        $onlyModule = substr($argument, 9);
    }
}

const REQUIRED_LESSON_FIELDS = ['title', 'summary', 'content', 'objectives'];
const ALLOWED_BLOCK_TYPES = ['p', 'list', 'steps', 'code', 'image', 'callout', 'table', 'quote'];
const ALLOWED_CODE_LANGS = ['cpp', 'h', 'glsl', 'vert', 'frag', 'comp', 'cmake', 'json', 'bash', 'text'];
const ALLOWED_CALLOUT_VARIANTS = ['info', 'tip', 'warning', 'danger', 'success'];

$modules = Curriculum::modules();

$lessonIds = [];
$moduleIds = [];
$errors = 0;
$warnings = 0;
$checked = 0;
$codeBlocks = 0;
$imageBlocks = 0;
$started = microtime(true);

function fail(string $message): void
{
    global $errors;
    $errors++;
    echo "FAIL $message\n";
}

function warn(string $message): void
{
    global $warnings;
    $warnings++;
    echo "WARN $message\n";
}

function publicPath(string $relative): string
{
    return GLQ_ROOT . '/public/' . ltrim($relative, '/');
}

function imageExists(string $src): bool
{
    $relative = ltrim(str_replace('/\\', '/', $src), '/');
    if (!str_starts_with($relative, 'assets/')) {
        $relative = 'assets/' . $relative;
    }
    return is_file(publicPath($relative));
}

echo "GLQuest — walidacja programu nauczania\n";
echo str_repeat('=', 52) . "\n";

foreach ($modules as $module) {
    if ($onlyModule !== null && $module['id'] !== $onlyModule) {
        continue;
    }

    $moduleLabel = isset($module['id']) ? (string) $module['id'] : '(brak id)';

    foreach (['id', 'title', 'subtitle', 'description', 'outcome', 'level', 'color', 'icon', 'image', 'lessons'] as $field) {
        if (empty($module[$field])) {
            fail("moduł $moduleLabel — brak pola $field");
            continue 2;
        }
    }

    if (isset($moduleIds[$module['id']])) {
        fail("moduł $moduleLabel — powtórzony identyfikator modułu");
        continue;
    }
    $moduleIds[$module['id']] = true;

    if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $module['color'])) {
        fail("moduł $moduleLabel — kolor nie jest poprawnym HEX");
    }

    if (!is_file(publicPath((string) $module['image']))) {
        fail("moduł $moduleLabel — brak obrazu {$module['image']}");
    }

    $lessons = $module['lessons'];
    if (count($lessons) !== 4) {
        warn("moduł $moduleLabel — oczekiwano 4 lekcji, jest " . count($lessons));
    }

    echo sprintf("MODUŁ %-16s %-42s %d lekcji\n", $module['id'], mb_substr($module['title'], 0, 40), count($lessons));

    foreach ($lessons as $lesson) {
        $checked++;
        $label = $lesson['id'] ?? '(brak id)';

        foreach (REQUIRED_LESSON_FIELDS as $field) {
            if (empty($lesson[$field])) {
                fail("$label — brak pola $field");
                continue 2;
            }
        }

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $lesson['id'])) {
            fail("$label — identyfikator powinien być slugiem (a-z, 0-9, myślniki)");
        }

        if (isset($lessonIds[$lesson['id']])) {
            fail("$label — powtórzony identyfikator lekcji");
            continue;
        }
        $lessonIds[$lesson['id']] = true;

        $minutes = (int) ($lesson['minutes'] ?? 0);
        if ($minutes < 5 || $minutes > 60) {
            fail("$label — czas $minutes min poza zakresem 5–60");
        }

        $xp = (int) ($lesson['xp'] ?? 0);
        if ($xp < 10 || $xp > 120) {
            fail("$label — XP $xp poza zakresem 10–120");
        }

        if (count($lesson['objectives']) < 2) {
            warn("$label — mniej niż 2 cele nauczania");
        }

        if (empty($lesson['files'])) {
            warn("$label — brak listy plików");
        }

        if (empty($lesson['keywords'])) {
            warn("$label — brak słów kluczowych");
        }

        $codeInLesson = 0;
        $imageInLesson = 0;

        foreach ($lesson['content'] as $index => $block) {
            if (!is_array($block) || !isset($block['type'])) {
                fail("$label — blok #$index nie ma typu");
                continue;
            }

            $type = (string) $block['type'];
            if (!in_array($type, ALLOWED_BLOCK_TYPES, true)) {
                fail("$label — nieznany typ bloku: $type");
                continue;
            }

            if ($type === 'p' && empty($block['html'])) {
                fail("$label — pusty akapit #$index");
            }

            if ($type === 'code') {
                $codeInLesson++;
                $codeBlocks++;
                if (trim((string) ($block['code'] ?? '')) === '') {
                    fail("$label — blok kodu #$index jest pusty");
                }
                $lang = (string) ($block['lang'] ?? '');
                if (!in_array($lang, ALLOWED_CODE_LANGS, true)) {
                    fail("$label — nieobsługiwany język kodu: $lang");
                }
                if (empty($block['file'])) {
                    warn("$label — blok kodu #$index nie ma nazwy pliku");
                }
            }

            if ($type === 'image') {
                $imageInLesson++;
                $imageBlocks++;
                $src = (string) ($block['src'] ?? '');
                if ($src === '') {
                    fail("$label — blok obrazu #$index bez src");
                } elseif (!imageExists($src)) {
                    fail("$label — brak pliku obrazu: $src");
                }
                if (empty($block['alt'])) {
                    warn("$label — obraz #$index bez tekstu alternatywnego");
                }
            }

            if ($type === 'callout') {
                $variant = (string) ($block['variant'] ?? 'info');
                if (!in_array($variant, ALLOWED_CALLOUT_VARIANTS, true)) {
                    fail("$label — nieznany wariant calloutu: $variant");
                }
                if (empty($block['html'])) {
                    fail("$label — pusty callout #$index");
                }
            }

            if ($type === 'list' && empty($block['items'])) {
                fail("$label — pusta lista #$index");
            }

            if ($type === 'steps' && empty($block['items'])) {
                fail("$label — puste kroki #$index");
            }

            if ($type === 'table') {
                if (empty($block['headers']) || empty($block['rows'])) {
                    fail("$label — niepełna tabela #$index");
                } else {
                    $columns = count($block['headers']);
                    foreach ($block['rows'] as $rowIndex => $row) {
                        if (count($row) !== $columns) {
                            fail("$label — wiersz $rowIndex tabeli ma inną liczbę kolumn");
                        }
                    }
                }
            }
        }

        if ($codeInLesson === 0) {
            fail("$label — lekcja nie zawiera żadnego listingu kodu");
        }

        if ($imageInLesson === 0) {
            warn("$label — lekcja nie zawiera podglądu obrazu");
        }

        echo sprintf(
            "  OK  %-24s %2d min · %3d XP · %d kodu · %d obrazów\n",
            $label,
            $minutes,
            $xp,
            $codeInLesson,
            $imageInLesson
        );
    }

    echo "\n";
}

$elapsed = round(microtime(true) - $started, 2);
$totals = Curriculum::publicData()['totals'];

echo str_repeat('-', 52) . "\n";
echo "Moduły: {$totals['modules']} · lekcje: {$totals['lessons']} · minuty: {$totals['minutes']} · XP: {$totals['xp']}\n";
echo "Listingi kodu: {$totals['codeBlocks']} · podglądy: {$totals['images']}\n";
echo "Sprawdzone lekcje: $checked · błędy: $errors · ostrzeżenia: $warnings · czas: {$elapsed}s\n";

exit($errors > 0 ? 1 : 0);
