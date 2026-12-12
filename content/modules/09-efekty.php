<?php

declare(strict_types=1);

return [
    'id' => 'efekty',
    'title' => 'Efekty i symulacje',
    'subtitle' => 'Woda, cząstki, god rays i instancjonowana trawa',
    'description' => 'Zbuduj efekty, które ożywiają scenę: wodę z odbiciami i refrakcją, system cząstek sterowany z GPU, promienie światła przez przeszkody oraz pole trawy z wiatrem.',
    'outcome' => 'Implementujesz złożone efekty wizualne i rozumiesz, gdzie kończy się CPU, a zaczyna GPU.',
    'level' => 'Zaawansowany',
    'color' => '#2dd4bf',
    'icon' => 'globe',
    'image' => 'assets/img/mod-efekty.svg',
    'standard' => 'opengl',
    'stack' => ['FBO', 'reflection', 'refraction', 'instancing', 'compute'],
    'lessons' => [
        [
            'id' => 'woda',
            'title' => 'Woda: odbicie, refrakcja i fale',
            'summary' => 'Plane refleksji, refrakcja przez FBO, normalne z tekstury i Fresnel.',
            'minutes' => 34,
            'xp' => 65,
            'objectives' => [
                'Renderować odbicie sceny względem płaszczyzny wody',
                'Próbkować refrakcję z tekstury FBO',
                'Łączyć odbicie i refrakcję przez Fresnel',
            ],
            'keywords' => ['water', 'reflection', 'refraction', 'Fresnel', 'normal map', 'clip plane'],
            'files' => ['src/Water.cpp', 'shaders/water.vert', 'shaders/water.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Woda to trzy warstwy: <strong>odbicie</strong> sceny względem płaszczyzny, <strong>refrakcja</strong> tego, co jest pod wodą, oraz <strong>fale</strong> zaburzające normalne. Wszystko łączymy współczynnikiem Fresnela — im mniejszy kąt patrzenia, tym więcej odbicia.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Water.cpp — pass odbicia', 'code' => <<<'CPP'
// Kamera odbita względem płaszczyzny y = waterLevel
glm::vec3 eye = camera.position;
glm::vec3 reflectedEye(eye.x, 2.0f * waterLevel - eye.y, eye.z);

glm::vec3 forward = camera.position + camera.forward();
glm::vec3 reflectedTarget(forward.x, 2.0f * waterLevel - forward.y, forward.z);

glm::mat4 reflectionView = glm::lookAt(
    reflectedEye, reflectedTarget, glm::vec3(0, 1, 0));

// Odbicie ma odwróconą stronę ścian
glEnable(GL_CLIP_DISTANCE0);
glCullFace(GL_FRONT);

reflectionFbo.bind();
glClear(GL_COLOR_BUFFER_BIT | GL_DEPTH_BUFFER_BIT);
scene.render(reflectionView, camera.projection(aspect));

glCullFace(GL_BACK);
glDisable(GL_CLIP_DISTANCE0);
reflectionFbo.unbind();
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/water.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uReflection;
layout (binding = 1) uniform sampler2D uRefraction;
layout (binding = 2) uniform sampler2D uNormalMap;
layout (binding = 3) uniform sampler2D uDepth;

uniform vec3  uCameraPos;
uniform float uTime;
uniform float uWaterLevel;

in vec3 vWorldPos;
in vec2 vUv;
out vec4 fragColor;

void main() {
    // Dwie warstwy fal poruszające się w różnych kierunkach
    vec2 uv1 = vUv * 3.0 + vec2(uTime * 0.02, uTime * 0.015);
    vec2 uv2 = vUv * 5.0 - vec2(uTime * 0.017, uTime * 0.025);
    vec3 n1 = texture(uNormalMap, uv1).xyz * 2.0 - 1.0;
    vec3 n2 = texture(uNormalMap, uv2).xyz * 2.0 - 1.0;
    vec3 normal = normalize(vec3(n1.x + n2.x, 1.0, n1.z + n2.z));

    vec3 V = normalize(uCameraPos - vWorldPos);
    float fresnel = pow(1.0 - max(dot(normal, V), 0.0), 3.0);
    fresnel = mix(0.02, 1.0, fresnel);

    // Zaburzenie UV zależne od normalnej
    vec2 distortion = normal.xz * 0.04;
    vec3 reflection = texture(uReflection, vUv + distortion).rgb;
    vec3 refraction = texture(uRefraction, vUv + distortion * 0.6).rgb;

    // Głębia wody — im dalej od kamery, tym ciemniejsza refrakcja
    float depth = texture(uDepth, vUv).r;
    float waterDepth = 1.0 - clamp(depth, 0.0, 1.0);
    vec3 waterColor = vec3(0.02, 0.12, 0.14);
    refraction = mix(refraction, waterColor, clamp(waterDepth * 0.8, 0.0, 0.85));

    vec3 color = mix(refraction, reflection, fresnel);
    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/woda.svg', 'alt' => 'Tafla wody z odbiciami i falami', 'caption' => 'Odbicia są najbardziej widoczne pod ostrym kątem — dokładnie tak, jak w rzeczywistości.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Płaszczyzna obcinania', 'html' => 'W passie odbicia użyj <code>gl_ClipDistance[0]</code>, aby odciąć geometrię poniżej poziomu wody. Bez tego zobaczysz obiekty „pod” taflą odbite w lustrze.'],
                ['type' => 'list', 'items' => [
                    'Odbicie renderuj w połowie rozdzielczości — i tak zostanie zaburzone falami.',
                    'Refrakcję można uzyskać, kopiując kolor i głębię z głównego passu.',
                    'Fale licz z dwóch tekstur normalnych o różnych skalach, aby uniknąć powtarzalności.',
                    'Fresnel dla wody zaczyna się od ~0.02 (prostopadle) i rośnie do 1.0 (stycznie).',
                ]],
            ],
        ],
        [
            'id' => 'czastki',
            'title' => 'System cząstek na GPU',
            'summary' => 'Instancjonowane billboardy, emisja, cykl życia i mieszanie addytywne.',
            'minutes' => 32,
            'xp' => 65,
            'objectives' => [
                'Zbudować system cząstek z instancjonowaniem',
                'Emitować i aktualizować cząstki na GPU',
                'Dobierać blending i sortowanie',
            ],
            'keywords' => ['particles', 'billboard', 'instancing', 'additive blending', 'compute', 'SSBO'],
            'files' => ['src/Particles.cpp', 'shaders/particle.vert', 'shaders/particle.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Cząstka to mały, zawsze zwrócony do kamery kwadrat. Tysiące takich kwadratów rysujemy jednym wywołaniem instancjonowanym, a ich pozycje i wiek trzymamy w buforze. Aktualizację można przenieść do compute shadera (moduł 10).'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Particles.cpp — struktura', 'code' => <<<'CPP'
struct Particle {
    glm::vec4 positionLife; // xyz + pozostały czas życia
    glm::vec4 velocitySize; // xyz prędkość, w rozmiar
    glm::vec4 color;        // rgba
};

constexpr size_t MAX_PARTICLES = 100000;

GLuint particleSsbo = 0;
glCreateBuffers(1, &particleSsbo);
glNamedBufferStorage(particleSsbo,
    MAX_PARTICLES * sizeof(Particle), nullptr,
    GL_DYNAMIC_STORAGE_BIT | GL_MAP_WRITE_BIT);

glBindBufferBase(GL_SHADER_STORAGE_BUFFER, 0, particleSsbo);

// Emiter: CPU zapisuje nowe cząstki w wolnym zakresie bufora
void emit(const glm::vec3& origin, int count) {
    std::vector<Particle> batch(count);
    for (Particle& p : batch) {
        p.positionLife = glm::vec4(origin + randomOffset(), randomLifetime());
        p.velocitySize = glm::vec4(randomVelocity(), randomSize());
        p.color = glm::vec4(randomColor(), 1.0f);
    }
    glNamedBufferSubData(particleSsbo, writeOffset, batch.size() * sizeof(Particle), batch.data());
}
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/particle.vert', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) in vec2 aCorner; // (-0.5..0.5)

struct Particle {
    vec4 positionLife;
    vec4 velocitySize;
    vec4 color;
};

layout (std430, binding = 0) readonly buffer Particles {
    Particle particles[];
};

uniform mat4 uView;
uniform mat4 uProjection;
uniform vec3 uCameraRight;
uniform vec3 uCameraUp;

out vec2 vUv;
out vec4 vColor;

void main() {
    Particle p = particles[gl_InstanceID];
    float life = p.positionLife.w;
    if (life <= 0.0) {
        gl_Position = vec4(2.0, 2.0, 2.0, 1.0); // poza ekranem
        return;
    }

    // Billboard: pozycja + prawy/góra kamery * rozmiar
    vec3 world = p.positionLife.xyz
               + (uCameraRight * aCorner.x + uCameraUp * aCorner.y) * p.velocitySize.w;

    vUv = aCorner + 0.5;
    vColor = p.color;
    vColor.a *= clamp(life, 0.0, 1.0);

    gl_Position = uProjection * uView * vec4(world, 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/particle.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uSprite;

in vec2 vUv;
in vec4 vColor;
out vec4 fragColor;

void main() {
    vec4 texel = texture(uSprite, vUv);
    float alpha = texel.a * vColor.a;
    if (alpha < 0.01) discard;

    // Addytywne: kolor * alpha, bo blending ustawia ONE, ONE
    fragColor = vec4(vColor.rgb * texel.rgb * alpha, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/czastki.svg', 'alt' => 'Chmura świecących cząstek', 'caption' => 'Addytywne cząstki sumują kolor — dlatego iskry i ogień wyglądają jasno nawet na ciemnym tle.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Blending i kolejność', 'html' => 'Dla ognia i iskier użyj <code>glBlendFunc(GL_ONE, GL_ONE)</code>. Dla dymu — <code>GL_SRC_ALPHA, GL_ONE_MINUS_SRC_ALPHA</code> i sortowania od tyłu. Mieszanie trybów w jednym systemie wymaga osobnych draw calli.'],
                ['type' => 'list', 'items' => [
                    'Nigdy nie rysuj cząstek do bufora głębi z zapisem — tylko testuj głębię.',
                    'Particle pooling: usuń martwe cząstki przez zamianę z ostatnią, aby uniknąć luk.',
                    'Na GPU aktualizuj pozycje w compute shaderze i licz <code>gl_InstanceID</code> liniowo.',
                    'Emisję rozłóż w czasie — tysiące cząstek w jednej klatce powoduje skok czasu.',
                ]],
            ],
        ],
        [
            'id' => 'god-rays',
            'title' => 'God rays i wolumetryczne światło',
            'summary' => 'Bufor zasłonięcia, radialny blur i kompozycja z HDR.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Wyrenderować maskę widoczności źródła światła',
                'Zastosować radialny blur wzdłuż kierunku',
                'Połączyć efekt ze sceną HDR',
            ],
            'keywords' => ['god rays', 'light shafts', 'radial blur', 'occlusion', 'volumetric'],
            'files' => ['shaders/godrays_mask.frag', 'shaders/godrays_blur.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'God rays to wrażenie światła rozproszonego w powietrzu. Najprostsza technika ekranowa: renderujemy maskę miejsc, gdzie źródło światła jest widoczne, a następnie rozmywamy ją promieniście od pozycji źródła na ekranie. Ciemne przeszkody przecinają poświatę i powstają smugi.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Trzy passy', 'code' => <<<'CPP'
// Pass 1 — maska: źródło światła + zasłonięta geometria
maskFbo.bind();
glClearColor(0.0f, 0.0f, 0.0f, 1.0f);
glClear(GL_COLOR_BUFFER_BIT);
maskShader.use();
maskShader.set("uLightScreenPos", lightScreenPos);
glBindTextureUnit(0, depthTexture);
drawFullscreenTriangle();

// Pass 2 — radialny blur (kilka iteracji)
for (int i = 0; i < ITERATIONS; ++i) {
    blurFbo.bind();
    blurShader.use();
    blurShader.set("uLightPos", lightScreenPos);
    blurShader.set("uStep", 0.02f);
    glBindTextureUnit(0, i == 0 ? maskColor : blurColor);
    drawFullscreenTriangle();
    std::swap(maskColor, blurColor);
}

// Pass 3 — dodaj do sceny HDR
compositeShader.use();
glBindTextureUnit(0, hdrScene);
glBindTextureUnit(1, blurColor);
glBindTextureUnit(2, depthTexture);
drawFullscreenTriangle();
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/godrays_mask.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uDepth;
uniform vec2 uLightScreenPos;
uniform float uAspect;

in vec2 vUv;
out vec4 fragColor;

void main() {
    // Geometria zasłaniająca światło (głębia < 1.0)
    float depth = texture(uDepth, vUv).r;
    float occluded = step(0.9999, depth);   // 1.0 = brak geometrii = światło widoczne

    // Miękka plama wokół źródła
    vec2 delta = (vUv - uLightScreenPos) * vec2(uAspect, 1.0);
    float dist = length(delta);
    float glow = smoothstep(0.7, 0.0, dist);

    fragColor = vec4(vec3(glow * occluded), 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/godrays_blur.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uMask;
uniform vec2  uLightPos;
uniform float uStep;
uniform int   uSamples;

in vec2 vUv;
out vec4 fragColor;

void main() {
    vec2 direction = (vUv - uLightPos) * uStep;
    vec3 sum = vec3(0.0);
    float weightSum = 0.0;

    for (int i = 0; i < uSamples; ++i) {
        float t = float(i) / float(uSamples - 1);
        vec2 uv = vUv - direction * t;
        float weight = 1.0 - t;
        sum += texture(uMask, uv).rgb * weight;
        weightSum += weight;
    }

    fragColor = vec4(sum / max(weightSum, 1e-4), 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/god-rays.svg', 'alt' => 'Promienie światła przechodzące przez szczeliny', 'caption' => 'Smugi powstają z promieniowego rozmycia maski światła. Im więcej iteracji, tym dłuższe i gładsze promienie.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Rozdzielczość maski', 'html' => 'Maska i blur mogą być liczone w 1/4 rozdzielczości ekranu — efekt jest i tak miękki. Oszczędzasz wtedy trzy czwarte pracy.'],
                ['type' => 'list', 'items' => [
                    'Pozycję źródła na ekranie licz przez <code>projection * view</code>, a potem podziel przez <code>w</code>.',
                    'Jeśli źródło jest za kamerą (<code>w &lt; 0</code>), wyłącz efekt.',
                    'God rays najlepiej wyglądają na scenach HDR z silnym, punktowym źródłem.',
                    'Ogranicz liczbę iteracji — 8–16 próbek wystarcza.',
                ]],
            ],
        ],
        [
            'id' => 'trawa',
            'title' => 'Trawa: instancjonowane quady i wiatr',
            'summary' => 'Geometria kępek, LOD, wiatr w vertex shaderze i przycinanie dystansem.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Zbudować siatkę kępki trawy',
                'Animować wiatr w vertex shaderze',
                'Dobrać gęstość i LOD do zasięgu',
            ],
            'keywords' => ['grass', 'instancing', 'wind', 'LOD', 'alpha test', 'billboard'],
            'files' => ['src/Grass.cpp', 'shaders/grass.vert', 'shaders/grass.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Trawa to tysiące prostych, przecinających się quadów. Każdy jest instancją z własną pozycją, skalą i fazą wiatru. Geometrię można przyciąć dystansem, a gęstość zmniejszać wraz z odległością — to najważniejsza optymalizacja.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Rozmieszczenie kęp', 'code' => <<<'CPP'
struct GrassInstance {
    glm::vec4 positionScale; // xyz pozycja, w skala
    glm::vec4 rotationPhase; // x obrót, y faza wiatru, zw losowa wysokość
};

std::vector<GrassInstance> instances;
instances.reserve(200000);

std::mt19937 rng(1337);
std::uniform_real_distribution<float> dist(-1.0f, 1.0f);
std::uniform_real_distribution<float> unit(0.0f, 1.0f);

for (int i = 0; i < 200000; ++i) {
    glm::vec3 position(dist(rng) * 60.0f, 0.0f, dist(rng) * 60.0f);

    // Gęstość maleje z odległością od środka
    float radius = glm::length(glm::vec2(position.x, position.z));
    if (radius > 20.0f && unit(rng) > 1.0f - (radius - 20.0f) / 40.0f) continue;

    GrassInstance instance{};
    instance.positionScale = glm::vec4(position, 0.6f + unit(rng) * 0.8f);
    instance.rotationPhase = glm::vec4(unit(rng) * 6.283f, unit(rng) * 6.283f, 0.8f + unit(rng) * 0.4f, 0.0f);
    instances.push_back(instance);
}

instanceVbo.upload(instances);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/grass.vert', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) in vec3 aPosition;  // quad od (0,0) do (1,1)
layout (location = 1) in vec2 aUv;

layout (location = 2) in vec4 aPositionScale;
layout (location = 3) in vec4 aRotationPhase;

uniform mat4 uViewProjection;
uniform vec3 uCameraPos;
uniform float uTime;
uniform float uWindStrength;

out vec2 vUv;
out float vHeight;
out float vDistance;

void main() {
    float scale = aPositionScale.w;
    float rotation = aRotationPhase.x;
    float phase = aRotationPhase.y;

    // Obrót quada wokół osi Y
    float c = cos(rotation);
    float s = sin(rotation);
    vec3 local = aPosition;
    local.xz = mat2(c, -s, s, c) * local.xz;

    vec3 world = aPositionScale.xyz + local * scale;

    // Wiatr: im wyżej, tym większe odchylenie
    float height = aPosition.y;
    float wave = sin(uTime * 1.7 + phase + world.x * 0.3 + world.z * 0.2);
    float gust = sin(uTime * 0.4 + world.x * 0.05) * 0.5 + 0.5;
    world.xz += vec2(wave, wave * 0.6) * height * height * uWindStrength * (0.4 + gust);

    vUv = aUv;
    vHeight = height;
    vDistance = distance(world, uCameraPos);

    gl_Position = uViewProjection * vec4(world, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/trawa.svg', 'alt' => 'Pole trawy z widocznym wiatrem', 'caption' => 'Wszystkie źdźbła to instancje jednego quada. Wiatr jest wyliczany wyłącznie w vertex shaderze.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Alpha test i MSAA', 'html' => 'Trawa z teksturą alpha wymaga <code>discard</code> i zwykle <code>alphaToCoverage</code>. Bez tego krawędzie będą postrzępione, a sortowanie tysięcy quadsów jest zbyt kosztowne.'],
                ['type' => 'list', 'items' => [
                    'Rysuj trawę po nieprzezroczystej scenie, z włączonym testem głębi.',
                    'LOD: dalsze kępki mają mniej quadsów lub są zastępowane teksturą.',
                    'Nie aktualizuj bufora instancji co klatkę — trawa jest statyczna.',
                    'Do cieni trawy użyj uproszczonej geometrii lub wyłącz ją w passie cienia.',
                ]],
            ],
        ],
    ],
];
