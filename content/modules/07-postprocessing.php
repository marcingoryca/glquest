<?php

declare(strict_types=1);

return [
    'id' => 'postprocessing',
    'title' => 'Framebuffery i post-processing',
    'subtitle' => 'HDR, bloom, deferred shading, SSAO i efekty ekranowe',
    'description' => 'Zbuduj łańcuch przetwarzania obrazu: HDR z buforami zmiennoprzecinkowymi, bloom, deferred shading z G-bufferem, SSAO i końcowe efekty ekranowe.',
    'outcome' => 'Scena przechodzi przez wieloetapowy post-processing, a Ty rozumiesz koszt i kolejność każdego passu.',
    'level' => 'Zaawansowany',
    'color' => '#fb923c',
    'icon' => 'image',
    'image' => 'assets/img/mod-postprocessing.svg',
    'standard' => 'opengl',
    'stack' => ['HDR', 'bloom', 'G-buffer', 'SSAO', 'tonemapping'],
    'lessons' => [
        [
            'id' => 'hdr-bloom',
            'title' => 'HDR i bloom',
            'summary' => 'Bufor zmiennoprzecinkowy, bright pass, rozmycie Gaussa i kompozycja.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Renderować scenę do tekstury HDR',
                'Wydzielić jasne obszary i rozmyć je',
                'Połączyć bloom z obrazem bazowym i zrobić tonemapping',
            ],
            'keywords' => ['HDR', 'GL_RGBA16F', 'bloom', 'bright pass', 'Gaussian blur', 'tonemap'],
            'files' => ['src/PostProcess.cpp', 'shaders/bright.frag', 'shaders/blur.frag', 'shaders/composite.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'HDR oznacza, że kolor może przekraczać 1.0. Dzięki temu słońce i lampy są znacznie jaśniejsze od reszty sceny. Bloom wyciąga te jasne fragmenty, rozmywa je i dodaje z powrotem — powstaje charakterystyczna poświata.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Tekstury HDR', 'code' => <<<'CPP'
GLuint hdrColor = 0;
glCreateTextures(GL_TEXTURE_2D, 1, &hdrColor);
glTextureStorage2D(hdrColor, 1, GL_RGBA16F, width, height);
glTextureParameteri(hdrColor, GL_TEXTURE_MIN_FILTER, GL_LINEAR);
glTextureParameteri(hdrColor, GL_TEXTURE_MAG_FILTER, GL_LINEAR);

GLuint hdrFbo = 0;
glCreateFramebuffers(1, &hdrFbo);
glNamedFramebufferTexture(hdrFbo, GL_COLOR_ATTACHMENT0, hdrColor, 0);

GLuint depth = 0;
glCreateRenderbuffers(1, &depth);
glNamedRenderbufferStorage(depth, GL_DEPTH_COMPONENT24, width, height);
glNamedFramebufferRenderbuffer(hdrFbo, GL_DEPTH_ATTACHMENT, GL_RENDERBUFFER, depth);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/bright.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uHdr;
uniform float uThreshold = 1.0;
uniform float uSoftKnee = 0.5;

in vec2 vUv;
out vec4 fragColor;

void main() {
    vec3 color = texture(uHdr, vUv).rgb;
    float luminance = dot(color, vec3(0.2126, 0.7152, 0.0722));

    float knee = uThreshold * uSoftKnee + 1e-5;
    float soft = clamp(luminance - uThreshold + knee, 0.0, 2.0 * knee);
    soft = soft * soft / (4.0 * knee);
    float contribution = max(soft, luminance - uThreshold) / max(luminance, 1e-5);

    fragColor = vec4(color * contribution, 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/blur.frag — separowalny Gaussian', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uSource;
uniform vec2 uDirection; // (1/w, 0) lub (0, 1/h)

in vec2 vUv;
out vec4 fragColor;

void main() {
    const float weights[5] = float[](
        0.227027, 0.1945946, 0.1216216, 0.054054, 0.016216
    );

    vec3 result = texture(uSource, vUv).rgb * weights[0];
    for (int i = 1; i < 5; ++i) {
        vec2 offset = uDirection * float(i);
        result += texture(uSource, vUv + offset).rgb * weights[i];
        result += texture(uSource, vUv - offset).rgb * weights[i];
    }
    fragColor = vec4(result, 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/composite.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uScene;
layout (binding = 1) uniform sampler2D uBloom;
uniform float uBloomStrength = 0.08;
uniform float uExposure = 1.1;

in vec2 vUv;
out vec4 fragColor;

vec3 aces(vec3 x) {
    const float a = 2.51, b = 0.03, c = 2.43, d = 0.59, e = 0.14;
    return clamp((x * (a * x + b)) / (x * (c * x + d) + e), 0.0, 1.0);
}

void main() {
    vec3 hdr = texture(uScene, vUv).rgb;
    vec3 bloom = texture(uBloom, vUv).rgb;
    vec3 color = mix(hdr, bloom, uBloomStrength);
    color = aces(color * uExposure);
    color = pow(color, vec3(1.0 / 2.2));
    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/hdr-bloom.svg', 'alt' => 'Jasne kule z poświatą bloom na ciemnym tle', 'caption' => 'Bloom dodaje poświatę wokół źródeł światła. Efekt powstaje z rozmycia jasnych pikseli, nie z globalnego bluru.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Kilka poziomów rozmycia', 'html' => 'Prawdziwy bloom używa łańcucha MIP: rozmywa obraz na coraz mniejszych teksturach i sumuje poziomy. Daje to szeroką, miękką poświatę przy niskim koszcie.'],
                ['type' => 'list', 'items' => [
                    'Tonemapping wykonuj zawsze po złożeniu HDR i bloomu.',
                    'Separowalny Gaussian to dwa passy: poziomy i pionowy.',
                    'Próg bloomu dobieraj względem ekspozycji sceny.',
                    'Nie zapisuj HDR do formatu 8-bitowego — stracisz zakres.',
                ]],
            ],
        ],
        [
            'id' => 'deferred-shading',
            'title' => 'Deferred shading i G-buffer',
            'summary' => 'MRT, G-buffer, rekonstrukcja pozycji i oświetlenie na pełnym ekranie.',
            'minutes' => 32,
            'xp' => 60,
            'objectives' => [
                'Zbudować G-buffer z wieloma załącznikami',
                'Zrekonstruować pozycję i normalną w passie oświetlenia',
                'Porównać koszt deferred z forward',
            ],
            'keywords' => ['deferred', 'G-buffer', 'MRT', 'reconstruction', 'lighting pass'],
            'files' => ['src/Deferred.cpp', 'shaders/gbuffer.frag', 'shaders/deferred_light.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Forward rendering liczy oświetlenie dla każdego fragmentu każdego obiektu. Deferred najpierw zapisuje do <strong>G-buffer</strong> parametry powierzchni (albedo, normalną, pozycję, roughness), a oświetlenie liczy dopiero na pełnym ekranie — tylko dla widocznych pikseli.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'G-buffer', 'code' => <<<'CPP'
GLuint gAlbedo = 0, gNormal = 0, gMaterial = 0, gDepth = 0;
glCreateTextures(GL_TEXTURE_2D, 1, &gAlbedo);
glTextureStorage2D(gAlbedo, 1, GL_RGBA8, width, height);
glCreateTextures(GL_TEXTURE_2D, 1, &gNormal);
glTextureStorage2D(gNormal, 1, GL_RGBA16F, width, height);
glCreateTextures(GL_TEXTURE_2D, 1, &gMaterial);
glTextureStorage2D(gMaterial, 1, GL_RGBA8, width, height);

glCreateTextures(GL_TEXTURE_2D, 1, &gDepth);
glTextureStorage2D(gDepth, 1, GL_DEPTH_COMPONENT24, width, height);

GLuint gFbo = 0;
glCreateFramebuffers(1, &gFbo);
glNamedFramebufferTexture(gFbo, GL_COLOR_ATTACHMENT0, gAlbedo, 0);
glNamedFramebufferTexture(gFbo, GL_COLOR_ATTACHMENT1, gNormal, 0);
glNamedFramebufferTexture(gFbo, GL_COLOR_ATTACHMENT2, gMaterial, 0);
glNamedFramebufferTexture(gFbo, GL_DEPTH_ATTACHMENT, gDepth, 0);

GLenum attachments[3] = {GL_COLOR_ATTACHMENT0, GL_COLOR_ATTACHMENT1, GL_COLOR_ATTACHMENT2};
glNamedFramebufferDrawBuffers(gFbo, 3, attachments);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/gbuffer.frag', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) out vec4 gAlbedo;
layout (location = 1) out vec4 gNormal;
layout (location = 2) out vec4 gMaterial;

layout (binding = 0) uniform sampler2D uAlbedo;
layout (binding = 1) uniform sampler2D uNormalMap;
uniform float uRoughness;
uniform float uMetallic;

in vec3 vWorldPos;
in vec3 vNormal;
in vec2 vUv;
in vec3 vTangent;

void main() {
    vec3 n = normalize(vNormal);
    vec3 t = normalize(vTangent - n * dot(n, vTangent));
    vec3 b = cross(n, t);
    vec3 sampled = texture(uNormalMap, vUv).xyz * 2.0 - 1.0;

    gAlbedo   = vec4(texture(uAlbedo, vUv).rgb, 1.0);
    gNormal   = vec4(normalize(mat3(t, b, n) * sampled), 1.0);
    gMaterial = vec4(uRoughness, uMetallic, 0.0, 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'Rekonstrukcja pozycji', 'code' => <<<'GLSL'
// Głębia zapisana w teksturze + odwrotna macierz view-projection
vec3 reconstructWorldPos(vec2 uv, float depth) {
    vec4 clip = vec4(uv * 2.0 - 1.0, depth * 2.0 - 1.0, 1.0);
    vec4 world = uInverseViewProjection * clip;
    return world.xyz / world.w;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/deferred-shading.svg', 'alt' => 'Diagram G-buffera z czterema załącznikami', 'caption' => 'G-buffer rozkłada materiał na osobne tekstury. Pass oświetlenia czyta je wszystkie jednocześnie.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Pamięć i przezroczystość', 'html' => 'G-buffer zużywa dużo pamięci VRAM. Deferred nie obsługuje naturalnie przezroczystości — obiekty transparentne rysuj osobno w forwardzie po passie oświetlenia.'],
                ['type' => 'list', 'items' => [
                    'Normalne zapisuj w formacie zmiennoprzecinkowym; 8 bitów to za mało.',
                    'Pozycję można rekonstruować z głębi, oszczędzając jeden załącznik.',
                    'Deferred świetnie skaluje się z wieloma światłami.',
                    'Wiele nowoczesnych silników łączy deferred z forward+ (clustered lighting).',
                ]],
            ],
        ],
        [
            'id' => 'ssao',
            'title' => 'SSAO: zasłonięte otoczenie',
            'summary' => 'Próbkowanie hemisfery, bufor szumu, rozmycie i kompozycja.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Wygenerować próbki hemisfery',
                'Obliczyć współczynnik zasłonięcia z G-buffera',
                'Rozmyć wynik i połączyć z oświetleniem',
            ],
            'keywords' => ['SSAO', 'hemisphere', 'kernel', 'noise', 'occlusion'],
            'files' => ['shaders/ssao.frag', 'shaders/ssao_blur.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'SSAO przybliża globalne zacienienie bez śledzenia promieni. Dla każdego piksela próbkuje kilka punktów w hemisferze wokół normalnej i sprawdza, czy są zasłonięte przez geometrię z G-buffera. Efekt to ciemniejsze załamania i styki obiektów.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Próbki hemisfery', 'code' => <<<'CPP'
std::vector<glm::vec3> kernel;
std::uniform_real_distribution<float> random(0.0f, 1.0f);
std::default_random_engine engine(1337);

for (int i = 0; i < 64; ++i) {
    glm::vec3 sample(
        random(engine) * 2.0f - 1.0f,
        random(engine) * 2.0f - 1.0f,
        random(engine));
    sample = glm::normalize(sample);
    sample *= random(engine);

    // Skaluj próbki bliżej środka, aby zwiększyć wagę bliskiego zasięgu.
    float scale = static_cast<float>(i) / 64.0f;
    scale = glm::mix(0.1f, 1.0f, scale * scale);
    kernel.push_back(sample * scale);
}
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/ssao.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uPosition;
layout (binding = 1) uniform sampler2D uNormal;
layout (binding = 2) uniform sampler2D uNoise;
uniform vec3 uSamples[64];
uniform mat4 uView;
uniform mat4 uProjection;

in vec2 vUv;
out float fragOcclusion;

void main() {
    vec3 fragPos = texture(uPosition, vUv).xyz;
    vec3 normal  = normalize(texture(uNormal, vUv).xyz);
    vec3 randomVec = texture(uNoise, vUv * 4.0).xyz * 2.0 - 1.0;

    vec3 tangent = normalize(randomVec - normal * dot(randomVec, normal));
    vec3 bitangent = cross(normal, tangent);
    mat3 tbn = mat3(tangent, bitangent, normal);

    float occlusion = 0.0;
    for (int i = 0; i < 64; ++i) {
        vec3 samplePos = fragPos + tbn * uSamples[i] * 0.5;
        vec4 clip = uProjection * uView * vec4(samplePos, 1.0);
        vec3 ndc = clip.xyz / clip.w;
        vec2 uv = ndc.xy * 0.5 + 0.5;

        float sampleDepth = texture(uPosition, uv).z;
        float rangeCheck = smoothstep(0.0, 1.0, 0.5 / abs(fragPos.z - sampleDepth));
        occlusion += (sampleDepth >= samplePos.z ? 1.0 : 0.0) * rangeCheck;
    }

    fragOcclusion = 1.0 - occlusion / 64.0;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/ssao.svg', 'alt' => 'Scena z widocznym zacienieniem w załamaniach', 'caption' => 'SSAO przyciemnia styki i załamania. To detal, który sprawia, że scena przestaje wyglądać „jak z plastiku”.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Rozmycie jest obowiązkowe', 'html' => 'Surowy SSAO jest ziarnisty. Rozmycie 4×4 z zachowaniem krawędzi (bilateral blur) usuwa szum, nie rozmywając konturów obiektów.'],
                ['type' => 'list', 'items' => [
                    'Próbkuj w przestrzeni widoku, nie świata — łatwiej o spójny rozmiar efektu.',
                    'Bufor szumu 4×4 powtarzaj z <code>GL_REPEAT</code>.',
                    'Zasięg (radius) dobieraj w jednostkach sceny, np. 0.5 m.',
                    'SSAO to efekt przybliżony — nie oczekuj fizycznej poprawności.',
                ]],
            ],
        ],
        [
            'id' => 'efekty-ekranowe',
            'title' => 'Efekty ekranowe: FXAA, winieta i aberracja',
            'summary' => 'Antyaliasing po fakcie, grading, winieta i chromatic aberration.',
            'minutes' => 28,
            'xp' => 55,
            'objectives' => [
                'Zaimplementować prosty FXAA',
                'Dodać winietę i korekcję kolorów',
                'Świadomie kontrolować koszt efektów ekranowych',
            ],
            'keywords' => ['FXAA', 'vignette', 'chromatic aberration', 'color grading', 'post-process'],
            'files' => ['shaders/fxaa.frag', 'shaders/final.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Ostatni pass to często kompozycja wielu drobnych efektów: antyaliasing, grading, winieta, aberracja chromatyczna i ziarno. Wszystko dzieje się na jednym pełnoekranowym trójkącie.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/final.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uScene;
uniform vec2 uResolution;
uniform float uTime;
uniform float uVignette = 0.35;

in vec2 vUv;
out vec4 fragColor;

vec3 sampleAberration(vec2 uv, float amount) {
    vec2 dir = uv - 0.5;
    float r = texture(uScene, uv + dir * amount).r;
    float g = texture(uScene, uv).g;
    float b = texture(uScene, uv - dir * amount).b;
    return vec3(r, g, b);
}

void main() {
    vec3 color = sampleAberration(vUv, 0.0015);

    // Delikatny grading: podbicie zieleni i kontrastu
    color = pow(color, vec3(0.96, 1.02, 1.0));
    color = mix(vec3(dot(color, vec3(0.299, 0.587, 0.114))), color, 1.08);

    float dist = length(vUv - 0.5);
    float vignette = smoothstep(0.85, 0.25, dist);
    color *= mix(1.0, vignette, uVignette);

    // Ziarno filmowe
    float noise = fract(sin(dot(vUv * uResolution + uTime, vec2(12.9898, 78.233))) * 43758.5453);
    color += (noise - 0.5) * 0.015;

    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'FXAA działa na gotowym obrazie: wykrywa krawędzie na podstawie luminancji sąsiednich pikseli i miesza je wzdłuż kierunku krawędzi. Jest tańszy niż MSAA, ale rozmazuje drobne detale i tekst.'],
                ['type' => 'image', 'src' => 'assets/img/efekty-ekranowe.svg', 'alt' => 'Obraz z winietą i subtelną aberracją chromatyczną', 'caption' => 'Winieta kieruje wzrok ku środkowi, a delikatna aberracja dodaje „optycznego” charakteru. Klucz to umiar.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Nie przesadź', 'html' => 'Winieta, ziarno i aberracja nakładane warstwami potrafią zniszczyć czytelność. Zaczynaj od wartości ledwo widocznych i zwiększaj tylko wtedy, gdy naprawdę poprawiają odbiór sceny.'],
                ['type' => 'list', 'items' => [
                    'FXAA stosuj, gdy nie możesz użyć MSAA (np. deferred).',
                    'Efekty ekranowe licz na tekście HDR przed tonemappingiem lub po — konsekwentnie.',
                    'Rozdzielczość wpływa na siłę ziarna i aberracji; skaluj parametry.',
                    'Każdy dodatkowy pass to pełny odczyt i zapis tekstury — mierz koszt.',
                ]],
            ],
        ],
    ],
];
