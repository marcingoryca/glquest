<?php

declare(strict_types=1);

return [
    'id' => 'architektura',
    'title' => 'Architektura renderera',
    'subtitle' => 'Warstwy, zasoby, optymalizacja i projekt końcowy',
    'description' => 'Połącz wszystkie elementy w spójny renderer: warstwy i interfejsy, pule zasobów z licznikami referencji, systematyczną optymalizację oraz projekt końcowy z pełnym potokiem.',
    'outcome' => 'Masz architekturę i działający projekt, który możesz rozwijać bez przepisywania fundamentów.',
    'level' => 'Ekspert',
    'color' => '#10b981',
    'icon' => 'layers',
    'image' => 'assets/img/mod-architektura.svg',
    'standard' => 'opengl',
    'stack' => ['architektura', 'ECS', 'resource pool', 'RAII', 'optymalizacja'],
    'lessons' => [
        [
            'id' => 'architektura-renderera',
            'title' => 'Warstwy i interfejsy renderera',
            'summary' => 'Oddzielenie sceny, zasobów i warstwy RHI; jednokierunkowe zależności.',
            'minutes' => 34,
            'xp' => 65,
            'objectives' => [
                'Podzielić kod na niezależne warstwy',
                'Zdefiniować wąskie interfejsy między nimi',
                'Uniknąć cyklicznych zależności',
            ],
            'keywords' => ['architecture', 'RHI', 'layers', 'interfaces', 'separation of concerns'],
            'files' => ['src/renderer/Renderer.h', 'src/renderer/RHI.h', 'src/scene/Scene.h'],
            'content' => [
                ['type' => 'p', 'html' => 'Dobry renderer nie jest jedną wielką klasą. Dzielimy go na warstwy: <strong>scena</strong> (co istnieje), <strong>zasoby</strong> (siatki, tekstury, materiały), <strong>RHI</strong> (cienka warstwa nad OpenGL) i <strong>passy</strong> (co i jak rysujemy). Zależności idą w jedną stronę — passy znają RHI, RHI nie wie o scenie.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/renderer/RHI.h', 'code' => <<<'CPP'
#pragma once
#include <GL/glew.h>
#include <cstdint>

// Uchwyty zamiast surowych GLuint — typowane i bezpieczne.
struct BufferHandle  { uint32_t id = 0; explicit operator bool() const { return id != 0; } };
struct TextureHandle { uint32_t id = 0; explicit operator bool() const { return id != 0; } };
struct ShaderHandle  { uint32_t id = 0; explicit operator bool() const { return id != 0; } };

class RHI {
public:
    virtual ~RHI() = default;

    virtual BufferHandle  createBuffer(size_t size, const void* data, GLbitfield flags) = 0;
    virtual TextureHandle createTexture2D(int w, int h, GLenum format, const void* data) = 0;
    virtual ShaderHandle  createProgram(const char* vs, const char* fs) = 0;

    virtual void destroy(BufferHandle) = 0;
    virtual void destroy(TextureHandle) = 0;
    virtual void destroy(ShaderHandle) = 0;

    virtual void bindTexture(uint32_t unit, TextureHandle) = 0;
    virtual void drawIndexed(uint32_t count) = 0;
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/renderer/Renderer.h', 'code' => <<<'CPP'
#pragma once
#include "RHI.h"
#include "../scene/Scene.h"
#include <memory>
#include <vector>

class RenderPass {
public:
    virtual ~RenderPass() = default;
    virtual const char* name() const = 0;
    virtual void execute(RHI& rhi, const Scene& scene, const FrameContext& frame) = 0;
};

class Renderer {
public:
    explicit Renderer(std::unique_ptr<RHI> rhi) : m_rhi(std::move(rhi)) {}

    void addPass(std::unique_ptr<RenderPass> pass) {
        m_passes.push_back(std::move(pass));
    }

    void render(const Scene& scene, const FrameContext& frame) {
        for (auto& pass : m_passes) {
            pass->execute(*m_rhi, scene, frame);
        }
    }

private:
    std::unique_ptr<RHI> m_rhi;
    std::vector<std::unique_ptr<RenderPass>> m_passes;
};
CPP],
                ['type' => 'image', 'src' => 'assets/img/architektura-renderera.svg', 'alt' => 'Diagram warstw renderera i ich zależności', 'caption' => 'Warstwy komunikują się przez wąskie interfejsy. Zmiana API graficznego dotyka tylko RHI.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Jeden kierunek zależności', 'html' => 'Scena nie powinna wiedzieć o OpenGL. Passy nie powinny znać szczegółów ECS. Jeśli warstwa wyższa musi zaimportować nagłówek niższej, to dobry sygnał, że interfejs jest za szeroki.'],
                ['type' => 'list', 'items' => [
                    'Uchwyty zamiast surowych <code>GLuint</code> pozwalają wykryć użycie po zniszczeniu.',
                    'RHI nie musi być pełną abstrakcją — wystarczy cienka warstwa na to, co realnie się zmienia.',
                    'FrameContext niesie macierze, czas i parametry wspólne dla wszystkich passów.',
                    'Każdy pass powinien dać się wyłączyć i zmierzyć osobno.',
                ]],
            ],
        ],
        [
            'id' => 'zarzadzanie-zasobami',
            'title' => 'Zarządzanie zasobami i RAII',
            'summary' => 'Pule, liczniki referencji, leniwe ładowanie i hot reload.',
            'minutes' => 32,
            'xp' => 65,
            'objectives' => [
                'Zbudować pulę zasobów z licznikami referencji',
                'Zapewnić deterministyczne zwalnianie przez RAII',
                'Obsłużyć leniwe ładowanie i przeładowanie',
            ],
            'keywords' => ['resource pool', 'RAII', 'shared_ptr', 'hot reload', 'handle', 'cache'],
            'files' => ['src/assets/ResourcePool.h', 'src/assets/AssetManager.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Tekstury i siatki mogą być współdzielone przez wiele obiektów. Zamiast ładować ten sam plik wielokrotnie, trzymamy je w puli pod kluczem (ścieżką lub hashem). Licznik referencji decyduje, kiedy zwolnić zasób GPU.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/assets/ResourcePool.h', 'code' => <<<'CPP'
#pragma once
#include <memory>
#include <string>
#include <unordered_map>

template <typename T>
class ResourcePool {
public:
    using Ptr = std::shared_ptr<T>;

    template <typename Loader>
    Ptr get(const std::string& key, Loader&& loader) {
        auto it = m_cache.find(key);
        if (it != m_cache.end()) {
            if (auto existing = it->second.lock()) {
                return existing; // zasób wciąż żyje — współdziel
            }
        }

        Ptr resource = loader(key);
        m_cache[key] = resource;
        return resource;
    }

    void reload(const std::string& key) {
        auto it = m_cache.find(key);
        if (it != m_cache.end()) {
            it->second.reset(); // następne get() wczyta od nowa
        }
    }

    size_t alive() const {
        size_t count = 0;
        for (const auto& [key, weak] : m_cache) {
            if (!weak.expired()) ++count;
        }
        return count;
    }

private:
    std::unordered_map<std::string, std::weak_ptr<T>> m_cache;
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Zasób GPU z RAII', 'code' => <<<'CPP'
class Texture {
public:
    explicit Texture(const std::string& path) {
        int w = 0, h = 0, c = 0;
        unsigned char* data = stbi_load(path.c_str(), &w, &h, &c, 4);
        if (!data) throw std::runtime_error("Nie wczytano " + path);

        glCreateTextures(GL_TEXTURE_2D, 1, &m_id);
        glTextureStorage2D(m_id, 1, GL_SRGB8_ALPHA8, w, h);
        glTextureSubImage2D(m_id, 0, 0, 0, w, h, GL_RGBA, GL_UNSIGNED_BYTE, data);
        glTextureParameteri(m_id, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
        glTextureParameteri(m_id, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
        glGenerateTextureMipmap(m_id);

        stbi_image_free(data);
    }

    ~Texture() { if (m_id) glDeleteTextures(1, &m_id); }
    Texture(const Texture&) = delete;
    Texture& operator=(const Texture&) = delete;

    GLuint id() const { return m_id; }

private:
    GLuint m_id = 0;
};
CPP],
                ['type' => 'image', 'src' => 'assets/img/zarzadzanie-zasobami.svg', 'alt' => 'Pula zasobów z uchwytami i licznikami referencji', 'caption' => 'Jeden plik, jeden zasób GPU, wiele obiektów korzystających z tego samego uchwytu.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Zwalnianie w kontekście', 'html' => 'Obiekty OpenGL można usuwać tylko przy aktywnym kontekście. Jeśli zasób żyje w <code>shared_ptr</code>, jego destruktor może odpalić się w dowolnym wątku — zaplanuj kolejkowanie usuwania na wątek renderujący.'],
                ['type' => 'list', 'items' => [
                    'Klucz zasobu to znormalizowana ścieżka lub hash treści.',
                    '<code>weak_ptr</code> w cache pozwala zasobowi zniknąć, gdy nikt go nie używa.',
                    'Hot reload: zatrzymaj referencje, przeładuj, podmień uchwyt w materiałach.',
                    'Nie ładuj wszystkiego na start — leniwe ładowanie skraca czas uruchomienia.',
                ]],
            ],
        ],
        [
            'id' => 'optymalizacja',
            'title' => 'Systematyczna optymalizacja',
            'summary' => 'Overdraw, stan, batching i budżet klatki.',
            'minutes' => 32,
            'xp' => 65,
            'objectives' => [
                'Zmniejszyć overdraw i liczbę zmian stanu',
                'Ustalić budżet klatki i priorytety',
                'Weryfikować zmiany pomiarami',
            ],
            'keywords' => ['optimization', 'overdraw', 'state changes', 'batching', 'frame budget'],
            'files' => ['docs/optimization.md', 'src/Profiler.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Optymalizacja to nie seria trików, lecz proces: zmierz, znajdź wąskie gardło, zmień jedną rzecz, zmierz ponownie. Budżet klatki przy 60 FPS to 16,6 ms — podziel go świadomie między cienie, geometrię, oświetlenie i post-processing.'],
                ['type' => 'table', 'headers' => ['Obszar', 'Typowy koszt', 'Pierwsze działania'], 'rows' => [
                    ['Cienie', '10–30%', 'mniejsza rozdzielczość, CSM, cache statycznych'],
                    ['G-buffer / geometria', '20–35%', 'culling, LOD, mniej atrybutów'],
                    ['Oświetlenie', '15–35%', 'clustered lighting, mniej świateł'],
                    ['Post-processing', '10–25%', 'łączenie passów, half-res blur'],
                    ['Overdraw', 'zmienny', 'sortowanie, early-Z, mniej przezroczystości'],
                ]],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Redukcja zmian stanu', 'code' => <<<'CPP'
// Zamiast:
// for (auto& object : objects) {
//     glUseProgram(object.shader);
//     glBindVertexArray(object.vao);
//     glBindTextureUnit(0, object.texture);
//     glDrawElements(...);
// }

// Grupuj po programie i VAO, tekstury wiąż przez bindless lub sortuj po materiale.
std::sort(drawList.begin(), drawList.end(), [](const DrawItem& a, const DrawItem& b) {
    if (a.program != b.program) return a.program < b.program;
    if (a.vao != b.vao) return a.vao < b.vao;
    return a.material < b.material;
});

GLuint currentProgram = 0;
for (const DrawItem& item : drawList) {
    if (item.program != currentProgram) {
        currentProgram = item.program;
        glUseProgram(currentProgram);
    }
    item.draw();
}
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Budżet klatki', 'code' => <<<'CPP'
constexpr double TARGET_FPS = 60.0;
constexpr double FRAME_BUDGET_MS = 1000.0 / TARGET_FPS; // 16.67 ms

struct FrameBudget {
    double shadow = 2.5;
    double gbuffer = 4.0;
    double lighting = 5.0;
    double post = 3.0;
    double reserve = FRAME_BUDGET_MS - (shadow + gbuffer + lighting + post);
};
CPP],
                ['type' => 'image', 'src' => 'assets/img/optymalizacja.svg', 'alt' => 'Mapa cieplna overdraw na scenie', 'caption' => 'Overdraw pokazuje, ile razy każdy piksel został zamalowany. Czerwone obszary to najlepsi kandydaci do optymalizacji.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Zmieniaj jedną rzecz naraz', 'html' => 'Jeśli wprowadzisz trzy optymalizacje równocześnie, nie dowiesz się, która pomogła, a która zaszkodziła. Notuj wyniki pomiarów razem z wersją kodu.'],
                ['type' => 'list', 'items' => [
                    'Rysuj nieprzezroczyste obiekty od przodu, aby wykorzystać early-Z.',
                    'Zmniejszaj precyzję formatów tam, gdzie to niewidoczne (np. 10-bit kolor).',
                    'Cache’uj niezmienne passy (cienie statyczne, IBL) między klatkami.',
                    'Testuj na sprzęcie docelowym — laptop z integrą to nie benchmark.',
                ]],
            ],
        ],
        [
            'id' => 'projekt-koncowy',
            'title' => 'Projekt końcowy: kompletny renderer',
            'summary' => 'Połączenie PBR, cieni, post-processingu i GPU-driven w jedną całość.',
            'minutes' => 40,
            'xp' => 80,
            'objectives' => [
                'Złożyć wszystkie moduły w spójny potok',
                'Ustalić kolejność passów i zależności',
                'Przygotować projekt do dalszego rozwoju',
            ],
            'keywords' => ['final project', 'pipeline', 'PBR', 'shadows', 'post-processing', 'GPU-driven'],
            'files' => ['src/main.cpp', 'src/renderer/Renderer.cpp', 'CMakeLists.txt'],
            'content' => [
                ['type' => 'p', 'html' => 'Projekt końcowy łączy wszystko: scenę PBR oświetloną światłem kierunkowym i punktowym, cienie kaskadowe, G-buffer, SSAO, bloom, tonemapping i opcjonalny GPU-driven culling. Kolejność passów wynika z zależności zasobów.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Kolejność passów w klatce', 'code' => <<<'CPP'
void Renderer::renderFrame(const Scene& scene, const FrameContext& frame) {
    // 1. Cienie kaskadowe (depth only)
    m_shadowPass.execute(*m_rhi, scene, frame);

    // 2. G-buffer: albedo, normalne, materiał, głębia
    m_gbufferPass.execute(*m_rhi, scene, frame);

    // 3. SSAO z G-buffera (half-res + blur)
    m_ssaoPass.execute(*m_rhi, scene, frame);

    // 4. Oświetlenie deferred + IBL
    m_lightingPass.execute(*m_rhi, scene, frame);

    // 5. Przezroczystość i cząstki w forwardzie
    m_forwardPass.execute(*m_rhi, scene, frame);

    // 6. Bloom z HDR
    m_bloomPass.execute(*m_rhi, scene, frame);

    // 7. Kompozycja, tonemapping, FXAA, winieta
    m_compositePass.execute(*m_rhi, scene, frame);

    // 8. Prezentacja na ekran
    m_presentPass.execute(*m_rhi, scene, frame);
}
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Struktura projektu', 'code' => <<<'CPP'
glquest-final/
├─ CMakeLists.txt
├─ vcpkg.json
├─ assets/
│  ├─ models/
│  ├─ textures/
│  ├─ env/
│  └─ shaders/
└─ src/
   ├─ main.cpp
   ├─ core/          Application, Window, Input, Time
   ├─ scene/         Scene, Node, Camera, Light
   ├─ assets/        AssetManager, Mesh, Texture, Material
   ├─ renderer/      Renderer, RHI, RenderGraph, passes/
   └─ ui/            DebugOverlay, Stats
CPP],
                ['type' => 'table', 'headers' => ['Pass', 'Wejście', 'Wyjście'], 'rows' => [
                    ['Shadow', 'scena, światło', 'głębia kaskad'],
                    ['G-buffer', 'scena, kamera', 'albedo, normalna, materiał, głębia'],
                    ['SSAO', 'normalna, głębia', 'współczynnik zasłonięcia'],
                    ['Lighting', 'G-buffer, cienie, IBL', 'kolor HDR'],
                    ['Forward', 'przezroczyste, cząstki', 'kolor HDR'],
                    ['Bloom', 'kolor HDR', 'poświata'],
                    ['Composite', 'HDR, bloom, SSAO', 'kolor LDR'],
                ]],
                ['type' => 'image', 'src' => 'assets/img/projekt-koncowy.svg', 'alt' => 'Kompletna scena 3D z oświetleniem, cieniami i odbiciami', 'caption' => 'Efekt końcowy: PBR, cienie kaskadowe, SSAO, bloom i post-processing w jednym potoku.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Co dalej', 'html' => 'Dalszy rozwój to najczęściej: animacje szkieletowe, system cząstek oparty o compute, streaming terenu, temporalne wygładzanie (TAA) i wsparcie dla wielu API przez RHI. Fundamenty masz już gotowe.'],
                ['type' => 'list', 'items' => [
                    'Zacznij od poprawnego obrazu, optymalizuj dopiero potem.',
                    'Każdy pass powinien mieć własny timer i możliwość wyłączenia.',
                    'Zapisz konfigurację (rozdzielczości, liczbę kaskad, jakość) w pliku JSON.',
                    'Regularnie rób przechwycenia w RenderDoc — łapią regresje wizualne.',
                ]],
            ],
        ],
    ],
];
