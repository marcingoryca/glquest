<?php

declare(strict_types=1);

return [
    'id' => 'pbr',
    'title' => 'PBR i oświetlenie obrazowe',
    'subtitle' => 'Cook-Torrance, mapy materiałowe, IBL i materiały zaawansowane',
    'description' => 'Przejdź od Phonga do fizycznie opartego renderowania: rozkład GGX, Fresnel, mapy PBR, środowiskowe IBL z prefiltrowaniem oraz materiały wielowarstwowe.',
    'outcome' => 'Renderujesz realistyczne materiały PBR z odbiciami środowiskowymi i poprawną energią.',
    'level' => 'Zaawansowany',
    'color' => '#34d399',
    'icon' => 'sparkles',
    'image' => 'assets/img/mod-pbr.svg',
    'standard' => 'opengl',
    'stack' => ['Cook-Torrance', 'GGX', 'IBL', 'BRDF LUT'],
    'lessons' => [
        [
            'id' => 'teoria-pbr',
            'title' => 'Teoria PBR: Cook-Torrance',
            'summary' => 'Funkcja rozkładu D, geometria G, Fresnel F i zasada zachowania energii.',
            'minutes' => 32,
            'xp' => 60,
            'objectives' => [
                'Zaimplementować model mikrofaserek',
                'Połączyć D, G i F w równanie BRDF',
                'Zachować bilans energii diffuse i specular',
            ],
            'keywords' => ['PBR', 'GGX', 'Smith', 'Fresnel', 'BRDF', 'metallic workflow'],
            'files' => ['shaders/pbr.frag', 'shaders/brdf.glsl'],
            'content' => [
                ['type' => 'p', 'html' => 'PBR opisuje powierzchnię jako zbiór mikrofaserek. Trzy funkcje odpowiadają za kolejne zjawiska: <strong>D</strong> — rozkład normalnych mikrofaserek, <strong>G</strong> — wzajemne zasłanianie, <strong>F</strong> — odbicie Fresnela zależne od kąta. Razem tworzą spekulrany człon BRDF Cooka-Torrance’a.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/brdf.glsl', 'code' => <<<'GLSL'
#version 460 core

const float PI = 3.14159265359;

float distributionGGX(vec3 N, vec3 H, float roughness) {
    float a  = roughness * roughness;
    float a2 = a * a;
    float ndh = max(dot(N, H), 0.0);
    float denom = ndh * ndh * (a2 - 1.0) + 1.0;
    return a2 / max(PI * denom * denom, 1e-7);
}

float geometrySchlickGGX(float ndv, float roughness) {
    float r = roughness + 1.0;
    float k = (r * r) / 8.0;
    return ndv / (ndv * (1.0 - k) + k);
}

float geometrySmith(vec3 N, vec3 V, vec3 L, float roughness) {
    float ndv = max(dot(N, V), 0.0);
    float ndl = max(dot(N, L), 0.0);
    return geometrySchlickGGX(ndv, roughness) * geometrySchlickGGX(ndl, roughness);
}

vec3 fresnelSchlick(float cosTheta, vec3 f0) {
    return f0 + (1.0 - f0) * pow(clamp(1.0 - cosTheta, 0.0, 1.0), 5.0);
}

vec3 fresnelSchlickRoughness(float cosTheta, vec3 f0, float roughness) {
    vec3 f90 = max(vec3(1.0 - roughness), f0);
    return f0 + (f90 - f0) * pow(clamp(1.0 - cosTheta, 0.0, 1.0), 5.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/pbr.frag — równanie BRDF', 'code' => <<<'GLSL'
vec3 N = normalize(vNormal);
vec3 V = normalize(uCameraPos - vWorldPos);
vec3 L = normalize(-uLightDir);
vec3 H = normalize(V + L);
vec3 R = reflect(-V, N);

float ndl = max(dot(N, L), 0.0);
float ndv = max(dot(N, V), 0.0);

vec3 albedo = texture(uAlbedo, vUv).rgb; // sRGB → liniowe robi GPU
float metallic  = texture(uMetallicRoughness, vUv).b;
float roughness = texture(uMetallicRoughness, vUv).g;
roughness = clamp(roughness, 0.04, 1.0);

vec3 f0 = mix(vec3(0.04), albedo, metallic);
vec3 F  = fresnelSchlick(max(dot(H, V), 0.0), f0);
float D = distributionGGX(N, H, roughness);
float G = geometrySmith(N, V, L, roughness);

vec3 numerator = D * G * F;
float denominator = max(4.0 * ndv * ndl, 1e-4);
vec3 specular = numerator / denominator;

vec3 kD = (vec3(1.0) - F) * (1.0 - metallic);
vec3 radiance = uLightColor * uLightIntensity;
vec3 color = (kD * albedo / PI + specular) * radiance * ndl;
fragColor = vec4(color, 1.0);
GLSL],
                ['type' => 'image', 'src' => 'assets/img/teoria-pbr.svg', 'alt' => 'Cztery kule PBR o różnej chropowatości i metaliczności', 'caption' => 'Od matowego dielektryka, przez satynę, po polerowany metal — różnice wynikają z roughness i metallic.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Metallic workflow', 'html' => 'Dla dielektryków <code>F0 = 0.04</code> i diffuse gra rolę. Dla metali <code>F0 = albedo</code>, a diffuse znika — całe światło jest odbijane. Parametr <code>metallic</code> interpoluje między tymi skrajnościami.'],
                ['type' => 'list', 'items' => [
                    '<code>roughness</code> nigdy nie powinien wynosić 0 — minimum 0.04.',
                    'Diffuse dzieli się przez π, bo BRDF jest zdefiniowany na jednostkę kąta bryłowego.',
                    'Bilans energii: <code>kD = (1 - F) * (1 - metallic)</code>.',
                    'PBR wymaga liniowej przestrzeni kolorów na wejściu i tonemappingu na wyjściu.',
                ]],
            ],
        ],
        [
            'id' => 'pbr-tekstury',
            'title' => 'Mapy PBR i packowanie kanałów',
            'summary' => 'Albedo, metallic, roughness, AO i kanał pakowany w jednej teksturze.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Przygotować komplet map materiałowych',
                'Spakować roughness, metallic i AO w kanały',
                'Uniknąć błędów przestrzeni kolorów',
            ],
            'keywords' => ['albedo', 'roughness', 'metallic', 'AO', 'channel packing'],
            'files' => ['src/Material.cpp', 'shaders/material.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Standardowy zestaw PBR to cztery mapy: <strong>albedo</strong> (kolor bazowy), <strong>metallic</strong>, <strong>roughness</strong> i <strong>ambient occlusion</strong>. Często pakuje się je w jedną teksturę, aby zmniejszyć liczbę próbkowań i pamięć.'],
                ['type' => 'table', 'headers' => ['Kanał', 'Dane', 'Przestrzeń'], 'rows' => [
                    ['R', 'ambient occlusion', 'liniowa'],
                    ['G', 'roughness', 'liniowa'],
                    ['B', 'metallic', 'liniowa'],
                    ['A', 'np. height / maska', 'liniowa'],
                    ['Albedo', 'kolor bazowy', 'sRGB'],
                ]],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Material.cpp', 'code' => <<<'CPP'
struct Material {
    GLuint albedo = 0;
    GLuint metallicRoughness = 0;
    GLuint normal = 0;
    GLuint occlusion = 0;
    GLuint emissive = 0;
    float roughnessScale = 1.0f;
    float metallicScale = 1.0f;
};

void bindMaterial(const Material& material) {
    glBindTextureUnit(0, material.albedo);
    glBindTextureUnit(1, material.metallicRoughness);
    glBindTextureUnit(2, material.normal);
    glBindTextureUnit(3, material.occlusion);
    glBindTextureUnit(4, material.emissive);
}
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/material.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uAlbedo;
layout (binding = 1) uniform sampler2D uMetallicRoughness;
layout (binding = 2) uniform sampler2D uNormalMap;
layout (binding = 3) uniform sampler2D uOcclusion;

uniform float uRoughnessScale;
uniform float uMetallicScale;

in vec2 vUv;
out vec4 fragColor;

void main() {
    vec3 albedo = texture(uAlbedo, vUv).rgb; // format sRGB linearyzuje GPU

    vec3 orm = texture(uMetallicRoughness, vUv).rgb;
    float ao        = orm.r;
    float roughness = clamp(orm.g * uRoughnessScale, 0.04, 1.0);
    float metallic  = clamp(orm.b * uMetallicScale, 0.0, 1.0);

    // ... obliczenia BRDF z poprzedniej lekcji ...

    vec3 ambient = albedo * ao * 0.03;
    fragColor = vec4(ambient, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/pbr-tekstury.svg', 'alt' => 'Cztery mapy materiałowe PBR obok siebie', 'caption' => 'Te same cztery mapy decydują o wyglądzie materiału. Albedo jest jedyną mapą ładowaną jako sRGB.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Nie myl kanałów', 'html' => 'Roughness w kanale G, metallic w B — to konwencja glTF. Jeśli Twoje tekstury pochodzą z innego pipeline’u, sprawdź mapowanie. Zamiana kanałów daje metal, który wygląda jak plastik.'],
                ['type' => 'list', 'items' => [
                    'AO mnoży tylko światło ambientowe, nie bezpośrednie.',
                    'Roughness i metallic mogą być skalarami dla prostych materiałów.',
                    'Emisja powinna być w HDR — może przekraczać 1.0.',
                    'Mapę normalnych zawsze trzymaj w formacie liniowym.',
                ]],
            ],
        ],
        [
            'id' => 'ibl',
            'title' => 'Image Based Lighting i split-sum',
            'summary' => 'Mapa środowiska, irradiancja, prefiltr roughness i BRDF LUT.',
            'minutes' => 34,
            'xp' => 65,
            'objectives' => [
                'Przygotować mapę środowiska HDR',
                'Wygenerować mapy irradiancji i prefiltrów',
                'Złożyć oświetlenie środowiskowe ze split-sum',
            ],
            'keywords' => ['IBL', 'equirectangular', 'irradiance', 'prefilter', 'BRDF LUT', 'split-sum'],
            'files' => ['src/Ibl.cpp', 'shaders/ibl.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'IBL traktuje otoczenie jak źródło światła. Mapa HDR w formacie equirectangular zamienia się na cubemapę, z której generuje się kolejne poziomy: rozmyta irradiancja dla diffuse i prefiltr dla odbić o różnej chropowatości.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Przygotowanie środowiska', 'code' => <<<'CPP'
// 1. Wczytaj HDR i przekształć equirectangular → cubemap
GLuint envMap = createCubemapFromEquirectangular("assets/env/studio.hdr", 1024);

// 2. Wygeneruj mipmapy dla odbić
glBindTexture(GL_TEXTURE_CUBE_MAP, envMap);
glGenerateMipmap(GL_TEXTURE_CUBE_MAP);

// 3. Irradiancja (diffuse) — mała cubemapa 32×32
GLuint irradiance = createIrradianceMap(envMap, 32);

// 4. Prefilter roughness — 5 poziomów mipmap
GLuint prefilter = createPrefilterMap(envMap, 128, 5);

// 5. BRDF LUT — 512×512, liczony raz
GLuint brdfLut = createBrdfLut(512);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/ibl.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform samplerCube uIrradiance;
layout (binding = 1) uniform samplerCube uPrefilter;
layout (binding = 2) uniform sampler2D uBrdfLut;

uniform vec3 uCameraPos;
uniform float uRoughness;
uniform vec3 uAlbedo;
uniform float uMetallic;

in vec3 vWorldPos;
in vec3 vNormal;
out vec4 fragColor;

void main() {
    vec3 N = normalize(vNormal);
    vec3 V = normalize(uCameraPos - vWorldPos);
    vec3 R = reflect(-V, N);
    float ndv = max(dot(N, V), 0.0);

    vec3 f0 = mix(vec3(0.04), uAlbedo, uMetallic);
    vec3 F = fresnelSchlickRoughness(ndv, f0, uRoughness);

    vec3 kD = (1.0 - F) * (1.0 - uMetallic);

    vec3 irradiance = texture(uIrradiance, N).rgb;
    vec3 diffuse = irradiance * uAlbedo;

    vec3 prefiltered = textureLod(uPrefilter, R, uRoughness * 4.0).rgb;
    vec2 brdf = texture(uBrdfLut, vec2(ndv, uRoughness)).rg;
    vec3 specular = prefiltered * (F * brdf.x + brdf.y);

    vec3 color = kD * diffuse + specular;
    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/ibl.svg', 'alt' => 'Kula odbijająca środowisko studyjne', 'caption' => 'Odbicia pochodzą z mapy środowiska. Im większa roughness, tym bardziej rozmyty poziom cubemapy jest próbkowany.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Split-sum', 'html' => 'Całkę oświetlenia rozbijamy na dwie części: prefiltr środowiska (zależny od roughness) i BRDF LUT (zależny od kąta i roughness). To przybliżenie, ale wygląda znakomicie i jest tanie.'],
                ['type' => 'list', 'items' => [
                    'BRDF LUT licz jednorazowo i zapisz do pliku — nie generuj go co start.',
                    'Prefilter wykonuj z ważeniem mipmap, aby uniknąć szumu.',
                    'Dla metali diffuse = 0, więc irradiancja nie ma wpływu.',
                    'Po zmianie środowiska przebuduj tylko zależne mapy, nie cały renderer.',
                ]],
            ],
        ],
        [
            'id' => 'materialy-zaawansowane',
            'title' => 'Materiały zaawansowane: clearcoat i anizotropia',
            'summary' => 'Warstwy BRDF, lakier, włókna i tkaniny.',
            'minutes' => 32,
            'xp' => 60,
            'objectives' => [
                'Dodać drugą warstwę spekularną',
                'Modelować anizotropowe odbicia',
                'Świadomie ograniczać koszt materiałów',
            ],
            'keywords' => ['clearcoat', 'anisotropy', 'sheen', 'layered BRDF', 'KHR_materials'],
            'files' => ['shaders/clearcoat.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Nie każdy materiał opisuje pojedynczy BRDF. Lakier samochodowy ma warstwę przezroczystego clearcoat nad bazą. Włosy, tkaniny i szczotkowany metal wymagają anizotropii. Można je przybliżyć, sumując kilka warstw oświetlenia.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/clearcoat.frag', 'code' => <<<'GLSL'
// Warstwa bazowa (standardowy PBR)
vec3 base = evaluatePbr(N, V, L, albedo, roughness, metallic);

// Warstwa clearcoat: gładka, dielektryczna, bez diffuse
float coatRoughness = clamp(uClearcoatRoughness, 0.02, 1.0);
float coatF = fresnelSchlick(max(dot(H, V), 0.0), vec3(0.04)).r;
float coatD = distributionGGX(N, H, coatRoughness);
float coatG = geometrySmith(N, V, L, coatRoughness);
float coatSpec = (coatD * coatG * coatF) / max(4.0 * ndv * ndl, 1e-4);

vec3 result = base * (1.0 - coatF) + coatSpec * uClearcoat;
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'Anizotropia', 'code' => <<<'GLSL'
// Anizotropowy GGX: rozciąga odbicia wzdłuż stycznej
float distributionGGXAniso(vec3 N, vec3 H, vec3 T, vec3 B,
                           float roughness, float anisotropy) {
    float aspect = sqrt(1.0 - 0.9 * anisotropy);
    float ax = max(roughness * roughness / aspect, 1e-4);
    float ay = max(roughness * roughness * aspect, 1e-4);

    float th = dot(T, H);
    float bh = dot(B, H);
    float nh = dot(N, H);

    float d = (th * th) / (ax * ax) + (bh * bh) / (ay * ay) + (nh * nh);
    return 1.0 / max(3.14159265 * ax * ay * d * d, 1e-6);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/materialy-zaawansowane.svg', 'alt' => 'Dwie kule z efektem clearcoat i anizotropii', 'caption' => 'Clearcoat dodaje drugą, gładką warstwę odbicia. Anizotropia rozciąga refleksy wzdłuż kierunku włókien.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Standardy glTF', 'html' => 'Rozszerzenia <code>KHR_materials_clearcoat</code>, <code>KHR_materials_anisotropy</code> i <code>KHR_materials_sheen</code> opisują dokładnie te efekty. Assimp może je wczytać, ale implementacja w shaderze należy do Ciebie.'],
                ['type' => 'list', 'items' => [
                    'Każda dodatkowa warstwa to kolejne obliczenia per światło — mierz koszt.',
                    'Anizotropia wymaga stycznej i bitangentnej, jak normal mapping.',
                    'Clearcoat nie przyciemnia diffuse całkowicie — zostaje część energii.',
                    'Tkaniny lepiej modelować sheen niż czystym GGX.',
                ]],
            ],
        ],
    ],
];
