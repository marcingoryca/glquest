FULL AI GENERATED PLATFORM at the moment!

Use with extreme caution and at own risk

Now in Polish only

# GLQuest

Lokalna akademia **OpenGL 4.6 Core**: **11 modułów, 44 lekcje i 101 listingów kodu** — od pierwszego trójkąta po PBR, compute shadery i architekturę renderera. Bez kompilatora w przeglądarce: każdy przykład kopiujesz do Visual Studio 2022 i uruchamiasz na prawdziwym GPU.

## Co znajdziesz w środku

- **Pełna ścieżka** — kontekst 4.6 Core, VAO/VBO, GLSL 4.60, transformacje, kamera, tekstury, oświetlenie, cienie kaskadowe, Assimp, instancing, post-processing, PBR, IBL, woda, cząstki, compute i GPU-driven rendering.
- **Nowoczesny standard** — OpenGL **4.6 Core**, GLSL **4.60**, C++**20**, GLFW, GLEW, GLM, Assimp i stb_image, budowane przez CMake i vcpkg w Visual Studio 2022.
- **Direct State Access** — listingi używają `glCreateBuffers`, `glNamedBufferData`, `glTextureStorage2D` i `glBindTextureUnit`, zamiast przestarzałych globalnych wiązań.
- **Podglądy efektów** — każda lekcja ma deterministyczny obraz SVG pokazujący, co produkuje omawiany kod (scena, diagram potoku, G-buffer, mapa cieni itd.).
- **Zero uruchamiania kodu** — aplikacja nie kompiluje, nie testuje i nie wysyła kodu na serwer. To celowo statyczna platforma do nauki i kopiowania przykładów.
- **Postęp lokalnie** — XP, poziomy, serie nauki, osiągnięcia i notatki w `localStorage`; ukończenie lekcji zaznaczasz ręcznie.
- **Tryb ciemny i jasny**, wyszukiwarka `Ctrl+K`, ściągawka (projekt, API, GLSL, macierze, debug) i pełna obsługa urządzeń mobilnych.
- **Zero CDN** — CodeMirror, fonty i cały interfejs są serwowane lokalnie.

## Wymagania

- **PHP 8.4+** (CLI) z rozszerzeniem `mbstring`.
- Windows, macOS lub Linux. Nie potrzeba Composera, Node.js ani żadnego menedżera pakietów, żeby uruchomić aplikację.

Do **nauki** według materiału potrzebujesz dodatkowo:

- **Visual Studio 2022** z workloadem *Desktop development with C++* i narzędziami CMake,
- **vcpkg** z pakietami `glfw3`, `glew`, `glm`, `assimp`, `stb`,
- karty graficznej wspierającej OpenGL 4.6 Core.

Sprawdź PHP:

```powershell
php -v
```

## Uruchomienie

W katalogu `glquest`:

```powershell
# PowerShell
.\start.ps1
```

```bat
:: cmd.exe
start.bat
```

Serwer wystartuje pod adresem **http://127.0.0.1:8127**. Inny port wybierzesz tak:

```powershell
.\start.ps1 -Port 9000
```

```bat
start.bat 9000
```

Ręcznie (bez skryptów):

```powershell
php -S 127.0.0.1:8127 -t public
```

> Otwieraj aplikację przez `http://127.0.0.1:8127/`, a nie przez `file://`. SPA pobiera treść z `public/api.php`.

## Jak to działa

```
glquest/
├── app/                    logika aplikacji (bez frameworka)
│   ├── bootstrap.php       ścieżki, autoloader, stałe GLQ_*
│   └── Curriculum.php      ładowanie treści i payload dla SPA
├── content/
│   ├── curriculum.php      manifest ścieżki nauki
│   └── modules/            11 modułów z 44 lekcjami
├── public/
│   ├── index.php           powłoka SPA
│   ├── api.php             endpointy JSON (bootstrap, health)
│   └── assets/
│       ├── css/            design system + style kursu
│       ├── js/             waniliowe ES modules, routing, widoki
│       ├── img/            60 podglądów SVG generowanych lokalnie
│       ├── vendor/         CodeMirror + tryb C/C++
│       └── fonts/          Manrope i JetBrains Mono
├── scripts/
│   ├── make-art.mjs        generator podglądów SVG (Node.js)
│   └── validate.php        walidacja struktury i treści
└── storage/                logi PHP (bez danych użytkownika)
```

- **Backend** to czysty PHP: brak zależności, prosty autoloader i dwa endpointy API.
- **Frontend** to waniliowe ES modules: routing po hashu, widoki, read-only CodeMirror z trybami C++ i GLSL oraz własny system komponentów.
- **Postęp** jest zapisywany wyłącznie lokalnie w przeglądarce. Serwer nie przechowuje danych użytkownika.

### API

| Endpoint | Opis |
| --- | --- |
| `GET api.php?action=bootstrap` | moduły, lekcje, bloki treści i statystyki kursu |
| `GET api.php?action=health` | diagnostyka treści i środowiska |

Nie ma endpointów `run`, `playground` ani `solution` — GLQuest nie wykonuje kodu.

## Podglądy SVG

Obrazy w `public/assets/img/` są generowane deterministycznie przez `scripts/make-art.mjs`. Skrypt składa sceny z gradientów, siatek, cieni i diagramów — bez zewnętrznych bibliotek graficznych. Aby je odtworzyć po zmianach:

```powershell
node scripts/make-art.mjs
```

Wymaga to Node.js **tylko przy edycji podglądów**; do korzystania z platformy nie jest potrzebny.

## Dodawanie treści

Lekcje są zwykłymi plikami PHP zwracającymi tablice. Nowy moduł wystarczy dodać do `content/modules/` — manifest wczytuje wszystkie pliki `*.php` w kolejności nazw. Każda lekcja zawiera cele, słowa kluczowe, listę plików oraz bloki treści:

| Blok | Pola |
| --- | --- |
| `p` | `html` |
| `list` | `items[]` |
| `steps` | `items[]` z `title` i `html` |
| `code` | `lang`, `file`, `code` |
| `image` | `src`, `alt`, `caption` |
| `callout` | `variant` (`info`, `tip`, `warning`, `danger`, `success`), `title`, `html` |
| `table` | `headers[]`, `rows[][]` |

Po zmianach uruchom walidator:

```powershell
php scripts/validate.php
```

Walidator sprawdza strukturę modułów, unikalność identyfikatorów, zakresy czasu i XP, obecność listingów kodu oraz to, czy każdy odwołany obraz istnieje na dysku. Poprawny wynik kończy się podsumowaniem `błędy: 0 · ostrzeżenia: 0`.

## Skróty klawiszowe

| Skrót | Działanie |
| --- | --- |
| `Ctrl+K` / `Cmd+K` | wyszukiwarka lekcji i modułów |
| `Ctrl+Shift+L` | przełącz motyw |
| `Esc` | zamknij okno lub wyszukiwarkę |

## Licencja i uwagi

Projekt edukacyjny. Treść lekcji i kod aplikacji możesz swobodnie rozwijać na własne potrzeby. Postęp trzymany w `localStorage` zniknie po wyczyszczeniu danych witryny — w Ustawieniach możesz go wyeksportować do pliku JSON i zaimportować na innym urządzeniu.
