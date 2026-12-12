<?php

declare(strict_types=1);

$cssVersion = (string) @filemtime(__DIR__ . '/assets/css/app.css');
$glcssVersion = (string) @filemtime(__DIR__ . '/assets/css/glquest.css');
$jsVersion = (string) @filemtime(__DIR__ . '/assets/js/app.js');
$vendorVersion = (string) @filemtime(__DIR__ . '/assets/js/glsl-mode.js');
?><!doctype html>
<html lang="pl" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#080c0a">
    <meta name="description" content="GLQuest — akademia nowoczesnego OpenGL 4.6. Od pierwszego trójkąta przez PBR, cienie i compute shadery aż po architekturę silnika. Kod C++ i GLSL testujesz w Visual Studio.">
    <title>GLQuest — akademia OpenGL 4.6</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%2316a34a'/%3E%3Ctext x='32' y='43' font-family='Arial,Helvetica,sans-serif' font-size='24' font-weight='bold' fill='%23ffffff' text-anchor='middle'%3EGL%3C/text%3E%3C/svg%3E">
    <script>
        (function () {
            try {
                var saved = JSON.parse(localStorage.getItem('glquest:v1') || '{}');
                var theme = saved && saved.profile && saved.profile.theme ? saved.profile.theme : 'dark';
                if (theme === 'system') {
                    theme = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                }
                document.documentElement.dataset.theme = theme;
            } catch (error) {
                document.documentElement.dataset.theme = 'dark';
            }
        }());
    </script>
    <link rel="preload" href="assets/fonts/manrope-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="assets/fonts/jetbrains-mono-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/css/app.css?v=<?= htmlspecialchars($cssVersion, ENT_QUOTES) ?>">
    <link rel="stylesheet" href="assets/css/glquest.css?v=<?= htmlspecialchars($glcssVersion, ENT_QUOTES) ?>">
    <link rel="stylesheet" href="assets/vendor/codemirror/codemirror.min.css">
</head>
<body>
    <a class="skip-link" href="#main-content">Przejdź do treści</a>

    <div id="app" class="app is-booting" aria-busy="true">
        <div class="boot-screen">
            <div class="boot-mark" aria-hidden="true">
                <span class="logo-brace">G</span><span class="logo-slash">L</span>
            </div>
            <p class="boot-title">GLQuest</p>
            <p class="boot-subtitle">Inicjalizujemy kontekst OpenGL 4.6…</p>
            <div class="boot-bar"><span></span></div>
        </div>
    </div>

    <div id="overlay-root"></div>
    <div id="modal-root"></div>
    <div id="toast-root" class="toast-root" aria-live="polite" aria-atomic="false"></div>
    <canvas id="confetti-canvas" class="confetti-canvas" aria-hidden="true"></canvas>

    <noscript>
        <div class="noscript-card">
            <h1>GLQuest potrzebuje JavaScriptu</h1>
            <p>Włącz JavaScript w przeglądarce, aby przeglądać lekcje, listingi kodu, podglądy renderów i śledzić postępy.</p>
        </div>
    </noscript>

    <script src="assets/vendor/codemirror/codemirror.min.js"></script>
    <script src="assets/vendor/codemirror/mode/clike/clike.min.js"></script>
    <script src="assets/js/glsl-mode.js?v=<?= htmlspecialchars($vendorVersion, ENT_QUOTES) ?>"></script>
    <script type="module" src="assets/js/app.js?v=<?= htmlspecialchars($jsVersion, ENT_QUOTES) ?>"></script>
</body>
</html>
