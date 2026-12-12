<?php

declare(strict_types=1);

return [
    'id' => 'tekstury',
    'title' => 'Tekstury i materiały',
    'subtitle' => 'Ładowanie, filtrowanie, atlasy i normal mapping',
    'description' => 'Od pliku PNG do materialu PBR: naucz się ładować tekstury przez stb_image, dobierać filtrowanie i anizotropię, pakować wiele warstw w tablice oraz wyprowadzać normalne z mapy normalnych.',
    'outcome' => 'Tworzysz kompletne materiały teksturowane z poprawną przestrzenią kolorów, mipmapami i normal mappingiem.',
    'level' => 'Średni',
    'color' => '#fbbf24',
    'icon' => 'image',
    'image' => 'assets/img/mod-tekstury.svg',
    'standard' => 'opengl',
    'stack' => ['stb_image', 'sRGB', 'mipmapy', 'normal mapping'],
    'lessons' => [
        [
            'id' => 'ladowanie-tekstur',
            'title' => 'Ładowanie tekstur z plików',
            'summary' => 'stb_image, kanały, sRGB, mipmapy i bezpieczne zwalnianie pamięci.',
            'minutes' => 26,
            'xp' => 55,
            'objectives' => [
                'Wczytać obraz przez stb_image',
                'Wybrać format wewnętrzny i przestrzeń kolorów',
                'Wygenerować mipmapy i zwolnić pamięć CPU',
            ],
            'keywords' => ['stb_image', 'GL_SRGB8_ALPHA8', 'mipmapy', 'flip', 'channels'],
            'files' => ['src/Texture.cpp', 'src/Texture.h'],
            'content' => [
                ['type' => 'p', 'html' => 'Teksturę tworzymy z danych w pamięci. <strong>stb_image</strong> to nagłówkowa biblioteka, która wczytuje PNG, JPG, TGA i HDR. W vcpkg instalujesz pakiet <code>stb</code> i używasz <code>stb_image.h</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Texture.cpp', 'code' => <<<'CPP'
#define STB_IMAGE_IMPLEMENTATION
#include <stb_image.h>
#include <GL/glew.h>
#include <cstdio>

GLuint loadTexture(const char* path, bool srgb) {
    stbi_set_flip_vertically_on_load(true);

    int width = 0, height = 0, channels = 0;
    unsigned char* pixels = stbi_load(path, &width, &height, &channels, 4);
    if (!pixels) {
        std::fprintf(stderr, "Nie wczytano %s: %s\n", path, stbi_failure_reason());
        return 0;
    }

    GLenum internalFormat = srgb ? GL_SRGB8_ALPHA8 : GL_RGBA8;

    GLuint texture = 0;
    glCreateTextures(GL_TEXTURE_2D, 1, &texture);
    glTextureStorage2D(texture, 1, internalFormat, width, height);
    glTextureSubImage2D(texture, 0, 0, 0, width, height,
                        GL_RGBA, GL_UNSIGNED_BYTE, pixels);

    glTextureParameteri(texture, GL_TEXTURE_WRAP_S, GL_REPEAT);
    glTextureParameteri(texture, GL_TEXTURE_WRAP_T, GL_REPEAT);
    glTextureParameteri(texture, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
    glTextureParameteri(texture, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
    glGenerateTextureMipmap(texture);

    stbi_image_free(pixels);
    return texture;
}
CPP],
                ['type' => 'p', 'html' => 'Parametr <code>srgb</code> ma znaczenie. Kolorowe tekstury (albedo, emisja) ładuj jako sRGB, żeby GPU zamieniło je na liniową przestrzeń przed cieniowaniem. Mapy danych (normalne, roughness, metallic, AO) muszą pozostać liniowe — inaczej PBR liczy bzdury.'],
                ['type' => 'table', 'headers' => ['Rodzaj mapy', 'Format', 'sRGB'], 'rows' => [
                    ['Albedo / base color', '<code>GL_SRGB8_ALPHA8</code>', 'tak'],
                    ['Emisja', '<code>GL_SRGB8_ALPHA8</code>', 'tak'],
                    ['Normalna', '<code>GL_RGBA8</code>', 'nie'],
                    ['Roughness / metallic', '<code>GL_RGBA8</code>', 'nie'],
                    ['Ambient occlusion', '<code>GL_R8</code>', 'nie'],
                    ['HDR environment', '<code>GL_RGB16F</code>', 'nie (liniowe)'],
                ]],
                ['type' => 'image', 'src' => 'assets/img/ladowanie-tekstur.svg', 'alt' => 'Teksturowana skrzynia z widocznymi krawędziami', 'caption' => 'Skrzynia z teksturą albedo. Zwróć uwagę na powtarzalność wzoru i ostre krawędzie — to zasługa mipmap.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Pamięć i wyrównanie', 'html' => 'Domyślnie OpenGL oczekuje wierszy wyrównanych do 4 bajtów. Dla obrazów o szerokości niebędącej wielokrotnością 4 ustaw <code>glPixelStorei(GL_UNPACK_ALIGNMENT, 1)</code>, inaczej dostaniesz przesunięty obraz.'],
                ['type' => 'list', 'items' => [
                    'Nie ustawiaj <code>STB_IMAGE_IMPLEMENTATION</code> w wielu plikach — tylko w jednym.',
                    'Dla HDR użyj <code>stbi_loadf</code> i formatu <code>GL_RGB16F</code>.',
                    'Zwalniaj <code>pixels</code> natychmiast po wysłaniu do GPU; pamięć CPU nie jest już potrzebna.',
                    'Sprawdzaj <code>stbi_failure_reason()</code> — brak pliku to najczęstszy błąd.',
                ]],
            ],
        ],
        [
            'id' => 'filtrowanie-i-uv',
            'title' => 'Filtrowanie, adresowanie i anizotropia',
            'summary' => 'NEAREST vs LINEAR, mipmapy, wrap modes, border color i LOD bias.',
            'minutes' => 24,
            'xp' => 50,
            'objectives' => [
                'Dobierać minifikację i magnifikację do stylu gry',
                'Ustawiać tryby adresowania UV',
                'Włączyć anizotropię i świadomie sterować LOD',
            ],
            'keywords' => ['GL_NEAREST', 'GL_LINEAR_MIPMAP_LINEAR', 'GL_REPEAT', 'anisotropy', 'LOD bias'],
            'files' => ['src/Texture.cpp', 'shaders/tile.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Filtrowanie decyduje, co GPU robi, gdy texeli jest więcej lub mniej niż pikseli. <strong>Magnifikacja</strong> dotyczy powiększania (mało texeli), <strong>minifikacja</strong> pomniejszania. Dla pixel artu wybierz <code>GL_NEAREST</code>, dla realistycznych materiałów <code>GL_LINEAR</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Typowe konfiguracje', 'code' => <<<'CPP'
// Realistyczna tekstura
glTextureParameteri(tex, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
glTextureParameteri(tex, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
glTextureParameteri(tex, GL_TEXTURE_WRAP_S, GL_REPEAT);
glTextureParameteri(tex, GL_TEXTURE_WRAP_T, GL_REPEAT);
glTextureParameterf(tex, GL_TEXTURE_MAX_ANISOTROPY, 16.0f);

// Pixel art
glTextureParameteri(tex, GL_TEXTURE_MIN_FILTER, GL_NEAREST_MIPMAP_NEAREST);
glTextureParameteri(tex, GL_TEXTURE_MAG_FILTER, GL_NEAREST);

// Dekal na ścianie — bez powtarzania
glTextureParameteri(tex, GL_TEXTURE_WRAP_S, GL_CLAMP_TO_EDGE);
glTextureParameteri(tex, GL_TEXTURE_WRAP_T, GL_CLAMP_TO_EDGE);

// Odbicie w środowisku
glTextureParameteri(env, GL_TEXTURE_WRAP_S, GL_CLAMP_TO_BORDER);
float border[4] = {0.0f, 0.0f, 0.0f, 1.0f};
glTextureParameterfv(env, GL_TEXTURE_BORDER_COLOR, border);
CPP],
                ['type' => 'p', 'html' => 'Anizotropia poprawia jakość tekstur obserwowanych pod ostrym kątem — np. podłóg i jezdni. Wartość 8–16 wystarcza w praktyce; sprawdź limit przez <code>GL_MAX_TEXTURE_MAX_ANISOTROPY</code>.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/tile.frag — skalowanie UV', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uAlbedo;
uniform vec2 uTiling = vec2(4.0, 4.0);
uniform float uLodBias = 0.0;

in vec2 vUv;
out vec4 fragColor;

void main() {
    vec2 uv = vUv * uTiling;
    vec3 color = texture(uAlbedo, uv, uLodBias).rgb;
    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/filtrowanie-i-uv.svg', 'alt' => 'Powiększona szachownica pokazująca filtrowanie NEAREST', 'caption' => 'Ten sam wzór: NEAREST daje ostre bloki, LINEAR rozmywa przejścia. Wybór zależy od stylu, nie od „nowoczesności”.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'LOD bias w shaderze', 'html' => 'Trzeci argument <code>texture()</code> przesuwa poziom mipmapy. Ujemny bias wyostrza, dodatni rozmywa. Do blurów w post-processingu używaj raczej <code>textureLod</code> z jawnym poziomem.'],
                ['type' => 'list', 'items' => [
                    'Bez mipmap <code>GL_LINEAR_MIPMAP_LINEAR</code> jest niekompletny i tekstura może być czarna.',
                    '<code>GL_CLAMP_TO_BORDER</code> wymaga ustawienia koloru granicy.',
                    'Maksymalna anizotropia bywa ograniczona sprzętowo — nie zakładaj 16 na każdym GPU.',
                    'Do cieni porównawczych używaj <code>sampler2DShadow</code> i <code>textureProj</code> lub <code>texture</code> z komparatorem.',
                ]],
            ],
        ],
        [
            'id' => 'atlas-i-array',
            'title' => 'Atlas tekstur i texture arrays',
            'summary' => 'Pakowanie kafli, padding, GL_TEXTURE_2D_ARRAY i indeks warstwy.',
            'minutes' => 24,
            'xp' => 55,
            'objectives' => [
                'Zbudować atlas bez przeciekania mipmap',
                'Użyć tablicy tekstur 2D',
                'Wybrać atlas albo array do konkretnego zadania',
            ],
            'keywords' => ['texture atlas', 'GL_TEXTURE_2D_ARRAY', 'layer', 'padding', 'mipmap bleeding'],
            'files' => ['src/TextureArray.cpp', 'shaders/atlas.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Atlas pakuje wiele obrazów w jedną teksturę, co zmniejsza liczbę zmian stanu. Problem pojawia się przy mipmapach: niższe poziomy mieszają sąsiednie kafle. Rozwiązaniem jest odstęp (padding) albo tablica tekstur, w której każda warstwa jest niezależna.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Tablice tekstur 2D', 'code' => <<<'CPP'
constexpr int LAYERS = 4;
constexpr int SIZE = 512;

GLuint array = 0;
glCreateTextures(GL_TEXTURE_2D_ARRAY, 1, &array);
glTextureStorage3D(array, 6, GL_SRGB8_ALPHA8, SIZE, SIZE, LAYERS);

for (int layer = 0; layer < LAYERS; ++layer) {
    int w = 0, h = 0, c = 0;
    unsigned char* data = stbi_load(paths[layer], &w, &h, &c, 4);
    if (!data) continue;

    glTextureSubImage3D(array, 0, 0, 0, layer,
                        SIZE, SIZE, 1,
                        GL_RGBA, GL_UNSIGNED_BYTE, data);
    stbi_image_free(data);
}

glTextureParameteri(array, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
glTextureParameteri(array, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
glTextureParameteri(array, GL_TEXTURE_WRAP_S, GL_REPEAT);
glTextureParameteri(array, GL_TEXTURE_WRAP_T, GL_REPEAT);
glGenerateTextureMipmap(array);
glBindTextureUnit(0, array);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/atlas.frag — wybór warstwy', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2DArray uLayers;
layout (location = 0) in vec2 vUv;
layout (location = 1) flat in int vLayer;
out vec4 fragColor;

void main() {
    // texture() przyjmuje vec3: uv + indeks warstwy
    vec3 color = texture(uLayers, vec3(vUv, float(vLayer))).rgb;
    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'Atlas nadal ma sens, gdy potrzebujesz jednego draw calla dla wielu różnych siatek lub gdy warstwy mają różne rozmiary. Wtedy pamiętaj o paddingu co najmniej 4–8 pikseli i o tym, że UV muszą omijać krawędzie.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Obliczanie UV z atlasu', 'code' => <<<'CPP'
struct AtlasRegion {
    glm::vec2 offset;
    glm::vec2 scale;
};

glm::vec2 atlasUv(glm::vec2 localUv, const AtlasRegion& region) {
    constexpr float inset = 2.0f;
    glm::vec2 uv = localUv;
    uv.x = glm::clamp(uv.x, inset / region.scale.x, 1.0f - inset / region.scale.x);
    uv.y = glm::clamp(uv.y, inset / region.scale.y, 1.0f - inset / region.scale.y);
    return region.offset + uv * region.scale;
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/atlas-i-array.svg', 'alt' => 'Warstwy tekstury w tablicy 2D', 'caption' => 'Tablica tekstur to jeden obiekt i jeden sampler, ale N niezależnych warstw. Wybór warstwy jest darmowy w shaderze.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Kiedy co wybrać', 'html' => 'Tablica: te same wymiary i format, chcesz uniknąć przeciekania i sortować po materiale. Atlas: różne wymiary, wiele pod-obrazów, shader 2D. W obu przypadkach unikaj zmiany tekstury w środku pętli rysowania.'],
                ['type' => 'list', 'items' => [
                    'Warstwy tablicy muszą mieć identyczny rozmiar i format.',
                    'Indeks warstwy przekazuj jako <code>flat int</code>, aby uniknąć interpolacji.',
                    'Do atlasu generuj mipmapy po dodaniu paddingu, nie przed.',
                    'Tekstury w tablicy ładuj przez <code>glTextureSubImage3D</code> z konkretnym <code>layer</code>.',
                ]],
            ],
        ],
        [
            'id' => 'normal-mapping',
            'title' => 'Normal mapping i przestrzeń styczna',
            'summary' => 'TBN, dekodowanie normalnych, handedness i alternatywa z pochodnymi.',
            'minutes' => 28,
            'xp' => 55,
            'objectives' => [
                'Zbudować bazę TBN z wierzchołków',
                'Dekodować normalną z mapy',
                'Poprawnie obsłużyć lustrzane UV',
            ],
            'keywords' => ['normal map', 'TBN', 'tangent', 'bitangent', 'dFdx', 'handedness'],
            'files' => ['src/Mesh.cpp', 'shaders/normal.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Mapa normalnych przechowuje odchylenie normalnej w przestrzeni stycznej. Kanały RGB kodują wektor: <code>rgb * 2 - 1</code>. Aby go użyć, potrzebujesz bazy <strong>TBN</strong>: stycznej, bitangentnej i normalnej.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Obliczanie stycznych dla siatki', 'code' => <<<'CPP'
for (size_t i = 0; i < indices.size(); i += 3) {
    Vertex& v0 = vertices[indices[i + 0]];
    Vertex& v1 = vertices[indices[i + 1]];
    Vertex& v2 = vertices[indices[i + 2]];

    glm::vec3 e1 = v1.position - v0.position;
    glm::vec3 e2 = v2.position - v0.position;
    glm::vec2 d1 = v1.uv - v0.uv;
    glm::vec2 d2 = v2.uv - v0.uv;

    float det = d1.x * d2.y - d2.x * d1.y;
    if (glm::abs(det) < 1e-8f) continue;
    float inv = 1.0f / det;

    glm::vec3 tangent = (e1 * d2.y - e2 * d1.y) * inv;
    for (Vertex* v : {&v0, &v1, &v2}) {
        v->tangent += tangent;
    }
}

for (Vertex& v : vertices) {
    v.tangent = glm::normalize(v.tangent);
}
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/normal.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uAlbedo;
layout (binding = 1) uniform sampler2D uNormalMap;
uniform vec3 uLightDir;

in vec3 vWorldPos;
in vec3 vNormal;
in vec3 vTangent;
in vec2 vUv;
out vec4 fragColor;

void main() {
    vec3 n = normalize(vNormal);
    vec3 t = normalize(vTangent - n * dot(n, vTangent));
    vec3 b = cross(n, t);

    vec3 sampled = texture(uNormalMap, vUv).xyz * 2.0 - 1.0;
    vec3 normal = normalize(mat3(t, b, n) * sampled);

    float ndl = max(dot(normal, normalize(-uLightDir)), 0.0);
    vec3 albedo = texture(uAlbedo, vUv).rgb;
    fragColor = vec4(albedo * (0.12 + 0.88 * ndl), 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/normal-mapping.svg', 'alt' => 'Kula z widocznymi drobnymi wypukłościami z mapy normalnych', 'caption' => 'Detale pochodzą wyłącznie z mapy normalnych — geometria kuli pozostaje niska.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Zielony kanał i handedness', 'html' => 'DirectX i OpenGL mają różne konwencje zielonego kanału. Jeśli oświetlenie wygląda „odwrotnie”, odwróć <code>sampled.y</code> albo wybierz mapę w wariancie OpenGL. Lustrzane UV wymaga odwrócenia bitangentnej.'],
                ['type' => 'list', 'items' => [
                    'Po interpolacji styczna nie jest jednostkowa — zawsze normalizuj i ortogonalizuj.',
                    'Bitangentna to <code>cross(N, T)</code>; znak zależy od handedness układu UV.',
                    'Alternatywa bez stycznych: pochodne <code>dFdx(vUv)</code> i <code>dFdy(vUv)</code> w shaderze.',
                    'Mapa normalnych powinna być liniowa (bez sRGB), inaczej kierunki zostaną przekłamane.',
                ]],
            ],
        ],
    ],
];
