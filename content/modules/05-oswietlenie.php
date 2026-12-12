<?php

declare(strict_types=1);

return [
    'id' => 'oswietlenie',
    'title' => 'Oświetlenie i cienie',
    'subtitle' => 'Model Phonga, wiele świateł, shadow mapping i kaskady',
    'description' => 'Zbuduj model oświetlenia od ambientu i diffuse po Blinn-Phong, obsłuż wiele świateł w jednym shaderze, a następnie dodaj mapy cieni z PCF i kaskadowe cienie dla dużych scen.',
    'outcome' => 'Scena ma poprawne oświetlenie kierunkowe, punktowe i reflektorowe oraz miękkie cienie bez z-fightingu.',
    'level' => 'Średni',
    'color' => '#a78bfa',
    'icon' => 'sun',
    'image' => 'assets/img/mod-oswietlenie.svg',
    'standard' => 'opengl',
    'stack' => ['Blinn-Phong', 'shadow mapping', 'PCF', 'CSM'],
    'lessons' => [
        [
            'id' => 'model-phonga',
            'title' => 'Model Phonga i Blinn-Phong',
            'summary' => 'Ambient, diffuse, specular, wektory normalne i gamma.',
            'minutes' => 26,
            'xp' => 55,
            'objectives' => [
                'Zaimplementować oświetlenie Blinn-Phong',
                'Dobierać współczynniki materiału',
                'Poprawnie łączyć kolor w przestrzeni liniowej',
            ],
            'keywords' => ['Phong', 'Blinn-Phong', 'diffuse', 'specular', 'gamma'],
            'files' => ['shaders/phong.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Model Phonga dzieli światło na trzy części: <strong>ambient</strong> (wypełnienie), <strong>diffuse</strong> (matowe odbicie) i <strong>specular</strong> (połysk). Blinn-Phong zastępuje wektor odbicia wektorem połówkowym <code>H = normalize(L + V)</code> — jest tańszy i daje przyjemniejszy połysk.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/phong.frag', 'code' => <<<'GLSL'
#version 460 core

uniform vec3  uCameraPos;
uniform vec3  uLightDir;
uniform vec3  uLightColor;
uniform vec3  uAlbedo;
uniform float uShininess;

in vec3 vWorldPos;
in vec3 vNormal;
out vec4 fragColor;

void main() {
    vec3 N = normalize(vNormal);
    vec3 L = normalize(-uLightDir);
    vec3 V = normalize(uCameraPos - vWorldPos);
    vec3 H = normalize(L + V);

    float ndl = max(dot(N, L), 0.0);
    float ndh = max(dot(N, H), 0.0);

    vec3 ambient  = 0.08 * uAlbedo;
    vec3 diffuse  = ndl * uAlbedo * uLightColor;
    vec3 specular = pow(ndh, uShininess) * uLightColor;

    vec3 color = ambient + diffuse + specular;

    // Tonemapping + gamma (obraz wyjściowy jest w sRGB)
    color = color / (color + vec3(1.0));
    color = pow(color, vec3(1.0 / 2.2));

    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'Współczynnik <code>uShininess</code> steruje rozmiarem plamy połysku. Wartości 8–32 dają matowe powierzchnie, 128–512 szkło i polerowany metal. Dla realistycznych materiałów przejdź później na PBR, ale Phong nadal świetnie sprawdza się w prototypach.'],
                ['type' => 'image', 'src' => 'assets/img/model-phonga.svg', 'alt' => 'Trzy kule z różnym rozkładem światła i połysku', 'caption' => 'Trzy materiały: matowy, satynowy i błyszczący. Różnica to tylko współczynnik shininess i kolor.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Licz w liniowym', 'html' => 'Tekstury albedo są w sRGB. GPU zamienia je na liniowe przy próbkowaniu (jeśli używasz <code>GL_SRGB8_ALPHA8</code>). Dopiero na końcu robisz tonemapping i gamma — nigdy w środku obliczeń.'],
                ['type' => 'list', 'items' => [
                    '<code>max(dot(N, L), 0)</code> zapobiega ujemnemu diffuse po ciemnej stronie.',
                    'Wektor do kamery licz z pozycji świata, nie z pozycji lokalnej.',
                    'Przy braku normalnych sprawdź, czy macierz normalnych nie zawiera skali.',
                    'Połysk zależy od gładkości powierzchni, nie od jej jasności.',
                ]],
            ],
        ],
        [
            'id' => 'wiele-swiatel',
            'title' => 'Wiele świateł: kierunkowe, punktowe i spot',
            'summary' => 'UBO z tablicą świateł, tłumienie, stożek reflektora i kompozycja.',
            'minutes' => 28,
            'xp' => 60,
            'objectives' => [
                'Przekazać tablicę świateł przez UBO',
                'Zaimplementować attenuację punktową',
                'Obliczyć stożek reflektora i softening',
            ],
            'keywords' => ['point light', 'spot light', 'attenuation', 'UBO', 'light array'],
            'files' => ['shaders/lights.frag', 'src/Lights.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Rzeczywista scena ma kilka świateł. Zamiast osobnych uniformów dla każdego z nich, spakuj je w tablicę w uniform blocku. Shader iteruje po aktywnych światłach i sumuje wkład — to klasyczny forward rendering.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/lights.frag — pętla świateł', 'code' => <<<'GLSL'
#version 460 core

const int MAX_LIGHTS = 16;

struct Light {
    vec4 positionType;  // xyz = pozycja, w = typ (0 dir, 1 point, 2 spot)
    vec4 directionRange;// xyz = kierunek, w = zasięg
    vec4 colorIntensity;// rgb = kolor, w = intensywność
    vec4 spotParams;    // x = cos(inner), y = cos(outer)
};

layout (std140, binding = 1) uniform Lights {
    Light lights[MAX_LIGHTS];
    int count;
};

uniform vec3 uCameraPos;
uniform vec3 uAlbedo;

in vec3 vWorldPos;
in vec3 vNormal;
out vec4 fragColor;

vec3 evaluateLight(Light light, vec3 N, vec3 V) {
    vec3 L;
    float attenuation = 1.0;

    if (light.positionType.w < 0.5) {
        L = normalize(-light.directionRange.xyz);
    } else {
        vec3 toLight = light.positionType.xyz - vWorldPos;
        float distance = length(toLight);
        L = toLight / max(distance, 1e-4);

        float range = max(light.directionRange.w, 1e-3);
        float ratio = distance / range;
        attenuation = clamp(1.0 - ratio * ratio, 0.0, 1.0);
        attenuation *= attenuation;

        if (light.positionType.w > 1.5) {
            float theta = dot(-L, normalize(light.directionRange.xyz));
            float epsilon = light.spotParams.x - light.spotParams.y;
            attenuation *= clamp((theta - light.spotParams.y) / max(epsilon, 1e-4), 0.0, 1.0);
        }
    }

    float ndl = max(dot(N, L), 0.0);
    vec3 H = normalize(L + V);
    float spec = pow(max(dot(N, H), 0.0), 64.0);
    return (uAlbedo * ndl + spec * 0.3) * light.colorIntensity.rgb
         * light.colorIntensity.w * attenuation;
}

void main() {
    vec3 N = normalize(vNormal);
    vec3 V = normalize(uCameraPos - vWorldPos);
    vec3 color = uAlbedo * 0.06;

    for (int i = 0; i < count; ++i) {
        color += evaluateLight(lights[i], N, V);
    }

    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'Tłumienie w stylu <code>(1 - (d/r)²)²</code> daje miękkie wygaszanie do zera na granicy zasięgu. Dzięki temu nie ma widocznego „cięcia” światła i można łatwo sortować światła według wpływu.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Lights.cpp', 'code' => <<<'CPP'
struct GpuLight {
    glm::vec4 positionType;
    glm::vec4 directionRange;
    glm::vec4 colorIntensity;
    glm::vec4 spotParams;
};

struct GpuLights {
    GpuLight lights[16];
    int count;
    int padding[3];
};

void uploadLights(GLuint ubo, const std::vector<Light>& source, const glm::vec3& cameraPos) {
    GpuLights data{};
    data.count = static_cast<int>(std::min(source.size(), size_t{16}));

    for (int i = 0; i < data.count; ++i) {
        const Light& light = source[i];
        data.lights[i].positionType = glm::vec4(light.position, static_cast<float>(light.type));
        data.lights[i].directionRange = glm::vec4(light.direction, light.range);
        data.lights[i].colorIntensity = glm::vec4(light.color, light.intensity);
        data.lights[i].spotParams = glm::vec4(std::cos(glm::radians(light.innerAngle)),
                                             std::cos(glm::radians(light.outerAngle)), 0.0f, 0.0f);
    }

    glNamedBufferSubData(ubo, 0, sizeof(data), &data);
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/wiele-swiatel.svg', 'alt' => 'Scena z kolorowymi światłami punktowymi', 'caption' => 'Trzy światła o różnych kolorach i zasięgach. Kolor finalny to suma wkładów — dlatego kolejność świateł nie ma znaczenia.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Koszt forward renderingu', 'html' => 'Każde światło jest liczone dla każdego fragmentu. Przy 16 światłach i pełnym ekranie to dużo pracy. Później zobaczysz deferred shading, który liczy światła tylko dla widocznych powierzchni.'],
                ['type' => 'list', 'items' => [
                    'Liczby w tablicy UBO muszą być wyrównane do 16 bajtów (<code>std140</code>).',
                    'Nie przekazuj więcej świateł niż <code>MAX_LIGHTS</code> — resztę odrzuć na CPU.',
                    'Kolor światła mnoż przez intensywność jeszcze przed sumowaniem.',
                    'Reflektor wymaga dwóch kątów: wewnętrznego (pełna moc) i zewnętrznego (zero).',
                ]],
            ],
        ],
        [
            'id' => 'mapy-cieni',
            'title' => 'Mapy cieni i filtrowanie PCF',
            'summary' => 'Depth FBO, macierz światła, bias i miękkie cienie PCF.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Wyrenderować mapę głębi z punktu widzenia światła',
                'Porównać głębię fragmentu z mapą',
                'Usunąć acne i peter-panning przez bias i PCF',
            ],
            'keywords' => ['shadow map', 'depth texture', 'bias', 'PCF', 'light space'],
            'files' => ['src/ShadowMap.cpp', 'shaders/shadow.frag', 'shaders/shadow_depth.vert'],
            'content' => [
                ['type' => 'p', 'html' => 'Shadow mapping to dwa passy. Najpierw renderujemy scenę z punktu widzenia światła i zapisujemy tylko głębię. Potem, z punktu widzenia kamery, sprawdzamy, czy fragment jest bliżej światła niż zapisana głębia — jeśli nie, jest w cieniu.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Mapa głębi', 'code' => <<<'CPP'
constexpr int SHADOW_SIZE = 2048;

GLuint depthMap = 0;
glCreateTextures(GL_TEXTURE_2D, 1, &depthMap);
glTextureStorage2D(depthMap, 1, GL_DEPTH_COMPONENT24, SHADOW_SIZE, SHADOW_SIZE);
glTextureParameteri(depthMap, GL_TEXTURE_MIN_FILTER, GL_LINEAR);
glTextureParameteri(depthMap, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
glTextureParameteri(depthMap, GL_TEXTURE_WRAP_S, GL_CLAMP_TO_BORDER);
glTextureParameteri(depthMap, GL_TEXTURE_WRAP_T, GL_CLAMP_TO_BORDER);
float border[4] = {1.0f, 1.0f, 1.0f, 1.0f};
glTextureParameterfv(depthMap, GL_TEXTURE_BORDER_COLOR, border);

GLuint shadowFbo = 0;
glCreateFramebuffers(1, &shadowFbo);
glNamedFramebufferTexture(shadowFbo, GL_DEPTH_ATTACHMENT, depthMap, 0);
glNamedFramebufferDrawBuffer(shadowFbo, GL_NONE);
glNamedFramebufferReadBuffer(shadowFbo, GL_NONE);

glNamedFramebufferTexture(shadowFbo, GL_DEPTH_ATTACHMENT, depthMap, 0);
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Macierz światła i pass cienia', 'code' => <<<'CPP'
glm::vec3 center(0.0f);
glm::vec3 lightPos = center - glm::normalize(lightDirection) * 40.0f;
glm::mat4 lightView = glm::lookAt(lightPos, center, glm::vec3(0, 1, 0));
glm::mat4 lightProjection = glm::ortho(-40.0f, 40.0f, -40.0f, 40.0f, 1.0f, 120.0f);
glm::mat4 lightSpace = lightProjection * lightView;

glBindFramebuffer(GL_FRAMEBUFFER, shadowFbo);
glViewport(0, 0, SHADOW_SIZE, SHADOW_SIZE);
glClear(GL_DEPTH_BUFFER_BIT);
glCullFace(GL_FRONT); // ogranicza acne na grubych obiektach

depthShader.use();
depthShader.set("uLightSpace", lightSpace);
scene.renderDepth(depthShader);

glCullFace(GL_BACK);
glBindFramebuffer(GL_FRAMEBUFFER, 0);
CPP],
                                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/shadow.frag — PCF 3×3', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 2) uniform sampler2D uShadowMap;
uniform mat4 uLightSpace;
uniform float uBias;

in vec4 vLightPos;
in vec3 vNormal;
out vec4 fragColor;

float shadowFactor(vec3 normal, vec3 lightDir) {
    vec3 proj = vLightPos.xyz / vLightPos.w;
    proj = proj * 0.5 + 0.5;
    if (proj.z > 1.0) return 0.0;

    float bias = max(0.0015 * (1.0 - dot(normal, lightDir)), 0.0004);
    vec2 texel = 1.0 / vec2(textureSize(uShadowMap, 0));

    float shadow = 0.0;
    for (int x = -1; x <= 1; ++x) {
        for (int y = -1; y <= 1; ++y) {
            float depth = texture(uShadowMap, proj.xy + vec2(x, y) * texel).r;
            shadow += (proj.z - bias) > depth ? 0.0 : 1.0;
        }
    }
    return shadow / 9.0;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/mapy-cieni.svg', 'alt' => 'Sześciany rzucające miękkie cienie na podłogę', 'caption' => 'Cienie PCF mają miękkie krawędzie. Bez filtrowania byłyby postrzępione i pełne schodków.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Acne i peter-panning', 'html' => 'Zbyt mały bias daje prążki (shadow acne), zbyt duży odrywa cień od obiektu (peter-panning). Połącz stały bias z normalnym offsetem i dopasuj go do rozdzielczości mapy oraz zakresu światła.'],
                ['type' => 'list', 'items' => [
                    'Mapa cienia powinna mieć <code>GL_CLAMP_TO_BORDER</code> z borderem 1.0.',
                    'Culling front-face w passie cienia usuwa wiele artefaktów na grubych obiektach.',
                    'PCF 3×3 to minimum; 5×5 lub Poisson dają lepsze rezultaty kosztem wydajności.',
                    'Sprawdź <code>proj.z &gt; 1.0</code>, aby nie cieniować fragmentów poza mapą.',
                ]],
            ],
        ],
        [
            'id' => 'cienie-kaskadowe',
            'title' => 'Kaskadowe mapy cieni (CSM)',
            'summary' => 'Podział frustum, stabilizacja, blend między kaskadami i dobór rozdzielczości.',
            'minutes' => 32,
            'xp' => 60,
            'objectives' => [
                'Podzielić frustum kamery na kaskady',
                'Zbudować macierze światła dla każdej kaskady',
                'Stabilizować cienie i mieszać granice',
            ],
            'keywords' => ['CSM', 'cascade', 'split', 'stabilization', 'shadow atlas'],
            'files' => ['src/Cascades.cpp', 'shaders/csm.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Jedna mapa cienia na cały świat jest albo rozmyta, albo kosztowna. Kaskady dzielą frustum kamery na kilka przedziałów i każdemu dają własną mapę. Bliskie obiekty dostają wysoką rozdzielczość, dalekie — niższą.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Podział frustum', 'code' => <<<'CPP'
constexpr int CASCADE_COUNT = 4;
constexpr float SPLIT_LAMBDA = 0.75f;

std::array<float, CASCADE_COUNT + 1> computeSplits(float nearPlane, float farPlane) {
    std::array<float, CASCADE_COUNT + 1> splits{};
    splits[0] = nearPlane;

    for (int i = 1; i <= CASCADE_COUNT; ++i) {
        float p = static_cast<float>(i) / CASCADE_COUNT;
        float logSplit = nearPlane * std::pow(farPlane / nearPlane, p);
        float uniformSplit = nearPlane + (farPlane - nearPlane) * p;
        splits[i] = glm::mix(uniformSplit, logSplit, SPLIT_LAMBDA);
    }
    return splits;
}
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Stabilizacja i atlas', 'code' => <<<'CPP'
// Po policzeniu macierzy światła dopasuj ją do rozmiaru texela,
// aby cienie nie „pływały” przy ruchu kamery.
glm::mat4 stabilize(glm::mat4 lightView, float texelWorldSize) {
    glm::vec3 origin = glm::vec3(lightView * glm::vec4(0, 0, 0, 1));
    origin.x = std::floor(origin.x / texelWorldSize) * texelWorldSize;
    origin.y = std::floor(origin.y / texelWorldSize) * texelWorldSize;
    return glm::translate(glm::mat4(1.0f), origin) * lightView;
}

// Wszystkie kaskady w jednym atlasie 2×2 (4096×4096).
for (int i = 0; i < CASCADE_COUNT; ++i) {
    int x = (i % 2) * 2048;
    int y = (i / 2) * 2048;
    glViewport(x, y, 2048, 2048);
    glClear(GL_DEPTH_BUFFER_BIT);
    renderCascade(i);
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/cienie-kaskadowe.svg', 'alt' => 'Teren z cieniami podzielonymi na kaskady', 'caption' => 'Cztery kaskady pokrywają kolejne przedziały odległości. Granice są mieszane, aby uniknąć widocznego progu.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Blend na granicy', 'html' => 'W shaderze wybierz kaskadę na podstawie odległości, ale w ostatnich 10% zakresu próbkuj także następną i wymieszaj wyniki. To usuwa widoczną linię podziału.'],
                ['type' => 'table', 'headers' => ['Kaskada', 'Zakres', 'Rozdzielczość', 'Zastosowanie'], 'rows' => [
                    ['0', '0–8 m', '2048²', 'postacie, detale'],
                    ['1', '8–20 m', '2048²', 'najbliższe otoczenie'],
                    ['2', '20–45 m', '1024²', 'budynki, drzewa'],
                    ['3', '45–120 m', '1024²', 'daleki plan'],
                ]],
                ['type' => 'list', 'items' => [
                    'Licz kaskady od aktualnej pozycji i orientacji kamery, nie od środka świata.',
                    'Zbyt wiele kaskad zwiększa koszt passów cienia bardziej niż poprawia jakość.',
                    'Stabilizacja wymaga snapowania do siatki texeli w przestrzeni światła.',
                    'Cienie dynamiczne aktualizuj co klatkę; statyczne możesz cache’ować.',
                ]],
            ],
        ],
    ],
];
