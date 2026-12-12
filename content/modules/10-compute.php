<?php

declare(strict_types=1);

return [
    'id' => 'compute',
    'title' => 'Compute i GPU-driven rendering',
    'subtitle' => 'Compute shadery, rysowanie pośrednie, render graph i profilowanie',
    'description' => 'Wykorzystaj GPU nie tylko do rysowania: uruchamiaj symulacje w compute shaderach, przenieś culling i generowanie poleceń na kartę, uporządkuj passy w render graph i mierz, gdzie naprawdę ucieka czas klatki.',
    'outcome' => 'Projektujesz i profilujesz nowoczesny, sterowany z GPU potok renderowania.',
    'level' => 'Ekspert',
    'color' => '#a3e635',
    'icon' => 'gpu',
    'image' => 'assets/img/mod-compute.svg',
    'standard' => 'opengl',
    'stack' => ['compute shaders', 'SSBO', 'indirect draw', 'render graph', 'GPU timers'],
    'lessons' => [
        [
            'id' => 'compute-shadery',
            'title' => 'Compute shadery i SSBO',
            'summary' => 'Grupy robocze, bariery pamięci, SSBO i symulacja cząstek.',
            'minutes' => 34,
            'xp' => 65,
            'objectives' => [
                'Uruchomić compute shader z poprawnym podziałem na grupy',
                'Bezpiecznie korzystać z SSBO i barier',
                'Połączyć wynik compute z renderingiem',
            ],
            'keywords' => ['compute', 'glDispatchCompute', 'SSBO', 'workgroup', 'memoryBarrier', 'barrier'],
            'files' => ['shaders/particles.comp', 'src/Compute.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Compute shader to program ogólnego przeznaczenia uruchamiany na GPU. Nie rysuje — zapisuje dane do buforów i tekstur. Dzieli się na <strong>grupy robocze</strong> o stałym rozmiarze (np. 64×1×1), a każda grupa składa się z wywołań o unikalnym <code>gl_GlobalInvocationID</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Compute.cpp', 'code' => <<<'CPP'
struct Particle {
    glm::vec4 positionLife;
    glm::vec4 velocitySize;
};

constexpr GLuint WORKGROUP = 64;
constexpr GLsizei MAX_PARTICLES = 262144;

GLuint ssbo = 0;
glCreateBuffers(1, &ssbo);
glNamedBufferStorage(ssbo, MAX_PARTICLES * sizeof(Particle), nullptr,
                     GL_DYNAMIC_STORAGE_BIT);

GLuint program = buildComputeProgram("shaders/particles.comp");
glUseProgram(program);
glBindBufferBase(GL_SHADER_STORAGE_BUFFER, 0, ssbo);

// Aktualizacja w każdej klatce
glProgramUniform1f(program, timeLocation, deltaTime);
glProgramUniform1ui(program, countLocation, particleCount);

GLuint groups = (particleCount + WORKGROUP - 1) / WORKGROUP;
glDispatchCompute(groups, 1, 1);

// Bariera: kolejne etapy (np. rysowanie) muszą zobaczyć zapisy
glMemoryBarrier(GL_SHADER_STORAGE_BARRIER_BIT | GL_VERTEX_ATTRIB_ARRAY_BARRIER_BIT);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/particles.comp', 'code' => <<<'GLSL'
#version 460 core

layout (local_size_x = 64, local_size_y = 1, local_size_z = 1) in;

struct Particle {
    vec4 positionLife; // xyz pozycja, w czas życia
    vec4 velocitySize; // xyz prędkość, w rozmiar
};

layout (std430, binding = 0) buffer Particles {
    Particle particles[];
};

uniform float uDeltaTime;
uniform uint  uCount;
uniform vec3  uGravity;
uniform vec3  uEmitter;

void main() {
    uint index = gl_GlobalInvocationID.x;
    if (index >= uCount) return;

    Particle p = particles[index];

    // Cykl życia
    p.positionLife.w -= uDeltaTime;
    if (p.positionLife.w <= 0.0) {
        // Respawn przy emiterze
        p.positionLife = vec4(uEmitter, 1.0 + fract(float(index) * 0.618) * 2.0);
        p.velocitySize.xyz = vec3(0.0);
    }

    // Całkowanie proste (Euler)
    p.velocitySize.xyz += uGravity * uDeltaTime;
    p.positionLife.xyz += p.velocitySize.xyz * uDeltaTime;

    particles[index] = p;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/compute-shadery.svg', 'alt' => 'Diagram SSBO połączonego z compute shaderem', 'caption' => 'CPU tylko uruchamia dispatch. Cała symulacja dzieje się w buforze po stronie GPU.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Bariery są obowiązkowe', 'html' => '<code>glMemoryBarrier</code> gwarantuje, że zapisy compute są widoczne dla kolejnych etapów. Bez niego możesz zobaczyć dane z poprzedniej klatki albo uszkodzoną pamięć.'],
                ['type' => 'list', 'items' => [
                    'Rozmiar grupy dobieraj do architektury — 64 lub 128 wywołań to bezpieczny start.',
                    'Liczba grup to <code>ceil(count / local_size)</code>, nie <code>count / local_size</code>.',
                    'Sprawdzaj <code>index &gt;= uCount</code> — ostatnia grupa może wykraczać poza dane.',
                    'SSBO z <code>std430</code> ma prostsze wyrównanie niż UBO z <code>std140</code>.',
                ]],
            ],
        ],
        [
            'id' => 'gpu-driven-rendering',
            'title' => 'GPU-driven rendering',
            'summary' => 'Culling w compute, kompaktowanie instancji i indirect draw.',
            'minutes' => 36,
            'xp' => 70,
            'objectives' => [
                'Przenieść frustum culling do compute shadera',
                'Zbudować bufor poleceń indirect na GPU',
                'Użyć glMultiDrawElementsIndirect z danymi z GPU',
            ],
            'keywords' => ['GPU-driven', 'indirect', 'culling', 'compaction', 'SSBO', 'AZDO'],
            'files' => ['shaders/cull.comp', 'src/GpuDriven.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'W klasycznym rendererze CPU testuje widoczność i buduje listę rysowania. GPU-driven odwraca to: scenę trzymamy w buforach, a compute shader odrzuca niewidoczne instancje, kompaktuje listę i zapisuje polecenia rysowania. CPU wysyła tylko jedno wywołanie.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Bufory sceny', 'code' => <<<'CPP'
struct InstanceData {
    glm::mat4 model;
    glm::vec4 boundingSphere; // xyz środek, w promień
    uint32_t meshIndex;
    uint32_t materialIndex;
};

struct DrawElementsIndirectCommand {
    GLuint count;
    GLuint instanceCount;
    GLuint firstIndex;
    GLuint baseVertex;
    GLuint baseInstance;
};

// Bufor instancji (statyczny, aktualizowany przy zmianach sceny)
glNamedBufferStorage(instanceBuffer, capacity * sizeof(InstanceData), nullptr, 0);

// Bufor widocznych indeksów + licznik
glNamedBufferStorage(visibleBuffer, capacity * sizeof(GLuint), nullptr, 0);
GLuint zero = 0;
glNamedBufferSubData(counterBuffer, 0, sizeof(zero), &zero);

// Bufor poleceń indirect
glNamedBufferStorage(indirectBuffer, maxDraws * sizeof(DrawElementsIndirectCommand), nullptr, 0);

glBindBufferBase(GL_SHADER_STORAGE_BUFFER, 0, instanceBuffer);
glBindBufferBase(GL_SHADER_STORAGE_BUFFER, 1, visibleBuffer);
glBindBufferBase(GL_SHADER_STORAGE_BUFFER, 2, indirectBuffer);
glBindBufferBase(GL_ATOMIC_COUNTER_BUFFER, 0, counterBuffer);

glDispatchCompute((instanceCount + 63) / 64, 1, 1);
glMemoryBarrier(GL_SHADER_STORAGE_BARRIER_BIT | GL_COMMAND_BARRIER_BIT);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/cull.comp', 'code' => <<<'GLSL'
#version 460 core

layout (local_size_x = 64) in;

struct InstanceData {
    mat4 model;
    vec4 boundingSphere;
    uint meshIndex;
    uint materialIndex;
};

struct DrawCommand {
    uint count;
    uint instanceCount;
    uint firstIndex;
    uint baseVertex;
    uint baseInstance;
};

layout (std430, binding = 0) readonly buffer Instances { InstanceData instances[]; };
layout (std430, binding = 1) writeonly buffer Visible { uint visible[]; };
layout (std430, binding = 2) writeonly buffer Commands { DrawCommand commands[]; };
layout (binding = 0, offset = 0) uniform atomic_uint visibleCount;

uniform mat4 uViewProjection;
uniform uint uInstanceCount;
uniform vec4 uFrustumPlanes[6]; // xyz normalna, w odległość

bool sphereVisible(vec4 sphere) {
    for (int i = 0; i < 6; ++i) {
        vec4 plane = uFrustumPlanes[i];
        float distance = dot(plane.xyz, sphere.xyz) + plane.w;
        if (distance < -sphere.w) return false;
    }
    return true;
}

void main() {
    uint index = gl_GlobalInvocationID.x;
    if (index >= uInstanceCount) return;

    InstanceData instance = instances[index];
    bool visibleFlag = sphereVisible(instance.boundingSphere);

    // LOD: odległość od kamery decyduje o poziomie szczegółowości
    if (visibleFlag) {
        uint slot = atomicCounterIncrement(visibleCount);
        visible[slot] = index;

        // Dla uproszczenia: jedna komenda na instancję.
        // W praktyce komendy grupuje się po siatce i materiale.
        DrawCommand command;
        command.count = 36;             // indeksy sześcianu
        command.instanceCount = 1;
        command.firstIndex = 0;
        command.baseVertex = instance.meshIndex * 8;
        command.baseInstance = slot;
        commands[slot] = command;
    }
}
GLSL],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Rysowanie bez wiedzy o liczbie obiektów', 'code' => <<<'CPP'
glBindVertexArray(sharedVao);
glBindBuffer(GL_DRAW_INDIRECT_BUFFER, indirectBuffer);

// Maksymalna liczba poleceń; GPU i tak wykona tylko te zapisane.
glMultiDrawElementsIndirect(
    GL_TRIANGLES, GL_UNSIGNED_INT, nullptr,
    static_cast<GLsizei>(maxDraws), 0);
CPP],
                ['type' => 'image', 'src' => 'assets/img/gpu-driven-rendering.svg', 'alt' => 'Diagram CPU, compute i GPU w potoku GPU-driven', 'caption' => 'CPU Preparation → compute culling → indirect draw. Im mniej synchronizacji, tym większy zysk.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Unikaj readbacku', 'html' => 'Nie odczytuj liczby widocznych obiektów do CPU — to wymusza synchronizację. Wszystko, co potrzebne do rysowania, zostaw w buforach GPU.'],
                ['type' => 'list', 'items' => [
                    'Promień bryły otaczającej musi obejmować całą instancję po transformacji.',
                    'Kompaktowanie przez atomic counter zmienia kolejność — sortowanie rób osobno, jeśli potrzebne.',
                    'Polecenia indirect można generować także dla cieni i SSAO.',
                    'Testuj na realnych scenach: przy 100 obiektach zysk jest znikomy.',
                ]],
            ],
        ],
        [
            'id' => 'render-graph',
            'title' => 'Render graph i zarządzanie passami',
            'summary' => 'Zależności, aliasing zasobów, transient textures i kolejność wykonania.',
            'minutes' => 34,
            'xp' => 65,
            'objectives' => [
                'Zbudować graf passów z zależnościami',
                'Wykorzystać aliasing tekstur przejściowych',
                'Automatycznie wyznaczyć bariery i kolejność',
            ],
            'keywords' => ['render graph', 'pass', 'dependency', 'aliasing', 'transient resource', 'barrier'],
            'files' => ['src/RenderGraph.h', 'src/RenderGraph.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Gdy passów robi się kilkanaście, ręczne zarządzanie FBO i barierami staje się źródłem błędów. Render graph opisuje passy jako węzły i zasoby jako krawędzie. Na tej podstawie system wyznacza kolejność, wstawia bariery i może ponownie użyć tej samej pamięci dla zasobów, które nie są używane jednocześnie.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/RenderGraph.h', 'code' => <<<'CPP'
#pragma once
#include <string>
#include <vector>

struct ResourceDesc {
    std::string name;
    int width = 0;
    int height = 0;
    GLenum format = GL_RGBA8;
    bool isDepth = false;
};

struct PassDesc {
    std::string name;
    std::vector<std::string> reads;
    std::vector<std::string> writes;
    std::function<void()> execute;
};

class RenderGraph {
public:
    void addResource(const ResourceDesc& desc);
    void addPass(PassDesc pass);
    void compile();   // topologiczne sortowanie + alokacja
    void execute();

private:
    std::vector<ResourceDesc> m_resources;
    std::vector<PassDesc> m_passes;
    std::vector<size_t> m_order;
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/RenderGraph.cpp — kompilacja', 'code' => <<<'CPP'
void RenderGraph::compile() {
    // 1. Zbuduj graf zależności: zapis zasobu → odczyt zasobu
    // 2. Wykonaj sortowanie topologiczne passów
    // 3. Policz czasy życia zasobów (pierwszy zapis → ostatni odczyt)
    // 4. Przydziel tekstury z puli, zezwalając na aliasing
    //    zasobów o rozłącznych przedziałach życia.

    m_order.clear();
    std::vector<int> inDegree(m_passes.size(), 0);

    for (size_t i = 0; i < m_passes.size(); ++i) {
        for (const std::string& read : m_passes[i].reads) {
            for (size_t j = 0; j < m_passes.size(); ++j) {
                for (const std::string& write : m_passes[j].writes) {
                    if (read == write && i != j) inDegree[i]++;
                }
            }
        }
    }

    std::vector<size_t> ready;
    for (size_t i = 0; i < inDegree.size(); ++i) {
        if (inDegree[i] == 0) ready.push_back(i);
    }

    while (!ready.empty()) {
        size_t pass = ready.back();
        ready.pop_back();
        m_order.push_back(pass);

        for (size_t dependent = 0; dependent < inDegree.size(); ++dependent) {
            if (inDegree[dependent] == 0) continue;
            for (const std::string& write : m_passes[pass].writes) {
                for (const std::string& read : m_passes[dependent].reads) {
                    if (read == write) {
                        if (--inDegree[dependent] == 0) ready.push_back(dependent);
                    }
                }
            }
        }
    }

    if (m_order.size() != m_passes.size()) {
        std::fprintf(stderr, "Render graph: cykl w zależnościach!\n");
    }
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/render-graph.svg', 'alt' => 'Graf passów cieni, G-buffera, oświetlenia i post-processingu', 'caption' => 'Węzły to passy, krawędzie to zależności zasobów. Graf wyznacza kolejność i pozwala współdzielić pamięć.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Transient textures', 'html' => 'Tekstury pośrednie (G-buffer, blur) żyją tylko w obrębie klatki. Render graph może przydzielić im jedną wspólną pamięć — pod warunkiem, że przedziały życia się nie nakładają.'],
                ['type' => 'list', 'items' => [
                    'Każdy pass deklaruje, co czyta i co zapisuje — to jedyne źródło prawdy o zależnościach.',
                    'Bariery wynikają z grafu: <code>GL_TEXTURE_FETCH_BARRIER_BIT</code>, <code>GL_FRAMEBUFFER_BARRIER_BIT</code> itd.',
                    'Debuguj graf przez zapis do DOT i wizualizację.',
                    'Render graph to także naturalne miejsce na timery GPU i statystyki passów.',
                ]],
            ],
        ],
        [
            'id' => 'profilowanie',
            'title' => 'Profilowanie GPU i optymalizacja',
            'summary' => 'Timer queries, GPU timeline, RenderDoc i typowe wąskie gardła.',
            'minutes' => 32,
            'xp' => 65,
            'objectives' => [
                'Zmienić czas passów przez query timera',
                'Zidentyfikować wąskie gardło GPU lub CPU',
                'Podejmować decyzje optymalizacyjne na podstawie danych',
            ],
            'keywords' => ['profiling', 'glQueryCounter', 'timestamp', 'RenderDoc', 'Nsight', 'bottleneck'],
            'files' => ['src/Profiler.cpp', 'docs/profiling.md'],
            'content' => [
                ['type' => 'p', 'html' => 'Zgadywanie, co spowalnia renderer, prawie zawsze prowadzi do błędnych wniosków. Potrzebujesz danych: czasu każdego passu, liczby wywołań i stanu GPU. OpenGL 4.6 daje timery sprzętowe przez <code>glQueryCounter</code> i obiekty <code>GL_TIMESTAMP</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Profiler.cpp', 'code' => <<<'CPP'
struct GpuTimer {
    GLuint queries[2] = {};
    const char* label = "";

    void begin() {
        glQueryCounter(queries[0], GL_TIMESTAMP);
    }

    void end() {
        glQueryCounter(queries[1], GL_TIMESTAMP);
    }

    double milliseconds() const {
        GLuint64 start = 0, stop = 0;
        glGetQueryObjectui64v(queries[0], GL_QUERY_RESULT, &start);
        glGetQueryObjectui64v(queries[1], GL_QUERY_RESULT, &stop);
        return static_cast<double>(stop - start) / 1'000'000.0;
    }
};

// Inicjalizacja
GpuTimer shadowTimer, gbufferTimer, lightingTimer, postTimer;
for (GpuTimer* timer : {&shadowTimer, &gbufferTimer, &lightingTimer, &postTimer}) {
    glGenQueries(2, timer->queries);
}

// W ramce
shadowTimer.begin();
renderShadowPass();
shadowTimer.end();

gbufferTimer.begin();
renderGBuffer();
gbufferTimer.end();

// Po kilku klatkach odczytaj wyniki (nigdy w tej samej klatce!)
std::printf("shadow %.2f ms, gbuffer %.2f ms\n",
            shadowTimer.milliseconds(), gbufferTimer.milliseconds());
CPP],
                ['type' => 'p', 'html' => 'Wynik query jest dostępny dopiero po zakończeniu pracy GPU. Odczyt w tej samej klatce wymusza synchronizację i zniekształca pomiar. Buforuj wyniki o 2–3 klatki i wyświetlaj uśrednione wartości.'],
                ['type' => 'table', 'headers' => ['Objaw', 'Prawdopodobna przyczyna', 'Działanie'], 'rows' => [
                    ['Niskie FPS, GPU 99%', 'za dużo fragmentów / overdraw', 'reduce overdraw, LOD, mniejsze tekstury'],
                    ['Niskie FPS, CPU 99%', 'za dużo draw calls', 'batching, instancing, indirect'],
                    ['Spadki przy ruchu kamery', 'culling lub aktualizacja sceny', 'profiluj CPU, cache struktur'],
                    ['Piksele migoczą', 'brak mipmap / aliasing', 'mipmapy, MSAA/FXAA'],
                    ['Długie klatki co sekundę', 'alokacje i readback', 'pule, brak <code>glGet*</code> w pętli'],
                ]],
                ['type' => 'image', 'src' => 'assets/img/profilowanie.svg', 'alt' => 'Oś czasu GPU z czasami poszczególnych passów', 'caption' => 'Timeline pokazuje, który pass dominuje. Optymalizacja zaczyna się od największego słupka, nie od najłatwiejszego.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Narzędzia', 'html' => 'RenderDoc (frame capture), NVIDIA Nsight Graphics i PIX świetnie pokazują stany, tekstury i czas passów. Timer queries dają szybki podgląd w aplikacji, ale do głębokiej analizy użyj przechwytywania klatki.'],
                ['type' => 'list', 'items' => [
                    'Optymalizuj najpierw największy koszt, nie najprostszy do zmiany fragment kodu.',
                    'Mierz na docelowej rozdzielczości i sprzęcie — wyniki z laptopa mogą nie przenosić się 1:1.',
                    'Unikaj <code>glFinish</code> w pętli — ukrywa prawdziwy potok i psuje pomiary.',
                    'Porównuj klatki o identycznej zawartości sceny.',
                ]],
            ],
        ],
    ],
];
