<?php

declare(strict_types=1);

return [
    'id' => 'potok',
    'title' => 'Potok graficzny i GLSL',
    'subtitle' => 'Etapy potoku, język shaderów, tekstury i framebuffery',
    'description' => 'Przejdź przez wszystkie etapy potoku OpenGL 4.6: od wierzchołków, przez teselację i rasteryzację, po fragmenty. Opanuj GLSL 4.60, próbkowanie tekstur i renderowanie do tekstury.',
    'outcome' => 'Rozumiesz, co dzieje się z wierzchołkiem na każdym etapie, i potrafisz pisać własne shadery oraz renderować scenę do tekstury.',
    'level' => 'Początkujący',
    'color' => '#22d3ee',
    'icon' => 'gpu',
    'image' => 'assets/img/mod-potok.svg',
    'standard' => 'opengl',
    'stack' => ['GLSL 4.60', 'FBO', 'MRT', 'sRGB'],
    'lessons' => [
        [
            'id' => 'potok-graficzny',
            'title' => 'Potok graficzny od wierzchołka do piksela',
            'summary' => 'Programowalne i stałe etapy, clipping, rasteryzacja oraz wczesny test głębi.',
            'minutes' => 20,
            'xp' => 45,
            'objectives' => [
                'Wymienić etapy potoku w kolejności',
                'Wiedzieć, które etapy są programowalne',
                'Rozumieć clipping, perspektywę i rasteryzację',
            ],
            'keywords' => ['vertex shader', 'tessellation', 'geometry shader', 'rasteryzacja', 'early-z'],
            'files' => ['docs/pipeline.md'],
            'content' => [
                ['type' => 'p', 'html' => 'Potok OpenGL to taśma produkcyjna. Dane wierzchołków wchodzą z VBO, przechodzą przez programowalne etapy i kończą jako kolor piksela w framebufferze. Każdy etap ma własne wejście i wyjście, a sterownik może je równolegle uruchamiać na tysiącach rdzeni GPU.'],
                ['type' => 'image', 'src' => 'assets/img/potok-graficzny.svg', 'alt' => 'Diagram etapów potoku graficznego OpenGL', 'caption' => 'Etapy programowalne: vertex, tessellation (opcjonalnie), geometry (opcjonalnie) i fragment. Rasteryzacja oraz blending są stałe.'],
                ['type' => 'table', 'headers' => ['Etap', 'Wejście', 'Wyjście', 'Programowalny'], 'rows' => [
                    ['Vertex shader', 'atrybuty, uniformy', '<code>gl_Position</code>, varying', 'tak'],
                    ['Tessellation', 'patch, kontroler', 'nowe wierzchołki powierzchni', 'tak'],
                    ['Geometry shader', 'prymityw', '0..N nowych prymitywów', 'tak'],
                    ['Primitive assembly', 'wierzchołki', 'trójkąty, linie, punkty', 'nie'],
                    ['Clipping', 'prymitywy w clip space', 'przycięte prymitywy', 'nie'],
                    ['Rasteryzacja', 'trójkąt w NDC', 'fragmenty + interpolacja', 'nie'],
                    ['Fragment shader', 'varying, tekstury', 'kolor, głębia, maski', 'tak'],
                    ['Blending', 'kolor źródła i celu', 'piksel framebuffera', 'konfigurowalny'],
                ]],
                ['type' => 'p', 'html' => 'Wierzchołek jest w przestrzeni <strong>clip</strong> po pomnożeniu przez macierze. GPU dzieli go przez <code>w</code>, otrzymuje <strong>NDC</strong>, a rasteryzator zamienia trójkąt na fragmenty. Współrzędne barycentryczne służą do interpolacji atrybutów — dlatego kolor w środku trójkąta jest mieszanką kolorów wierzchołków.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Kolejność wywołań w ramce', 'code' => <<<'CPP'
// 1. Aktualizacja uniformów i buforów
shader.set("uViewProjection", viewProjection);
glNamedBufferSubData(instanceBuffer, 0, sizeof(instances), instances);

// 2. Stan potoku
glEnable(GL_DEPTH_TEST);
glDepthFunc(GL_LEQUAL);
glEnable(GL_CULL_FACE);
glCullFace(GL_BACK);
glFrontFace(GL_CCW);

// 3. Rysowanie
glBindVertexArray(vao);
shader.use();
glDrawElementsInstanced(GL_TRIANGLES, indexCount, GL_UNSIGNED_INT, nullptr, instanceCount);
CPP],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Early-Z oszczędza fragmenty', 'html' => 'Jeśli fragment shader nie zapisuje <code>gl_FragDepth</code> ani nie odrzuca fragmentów przez <code>discard</code>, sterownik może wykonać test głębi przed cieniowaniem. Rysuj od najbliższych obiektów, aby wykorzystać early-Z.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Kolejność ma znaczenie', 'html' => 'Włączanie <code>GL_BLEND</code> wyłącza early-Z dla przezroczystych obiektów. Przezroczystość rysuj po nieprzezroczystej scenie i sortuj od tyłu do przodu.'],
                ['type' => 'list', 'items' => [
                    'Teselacja i geometry shader są opcjonalne — większość scen ich nie potrzebuje.',
                    'Clip space to jeszcze nie ekran: <code>glViewport</code> mapuje NDC na piksele.',
                    'Rasteryzator interpoluje perspektywicznie, dzieląc atrybuty przez <code>w</code>.',
                    'Każde wywołanie rysowania przechodzi przez potok od nowa — nie ma stanu „między klatkami”.',
                ]],
            ],
        ],
        [
            'id' => 'glsl-jezyk',
            'title' => 'GLSL 4.60: typy, kwalifikatory i uniform blocks',
            'summary' => 'Składnia shaderów, layout, struct, UBO i funkcje wbudowane.',
            'minutes' => 24,
            'xp' => 45,
            'objectives' => [
                'Deklarować wejścia, wyjścia i uniformy z layoutami',
                'Używać UBO do pakietowania danych per scena',
                'Pisać własne funkcje i struktury w GLSL',
            ],
            'keywords' => ['GLSL', 'layout', 'uniform block', 'std140', 'struct', 'texture'],
            'files' => ['shaders/common.glsl', 'shaders/pbr.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'GLSL wygląda jak C, ale ma wbudowane typy wektorowe i macierzowe. Shader wierzchołkowy operuje na jednym wierzchołku, fragmentów — na jednym fragmencie. Nie ma wskaźników ani alokacji pamięci; wszystko musi być znane przy kompilacji.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/common.glsl — typy i funkcje', 'code' => <<<'GLSL'
#version 460 core

struct Material {
    vec3  albedo;
    float roughness;
    float metallic;
    vec3  emissive;
};

uniform Material uMaterial;

vec3 fresnelSchlick(float cosTheta, vec3 f0) {
    return f0 + (1.0 - f0) * pow(clamp(1.0 - cosTheta, 0.0, 1.0), 5.0);
}

float distributionGGX(vec3 n, vec3 h, float roughness) {
    float a  = roughness * roughness;
    float a2 = a * a;
    float ndh = max(dot(n, h), 0.0);
    float denom = ndh * ndh * (a2 - 1.0) + 1.0;
    return a2 / max(3.14159265 * denom * denom, 1e-6);
}
GLSL],
                ['type' => 'p', 'html' => 'Uniform block przenosi całą grupę danych jednym wywołaniem i pozwala dzielić ją między programy. Układ <code>std140</code> ma ścisłe reguły wyrównania: <code>vec3</code> zajmuje 16 bajtów, a tablica struktur zaczyna się od wielokrotności 16.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/pbr.frag — UBO', 'code' => <<<'GLSL'
#version 460 core

layout (std140, binding = 0) uniform FrameData {
    mat4  view;
    mat4  projection;
    vec3  cameraPosition;
    float time;
    vec4  clipPlanes;
};

layout (std140, binding = 1) uniform LightData {
    vec4 position;   // xyz + typ
    vec4 color;      // rgb + intensywność
    vec4 direction;  // xyz + kąt spot
};

layout (binding = 0) uniform sampler2D uAlbedo;
layout (binding = 1) uniform sampler2D uNormal;
layout (binding = 2) uniform sampler2D uRoughnessMetal;

in vec3 vWorldPos;
in vec3 vNormal;
in vec2 vUv;
out vec4 fragColor;
GLSL],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Aktualizacja UBO po stronie CPU', 'code' => <<<'CPP'
struct FrameData {
    glm::mat4 view;
    glm::mat4 projection;
    glm::vec4 cameraPosition; // xyz + padding
    glm::vec4 time;           // x + padding
    glm::vec4 clipPlanes;
};

FrameData frame{};
frame.view = view;
frame.projection = projection;
frame.cameraPosition = glm::vec4(cameraPos, 1.0f);
frame.time.x = static_cast<float>(glfwGetTime());

glNamedBufferSubData(frameUbo, 0, sizeof(FrameData), &frame);
glBindBufferBase(GL_UNIFORM_BUFFER, 0, frameUbo);
CPP],
                ['type' => 'image', 'src' => 'assets/img/glsl-jezyk.svg', 'alt' => 'Panel kodu GLSL z deklaracjami i funkcjami', 'caption' => 'Struktury i funkcje w GLSL działają jak w C++ — bez rekurencji i bez dynamicznej pamięci.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Kwalifikatory', 'html' => '<code>in</code> to wejście, <code>out</code> wyjście, <code>uniform</code> dane stałe per draw, <code>buffer</code> pamięć SSBO, <code>const</code> wartość kompilowaną. W shaderze fragmentów <code>flat</code> wyłącza interpolację, a <code>centroid</code> poprawia próbkowanie na krawędziach.'],
                ['type' => 'list', 'items' => [
                    'GLSL nie ma niejawnych konwersji między <code>int</code> i <code>float</code> — pisz <code>float(i)</code>.',
                    'Funkcje muszą być zadeklarowane przed użyciem; brak rekurencji.',
                    '<code>mod</code>, <code>mix</code>, <code>smoothstep</code>, <code>clamp</code> i <code>step</code> to najczęściej używane funkcje.',
                    'Do debugowania użyj <code>fragColor = vec4(vNormal * 0.5 + 0.5, 1.0)</code> — zobaczysz kierunki normalnych.',
                ]],
            ],
        ],
        [
            'id' => 'tekstury-w-shaderach',
            'title' => 'Tekstury w shaderach: UV, samplery i sRGB',
            'summary' => 'texture(), texelFetch, textureLod, adresowanie i przestrzeń kolorów.',
            'minutes' => 22,
            'xp' => 50,
            'objectives' => [
                'Próbkować teksturę przez sampler2D',
                'Dobierać filtrowanie i adresowanie do zastosowania',
                'Poprawnie obsługiwać sRGB i mipmapy',
            ],
            'keywords' => ['sampler2D', 'texture', 'texelFetch', 'sRGB', 'mipmapy', 'wrapping'],
            'files' => ['shaders/textured.frag', 'src/Texture.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Tekstura to tablica pikseli na GPU. W shaderze widzisz ją jako <code>sampler2D</code>, a odczyt wykonujesz funkcją <code>texture</code>. Współrzędne UV są znormalizowane: <code>(0,0)</code> to lewy dolny róg, <code>(1,1)</code> prawy górny.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/textured.frag', 'code' => <<<'GLSL'
#version 460 core

layout (binding = 0) uniform sampler2D uAlbedo;
layout (binding = 1) uniform sampler2D uDetail;

in vec2 vUv;
in vec3 vNormal;
out vec4 fragColor;

void main() {
    vec3 base   = texture(uAlbedo, vUv).rgb;
    vec3 detail = texture(uDetail, vUv * 4.0).rgb;
    vec3 color  = base * mix(vec3(1.0), detail, 0.35);

    fragColor = vec4(color, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'Mipmapy to coraz mniejsze kopie tekstury. Bez nich dalekie powierzchnie migoczą. <code>GL_LINEAR_MIPMAP_LINEAR</code> łączy filtrowanie liniowe z interpolacją między poziomami — to domyślny wybór dla większości materiałów.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Tworzenie tekstury 2D (DSA)', 'code' => <<<'CPP'
GLuint texture = 0;
glCreateTextures(GL_TEXTURE_2D, 1, &texture);
glTextureStorage2D(texture, levels, GL_RGBA8, width, height);
glTextureSubImage2D(texture, 0, 0, 0, width, height,
                    GL_RGBA, GL_UNSIGNED_BYTE, pixels);

glTextureParameteri(texture, GL_TEXTURE_WRAP_S, GL_REPEAT);
glTextureParameteri(texture, GL_TEXTURE_WRAP_T, GL_REPEAT);
glTextureParameteri(texture, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
glTextureParameteri(texture, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
glTextureParameterf(texture, GL_TEXTURE_MAX_ANISOTROPY, 8.0f);
glGenerateTextureMipmap(texture);

glBindTextureUnit(0, texture);
CPP],
                ['type' => 'image', 'src' => 'assets/img/tekstury-w-shaderach.svg', 'alt' => 'Szachownica UV na pochylonej płaszczyźnie', 'caption' => 'Współrzędne UV można skalować i przesuwać — tak powstają detale, animacje i atlasowanie.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'sRGB a dane', 'html' => 'Tekstury koloru ładuj do formatu <code>GL_SRGB8_ALPHA8</code>, a normalne, roughness i metallic do <code>GL_RGBA8</code>. Pomylenie przestrzeni kolorów daje zbyt ciemne lub zbyt jasne materiały.'],
                ['type' => 'table', 'headers' => ['Funkcja', 'Zastosowanie'], 'rows' => [
                    ['<code>texture</code>', 'normalne próbkowanie z filtrowaniem i mipmapami'],
                    ['<code>textureLod</code>', 'wymuszenie poziomu mipmapy (np. blur w shaderze)'],
                    ['<code>texelFetch</code>', 'odczyt dokładnego texela bez filtrowania'],
                    ['<code>textureSize</code>', 'rozmiar tekstury dla efektów zależnych od rozdzielczości'],
                    ['<code>textureGrad</code>', 'własne gradienty przy niestandardowym mapowaniu'],
                ]],
                ['type' => 'list', 'items' => [
                    'Dla tekstur HDR używaj <code>GL_RGBA16F</code> lub <code>GL_R11F_G11F_B10F</code>.',
                    'Anizotropia poprawia jakość podglądu pod kątem — ustaw maksimum wspierane przez GPU.',
                    'Po <code>glGenerateTextureMipmap</code> tekstura musi mieć pełny łańcuch poziomów.',
                    'Jeśli używasz atlasu, pamiętaj o odstępach (padding), aby mipmapy nie mieszały sąsiednich kafli.',
                ]],
            ],
        ],
        [
            'id' => 'framebuffery-podstawy',
            'title' => 'Framebuffery i render-to-texture',
            'summary' => 'Własny FBO, załączniki koloru i głębi, MRT oraz pełnoekranowy quad.',
            'minutes' => 26,
            'xp' => 50,
            'objectives' => [
                'Utworzyć kompletny framebuffer z załącznikami',
                'Renderować scenę do tekstury',
                'Narysować wynik na ekranie przez fullscreen quad',
            ],
            'keywords' => ['FBO', 'render-to-texture', 'MRT', 'depth attachment', 'fullscreen quad'],
            'files' => ['src/Framebuffer.h', 'src/Framebuffer.cpp', 'shaders/fullscreen.vert'],
            'content' => [
                ['type' => 'p', 'html' => 'Domyślny framebuffer to okno. Własny <strong>FBO</strong> pozwala renderować do tekstur, a potem użyć ich jako wejścia kolejnego etapu: cieni, bloomu, SSAO albo deferred shadingu. To fundament post-processingu.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Framebuffer.h', 'code' => <<<'CPP'
#pragma once
#include <GL/glew.h>

class Framebuffer {
public:
    Framebuffer() = default;
    ~Framebuffer() {
        if (m_fbo) glDeleteFramebuffers(1, &m_fbo);
        if (m_color) glDeleteTextures(1, &m_color);
        if (m_depth) glDeleteRenderbuffers(1, &m_depth);
    }

    void create(int width, int height, bool withDepth = true);
    void resize(int width, int height);
    void bind() const { glBindFramebuffer(GL_FRAMEBUFFER, m_fbo); }
    void unbind() const { glBindFramebuffer(GL_FRAMEBUFFER, 0); }
    GLuint colorTexture() const { return m_color; }
    int width() const { return m_width; }
    int height() const { return m_height; }

private:
    GLuint m_fbo = 0, m_color = 0, m_depth = 0;
    int m_width = 0, m_height = 0;
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Framebuffer.cpp', 'code' => <<<'CPP'
void Framebuffer::create(int width, int height, bool withDepth) {
    m_width = width;
    m_height = height;

    glCreateTextures(GL_TEXTURE_2D, 1, &m_color);
    glTextureStorage2D(m_color, 1, GL_RGBA16F, width, height);
    glTextureParameteri(m_color, GL_TEXTURE_MIN_FILTER, GL_LINEAR);
    glTextureParameteri(m_color, GL_TEXTURE_MAG_FILTER, GL_LINEAR);

    glCreateFramebuffers(1, &m_fbo);
    glNamedFramebufferTexture(m_fbo, GL_COLOR_ATTACHMENT0, m_color, 0);

    if (withDepth) {
        glCreateRenderbuffers(1, &m_depth);
        glNamedRenderbufferStorage(m_depth, GL_DEPTH_COMPONENT24, width, height);
        glNamedFramebufferRenderbuffer(m_fbo, GL_DEPTH_ATTACHMENT, GL_RENDERBUFFER, m_depth);
    }

    GLenum status = glCheckNamedFramebufferStatus(m_fbo, GL_FRAMEBUFFER);
    if (status != GL_FRAMEBUFFER_COMPLETE) {
        std::fprintf(stderr, "FBO incomplete: 0x%04X\n", status);
    }
}
CPP],
                ['type' => 'p', 'html' => 'Renderowanie do tekstury to trzy kroki: zwiąż FBO, ustaw <code>glViewport</code> na rozmiar tekstury i wyczyść ją. Po scenie wróć do framebuffera 0 i narysuj pełnoekranowy trójkąt z samplerem.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Pass do tekstury i z powrotem', 'code' => <<<'CPP'
// Pass 1 — scena do tekstury
framebuffer.bind();
glViewport(0, 0, framebuffer.width(), framebuffer.height());
glClearColor(0.02f, 0.04f, 0.03f, 1.0f);
glClear(GL_COLOR_BUFFER_BIT | GL_DEPTH_BUFFER_BIT);
scene.render(camera);

// Pass 2 — pełny ekran
glBindFramebuffer(GL_FRAMEBUFFER, 0);
glViewport(0, 0, windowWidth, windowHeight);
glClear(GL_COLOR_BUFFER_BIT);
glDisable(GL_DEPTH_TEST);
postShader.use();
glBindTextureUnit(0, framebuffer.colorTexture());
glBindVertexArray(emptyVao);
glDrawArrays(GL_TRIANGLES, 0, 3);
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/fullscreen.vert', 'code' => <<<'GLSL'
#version 460 core

out vec2 vUv;

void main() {
    // Trójkąt pokrywający ekran bez bufora wierzchołków.
    vec2 pos = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
    vUv = pos;
    gl_Position = vec4(pos * 2.0 - 1.0, 0.0, 1.0);
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/framebuffery-podstawy.svg', 'alt' => 'Diagram sceny renderowanej do FBO i wyświetlanej na ekranie', 'caption' => 'Scena trafia do tekstury, a prosty shader wyświetla ją na ekranie. Ten schemat napędza cały post-processing.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'MRT jednym passem', 'html' => 'Do <code>GL_COLOR_ATTACHMENT0..N</code> podłącz kilka tekstur i wywołaj <code>glNamedFramebufferDrawBuffers</code>. W shaderze fragmentów zadeklaruj wiele wyjść: <code>layout(location = 0) out vec4 gAlbedo;</code> itd.'],
                ['type' => 'list', 'items' => [
                    'Po zmianie rozmiaru okna przebuduj tekstury FBO — inaczej obraz się rozciągnie.',
                    'Głębię można trzymać jako teksturę (<code>GL_DEPTH_COMPONENT24</code>), jeśli chcesz ją próbkować.',
                    'Pełnoekranowy trójkąt jest szybszy niż quad z dwóch trójkątów i nie wymaga VBO.',
                    'Pamiętaj o <code>glDisable(GL_DEPTH_TEST)</code> przy rysowaniu fullscreen quada.',
                ]],
            ],
        ],
    ],
];
