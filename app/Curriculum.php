<?php

declare(strict_types=1);

namespace App;

/**
 * Loads the curriculum once and exposes the public shape consumed by the SPA.
 *
 * GLQuest never ships executable tests: every lesson is static theory, code
 * listings and rendered previews. The content is authored locally in PHP
 * files and therefore trusted.
 */
final class Curriculum
{
    /** @var array<int, array<string, mixed>>|null */
    private static ?array $modules = null;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function modules(): array
    {
        if (self::$modules !== null) {
            return self::$modules;
        }

        $data = require GLQ_CONTENT . '/curriculum.php';
        $modules = $data['modules'] ?? [];

        foreach ($modules as $moduleIndex => &$module) {
            $module['number'] = $moduleIndex + 1;
            $module['lessonCount'] = count($module['lessons'] ?? []);
            $module['totalMinutes'] = 0;
            $module['totalXp'] = 0;
            $module['image'] = $module['image'] ?? 'assets/img/final.svg';

            foreach ($module['lessons'] as &$lesson) {
                $lesson['moduleId'] = $module['id'];
                $lesson['moduleTitle'] = $module['title'];
                $lesson['moduleNumber'] = $module['number'];
                $lesson['moduleColor'] = $module['color'] ?? '#22c55e';
                $lesson['moduleLevel'] = $module['level'] ?? 'Początkujący';
                $lesson['standard'] = $lesson['standard'] ?? ($module['standard'] ?? 'opengl');
                $lesson['minutes'] = (int) ($lesson['minutes'] ?? 15);
                $lesson['xp'] = (int) ($lesson['xp'] ?? 30);
                $lesson['objectives'] = array_values($lesson['objectives'] ?? []);
                $lesson['keywords'] = array_values($lesson['keywords'] ?? []);
                $lesson['files'] = array_values($lesson['files'] ?? []);
                $lesson['content'] = array_values($lesson['content'] ?? []);

                $module['totalMinutes'] += $lesson['minutes'];
                $module['totalXp'] += $lesson['xp'];
            }
            unset($lesson);
        }
        unset($module);

        self::$modules = $modules;
        return self::$modules;
    }

    /**
     * @return array<string, mixed>
     */
    public static function publicData(): array
    {
        $modules = [];
        $totalLessons = 0;
        $totalMinutes = 0;
        $totalXp = 0;
        $totalCode = 0;
        $totalImages = 0;

        foreach (self::modules() as $module) {
            $lessons = [];

            foreach ($module['lessons'] as $lesson) {
                $blocks = [];
                foreach ($lesson['content'] as $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    if (($block['type'] ?? '') === 'code') {
                        $totalCode++;
                    }
                    if (($block['type'] ?? '') === 'image') {
                        $totalImages++;
                    }
                    $blocks[] = $block;
                }

                $lessons[] = [
                    'id' => $lesson['id'],
                    'title' => $lesson['title'],
                    'summary' => $lesson['summary'] ?? '',
                    'minutes' => $lesson['minutes'],
                    'xp' => $lesson['xp'],
                    'objectives' => $lesson['objectives'],
                    'keywords' => $lesson['keywords'],
                    'files' => $lesson['files'],
                    'content' => $blocks,
                    'moduleId' => $module['id'],
                    'moduleTitle' => $module['title'],
                    'moduleNumber' => $module['number'],
                    'moduleColor' => $module['color'] ?? '#22c55e',
                    'moduleLevel' => $module['level'] ?? 'Początkujący',
                    'standard' => $lesson['standard'],
                ];

                $totalLessons++;
                $totalMinutes += $lesson['minutes'];
                $totalXp += $lesson['xp'];
            }

            $modules[] = [
                'id' => $module['id'],
                'number' => $module['number'],
                'title' => $module['title'],
                'subtitle' => $module['subtitle'] ?? '',
                'description' => $module['description'] ?? '',
                'outcome' => $module['outcome'] ?? '',
                'level' => $module['level'] ?? 'Początkujący',
                'color' => $module['color'] ?? '#22c55e',
                'icon' => $module['icon'] ?? 'layers',
                'image' => $module['image'],
                'standard' => $module['standard'] ?? 'opengl',
                'stack' => array_values($module['stack'] ?? []),
                'lessonCount' => $module['lessonCount'],
                'totalMinutes' => $module['totalMinutes'],
                'totalXp' => $module['totalXp'],
                'lessons' => $lessons,
            ];
        }

        return [
            'version' => GLQ_VERSION,
            'generatedAt' => date(DATE_ATOM),
            'standard' => GLQ_STANDARD,
            'language' => GLQ_LANGUAGE,
            'hostLanguage' => GLQ_HOST_LANGUAGE,
            'modules' => $modules,
            'totals' => [
                'modules' => count($modules),
                'lessons' => $totalLessons,
                'minutes' => $totalMinutes,
                'xp' => $totalXp,
                'codeBlocks' => $totalCode,
                'images' => $totalImages,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findLesson(string $id): ?array
    {
        foreach (self::modules() as $module) {
            foreach ($module['lessons'] as $lesson) {
                if ($lesson['id'] === $id) {
                    return ['lesson' => $lesson, 'module' => $module];
                }
            }
        }

        return null;
    }
}
