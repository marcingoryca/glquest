/* GLQuest — ściągawka: projekt, API, GLSL, macierze i debug */

import { icon } from '../icons.js';
import { attachCopyButtons, escapeHtml } from '../util.js';
import { mountContent, renderContent } from '../lesson-content.js';

const CMAKE = `cmake_minimum_required(VERSION 3.25)
project(glquest LANGUAGES CXX)

set(CMAKE_CXX_STANDARD 20)
set(CMAKE_CXX_STANDARD_REQUIRED ON)

find_package(glfw3 CONFIG REQUIRED)
find_package(GLEW REQUIRED)
find_package(glm CONFIG REQUIRED)
find_package(assimp CONFIG REQUIRED)
find_package(stb CONFIG REQUIRED)

add_executable(glquest
    src/main.cpp
    src/Shader.cpp
    src/Camera.cpp
)

target_include_directories(glquest PRIVATE src)
target_link_libraries(glquest PRIVATE
    glfw
    GLEW::GLEW
    glm::glm
    assimp::assimp
    stb::stb
)

if (WIN32)
    target_compile_options(glquest PRIVATE /W4 /permissive-)
endif()`;

const VCPKG = `{
  "name": "glquest",
  "version": "1.0.0",
  "dependencies": [
    "glfw3",
    "glew",
    "glm",
    "assimp",
    "stb"
  ]
}`;

const MAIN = `#include <glad/gl.h>          // albo <GL/glew.h> — zależnie od loadera
#define GLFW_INCLUDE_NONE
#include <GLFW/glfw3.h>
#include <glm/glm.hpp>
#include <cstdio>

static void onGlError(GLenum source, GLenum type, GLuint id,
                      GLenum severity, GLsizei, const GLchar* message,
                      const void*) {
    if (severity == GL_DEBUG_SEVERITY_NOTIFICATION) return;
    std::fprintf(stderr, "[GL %u] %s\\n", id, message);
}

int main() {
    if (!glfwInit()) return 1;

    glfwWindowHint(GLFW_CONTEXT_VERSION_MAJOR, 4);
    glfwWindowHint(GLFW_CONTEXT_VERSION_MINOR, 6);
    glfwWindowHint(GLFW_OPENGL_PROFILE, GLFW_OPENGL_CORE_PROFILE);
    glfwWindowHint(GLFW_OPENGL_DEBUG_CONTEXT, GLFW_TRUE);

    GLFWwindow* window = glfwCreateWindow(1280, 720, "GLQuest", nullptr, nullptr);
    if (!window) { glfwTerminate(); return 1; }
    glfwMakeContextCurrent(window);
    glfwSwapInterval(1);

    if (!gladLoadGL(glfwGetProcAddress)) return 1;

    glEnable(GL_DEBUG_OUTPUT);
    glEnable(GL_DEBUG_OUTPUT_SYNCHRONOUS);
    glDebugMessageCallback(onGlError, nullptr);

    std::printf("OpenGL %s | GLSL %s\\n",
        glGetString(GL_VERSION), glGetString(GL_SHADING_LANGUAGE_VERSION));

    while (!glfwWindowShouldClose(window)) {
        glfwPollEvents();
        int width, height;
        glfwGetFramebufferSize(window, &width, &height);
        glViewport(0, 0, width, height);
        glClearColor(0.03f, 0.04f, 0.05f, 1.0f);
        glClear(GL_COLOR_BUFFER_BIT | GL_DEPTH_BUFFER_BIT);
        glfwSwapBuffers(window);
    }

    glfwDestroyWindow(window);
    glfwTerminate();
    return 0;
}`;

const SHADER = `#pragma once
#include <glm/glm.hpp>
#include <string>

class Shader {
public:
    Shader() = default;
    ~Shader() { if (m_program) glDeleteProgram(m_program); }

    bool load(const char* vertexPath, const char* fragmentPath);
    void use() const { glUseProgram(m_program); }

    void set(const char* name, int value) const
    { glProgramUniform1i(m_program, location(name), value); }
    void set(const char* name, float value) const
    { glProgramUniform1f(m_program, location(name), value); }
    void set(const char* name, const glm::vec3& v) const
    { glProgramUniform3fv(m_program, location(name), 1, &v.x); }
    void set(const char* name, const glm::mat4& m) const
    { glProgramUniformMatrix4fv(m_program, location(name), 1, GL_FALSE, &m[0][0]); }

    GLuint id() const { return m_program; }

private:
    GLint location(const char* name) const
    { return glGetUniformLocation(m_program, name); }

    GLuint compile(GLenum type, const std::string& source) const;
    GLuint m_program = 0;
};`;

const DSA = `// Tekstura 2D bez wiązania obiektu (DSA, OpenGL 4.6)
GLuint texture;
glCreateTextures(GL_TEXTURE_2D, 1, &texture);
glTextureStorage2D(texture, levels, GL_RGBA8, width, height);
glTextureSubImage2D(texture, 0, 0, 0, width, height,
                    GL_RGBA, GL_UNSIGNED_BYTE, pixels);
glTextureParameteri(texture, GL_TEXTURE_MIN_FILTER, GL_LINEAR_MIPMAP_LINEAR);
glTextureParameteri(texture, GL_TEXTURE_MAG_FILTER, GL_LINEAR);
glGenerateTextureMipmap(texture);

// Podpięcie do jednostki 0 bez glActiveTexture/glBindTexture
glBindTextureUnit(0, texture);

// Bufor + VAO również w stylu DSA
GLuint vbo, vao;
glCreateBuffers(1, &vbo);
glNamedBufferData(vbo, size, data, GL_STATIC_DRAW);
glCreateVertexArrays(1, &vao);
glVertexArrayVertexBuffer(vao, 0, vbo, 0, sizeof(Vertex));
glVertexArrayAttribFormat(vao, 0, 3, GL_FLOAT, GL_FALSE, offsetof(Vertex, position));
glVertexArrayAttribBinding(vao, 0, 0);
glEnableVertexArrayAttrib(vao, 0);`;

const GLSL_BASIC = `#version 460 core

layout (location = 0) in vec3 aPosition;
layout (location = 1) in vec2 aUv;

uniform mat4 uModel;
uniform mat4 uView;
uniform mat4 uProjection;

out vec2 vUv;

void main() {
    vUv = aUv;
    gl_Position = uProjection * uView * uModel * vec4(aPosition, 1.0);
}`;

const GLSL_FRAG = `#version 460 core

in vec2 vUv;
out vec4 fragColor;

uniform sampler2D uAlbedo;
uniform vec3 uLightDir;

void main() {
    vec3 albedo = texture(uAlbedo, vUv).rgb;
    float ndl = max(dot(normalize(vec3(0.0, 1.0, 0.0)), -uLightDir), 0.0);
    fragColor = vec4(albedo * (0.15 + 0.85 * ndl), 1.0);
}`;

const GLSL_PBR = `// GGX / Cook-Torrance — rdzeń shadera PBR
float distributionGGX(vec3 N, vec3 H, float roughness) {
    float a  = roughness * roughness;
    float a2 = a * a;
    float ndh = max(dot(N, H), 0.0);
    float denom = ndh * ndh * (a2 - 1.0) + 1.0;
    return a2 / (3.14159265 * denom * denom);
}

float geometrySchlickGGX(float ndv, float roughness) {
    float r = roughness + 1.0;
    float k = (r * r) / 8.0;
    return ndv / (ndv * (1.0 - k) + k);
}

vec3 fresnelSchlick(float cosTheta, vec3 f0) {
    return f0 + (1.0 - f0) * pow(clamp(1.0 - cosTheta, 0.0, 1.0), 5.0);
}`;

const PBR_USAGE = `vec3 N = normalize(vNormal);
vec3 V = normalize(uCameraPos - vWorldPos);
vec3 L = normalize(-uLightDir);
vec3 H = normalize(V + L);

float ndl = max(dot(N, L), 0.0);
float ndv = max(dot(N, V), 0.0);

vec3 f0 = mix(vec3(0.04), albedo, metallic);
vec3 F  = fresnelSchlick(max(dot(H, V), 0.0), f0);
float D = distributionGGX(N, H, roughness);
float G = geometrySchlickGGX(ndv, roughness) * geometrySchlickGGX(ndl, roughness);
vec3 specular = (D * G * F) / max(4.0 * ndv * ndl, 0.001);
vec3 kD = (1.0 - F) * (1.0 - metallic);
vec3 color = (kD * albedo / 3.14159265 + specular) * uLightColor * ndl;`;

const COMPUTE = `#version 460 core
layout (local_size_x = 64) in;

layout (std430, binding = 0) buffer Particles {
    vec4 position[];
};
layout (std430, binding = 1) buffer Velocities {
    vec4 velocity[];
};

uniform float uDeltaTime;
uniform float uTime;

void main() {
    uint i = gl_GlobalInvocationID.x;
    if (i >= position.length()) return;

    vec3 p = position[i].xyz;
    vec3 v = velocity[i].xyz;
    p += v * uDeltaTime;
    v += vec3(0.0, -9.81, 0.0) * uDeltaTime;

    // odbicie od podłogi y = 0
    if (p.y < 0.0) { p.y = 0.0; v.y = -v.y * 0.55; }

    position[i] = vec4(p, 1.0);
    velocity[i] = vec4(v, 0.0);
}

// Wywołanie po stronie CPU:
// glDispatchCompute((count + 63) / 64, 1, 1);
// glMemoryBarrier(GL_SHADER_STORAGE_BARRIER_BIT);`;

const DEBUG = `static void APIENTRY onGlError(GLenum source, GLenum type, GLuint id,
    GLenum severity, GLsizei length, const GLchar* message, const void* user) {
    const char* level =
        severity == GL_DEBUG_SEVERITY_HIGH         ? "HIGH" :
        severity == GL_DEBUG_SEVERITY_MEDIUM       ? "MEDIUM" :
        severity == GL_DEBUG_SEVERITY_LOW          ? "LOW" : "INFO";
    std::fprintf(stderr, "[%s] %s (source=0x%x type=0x%x id=%u)\\n",
                 level, message, source, type, id);
}

glEnable(GL_DEBUG_OUTPUT);
glEnable(GL_DEBUG_OUTPUT_SYNCHRONOUS);
glDebugMessageCallback(onGlError, nullptr);`;

const blocks = {
    project: [
        { type: 'p', html: 'Projekt prowadzimy przez <strong>CMake</strong> i <strong>vcpkg w trybie manifestu</strong>. Visual Studio 2022 otwiera katalog z <code>CMakeLists.txt</code> bez generowania rozwiązania <code>.sln</code>, a pakiety instaluje automatycznie na podstawie <code>vcpkg.json</code>.' },
        { type: 'steps', items: [
            { title: 'Zainstaluj Visual Studio 2022', html: 'Zaznacz <em>Desktop development with C++</em>, CMake tools i Windows SDK.' },
            { title: 'Dodaj vcpkg', html: 'Sklonuj vcpkg i uruchom <code>bootstrap-vcpkg.bat</code>. W Visual Studio ustaw <em>Vcpkg toolchain</em> lub zmienną <code>VCPKG_ROOT</code>.' },
            { title: 'Utwórz pliki projektu', html: 'Wrzuć <code>CMakeLists.txt</code>, <code>vcpkg.json</code> i katalog <code>src/</code> do jednego folderu.' },
            { title: 'Otwórz folder w Visual Studio', html: '<em>File → Open → Folder…</em>. Wybierz konfigurację <code>x64-debug</code> i naciśnij <kbd class="kbd">F5</kbd>.' },
        ] },
        { type: 'code', lang: 'cmake', file: 'CMakeLists.txt', code: CMAKE },
        { type: 'code', lang: 'json', file: 'vcpkg.json', code: VCPKG },
        { type: 'callout', variant: 'tip', title: 'GLAD zamiast GLEW', html: 'Jeśli wolisz GLAD2, wygeneruj loader dla <code>gl: 4.6, profile: core</code> i zamień include na <code>&lt;glad/gl.h&gt;</code> oraz wywołanie na <code>gladLoadGL(glfwGetProcAddress)</code>. Reszta kodu pozostaje bez zmian.' },
        { type: 'code', lang: 'cpp', file: 'src/main.cpp', code: MAIN },
    ],
    api: [
        { type: 'p', html: 'Nowoczesny OpenGL 4.6 pozwala tworzyć i konfigurować obiekty bez globalnego stanu dzięki <strong>Direct State Access</strong>. Wiąż tylko to, co naprawdę musi być związane: program, VAO i jednostki tekstur.' },
        { type: 'code', lang: 'cpp', file: 'DSA w praktce', code: DSA },
        { type: 'table', headers: ['Zadanie', 'OpenGL 4.6 (DSA)', 'Uwagi'], rows: [
            ['Utwórz teksturę', '<code>glCreateTextures</code>', 'od razu podaj typ i liczbę obiektów'],
            ['Zaalokuj pamięć', '<code>glTextureStorage2D</code>', 'niezmienny format, mipmapy w jednym wywołaniu'],
            ['Wgraj dane', '<code>glTextureSubImage2D</code>', 'brak <code>glBindTexture</code>'],
            ['Filtrowanie', '<code>glTextureParameteri</code>', 'stan należy do obiektu, nie do jednostki'],
            ['Bufor', '<code>glCreateBuffers</code> + <code>glNamedBufferData</code>', 'brak <code>glBindBuffer</code>'],
            ['VAO', '<code>glVertexArrayAttribFormat</code>', 'opis atrybutu i bindingu rozdzielony'],
            ['Framebuffer', '<code>glNamedFramebufferTexture</code>', 'podłączanie bez wiązania'],
            ['Rysowanie', '<code>glDrawElements</code> / <code>glMultiDrawElementsIndirect</code>', 'VAO nadal trzeba związać'],
        ] },
        { type: 'callout', variant: 'warning', title: 'Nie mieszaj epok', html: 'W kontekście <em>Core 4.6</em> nie ma <code>glBegin</code>, <code>glVertex</code>, <code>glMatrixMode</code> ani stałego potoku. Każdy wierzchołek musi przejść przez shadery, a macierze liczy GLM.' },
    ],
    glsl: [
        { type: 'p', html: 'Shadery piszemy w <strong>GLSL 4.60</strong> i ładujemy jako tekst. Wersja musi być pierwszą instrukcją pliku: <code>#version 460 core</code>. Atrybuty deklaruj przez <code>layout(location = N)</code>, a wyjścia fragmentu przez własny <code>out vec4</code>.' },
        { type: 'code', lang: 'glsl', file: 'basic.vert', code: GLSL_BASIC },
        { type: 'code', lang: 'glsl', file: 'basic.frag', code: GLSL_FRAG },
        { type: 'heading', text: 'PBR: rozkład GGX' },
        { type: 'p', html: 'Funkcja rozkładu normalnych <code>D</code>, funkcja geometrii <code>G</code> i Fresnel-Schlick <code>F</code> to serce modelu Cook-Torrance. Poniższe funkcje możesz wkleić do shadera PBR.' },
        { type: 'code', lang: 'glsl', file: 'pbr.glsl', code: GLSL_PBR },
        { type: 'code', lang: 'glsl', file: 'pbr_usage.glsl', code: PBR_USAGE },
    ],
    math: [
        { type: 'p', html: 'Wierzchołek przechodzi przez cztery przestrzenie: <strong>model → świat → widok → clip</strong>. W GLSL wystarczy jedna macierz <code>uMVP</code>, ale do oświetlenia i cieni potrzebujesz pozycji w świecie.' },
        { type: 'table', headers: ['Przestrzeń', 'Macierz', 'Zakres'], rows: [
            ['Lokalna', 'model', 'współrzędne siatki'],
            ['Świat', 'model', 'pozycja w scenie'],
            ['Widok', 'view', 'kamera w początku układu'],
            ['Clip', 'projection', 'NDC po dzieleniu przez <code>w</code>'],
            ['NDC', '—', '<code>x,y ∈ [-1,1]</code>, <code>z ∈ [-1,1]</code>'],
            ['Okno', 'viewport', 'piksele framebuffera'],
        ] },
        { type: 'code', lang: 'cpp', file: 'macierze.cpp', code: `glm::mat4 model = glm::mat4(1.0f);
model = glm::translate(model, position);
model = glm::rotate(model, glm::radians(angle), glm::vec3(0, 1, 0));
model = glm::scale(model, scale);

glm::mat4 view = glm::lookAt(cameraPos, cameraPos + forward, up);
glm::mat4 projection = glm::perspective(glm::radians(60.0f),
                                        aspect, 0.05f, 500.0f);

shader.set("uModel", model);
shader.set("uView", view);
shader.set("uProjection", projection);` },
        { type: 'callout', variant: 'tip', title: 'Reversed-Z', html: 'Przy dużych scenach warto użyć odwróconej głębi: <code>glClipControl(GL_LOWER_LEFT, GL_ZERO_TO_ONE)</code>, macierz perspektywy z odwróconym zakresem i <code>glDepthFunc(GL_GREATER)</code>. Zwiększa precyzję na dystansie.' },
    ],
    debug: [
        { type: 'p', html: 'Zacznij od <strong>KHR_debug</strong>. Włącz synchronizację, ustaw callback i loguj tylko zdarzenia średnie i wysokie. Potem dołóż RenderDoc i pomiary GPU timerami.' },
        { type: 'code', lang: 'cpp', file: 'debug.cpp', code: DEBUG },
        { type: 'list', items: [
            '<strong>Pusty ekran?</strong> Sprawdź, czy VAO jest związane, shader skompilowany, a bufor ma dane.',
            '<strong>Brak tekstury?</strong> Upewnij się, że jednostka tekstury jest ustawiona przez <code>glUniform1i</code> lub <code>layout(binding = 0)</code>.',
            '<strong>Czarne cienie?</strong> Sprawdź bias, macierz światła i zakres depth FBO.',
            '<strong>Niska wydajność?</strong> Zmierz czas GPU, nie CPU. Sprawdź overdraw, liczbę draw calli i stan framebuffera.',
            '<strong>RenderDoc</strong> pokaże każdy draw call, wejścia shaderów i zawartość tekstur — to najszybsza droga do znalezienia błędu.',
        ] },
        { type: 'callout', variant: 'info', title: 'Pamiętaj o synchronizacji', html: 'Po <code>glDispatchCompute</code> dodaj <code>glMemoryBarrier(GL_SHADER_STORAGE_BARRIER_BIT)</code>, zanim odczytasz wyniki w kolejnym shaderze lub na CPU.' },
    ],
};

function panel(id, title, iconName, active) {
    return `
        <button class="ref-tab ${active ? 'is-active' : ''}" type="button" data-ref-tab="${id}">${icon(iconName)} ${title}</button>`;
}

function panelBody(id, active) {
    return `
        <section class="ref-panel ${active ? 'is-active' : ''}" data-ref-panel="${id}" ${active ? '' : 'hidden'}>
            ${renderContent(blocks[id])}
        </section>`;
}

export function referenceView() {
    const tabs = [
        ['project', 'Projekt', 'wrench'],
        ['api', 'OpenGL API', 'gpu'],
        ['glsl', 'GLSL', 'code'],
        ['math', 'Macierze', 'layers'],
        ['debug', 'Debug', 'bug'],
    ];

    return `
        <div class="page page-wide">
            <div class="playground-hero">
                <div>
                    <span class="eyebrow">${icon('book')} Ściągawka inżyniera</span>
                    <h1>Wszystko pod ręką</h1>
                    <p>Gotowy szkielet projektu CMake + vcpkg, najważniejsze funkcje OpenGL 4.6 w stylu DSA, wzory GLSL, macierze i checklista debugowania. Wklej, uruchom w Visual Studio, eksperymentuj.</p>
                </div>
                <div class="hero-actions">
                    <span class="pill">${icon('gpu')} OpenGL 4.6</span>
                    <span class="pill">${icon('code')} GLSL 4.60</span>
                    <span class="pill ${'pill-xp'}">${icon('monitor')} Visual Studio 2022</span>
                </div>
            </div>

            <div class="ref-shell">
                <div class="ref-tabs" role="tablist" aria-label="Kategorie ściągawki">
                    ${tabs.map(([id, label, iconName], index) => panel(id, label, iconName, index === 0)).join('')}
                </div>
                <div class="ref-body">
                    ${tabs.map(([id], index) => panelBody(id, index === 0)).join('')}
                </div>
            </div>

            <div class="callout variant-tip" style="margin-top:22px">
                ${icon('lightbulb')}
                <div class="callout-body">
                    <div class="callout-title">Zasada nr 1</div>
                    <div class="callout-text">Nie kopiuj kodu bez zrozumienia. Po każdym listingu zmień jeden parametr — kolor, częstotliwość, bias — i sprawdź, co się stanie. Tak najszybciej uczysz się grafiki.</div>
                </div>
            </div>
        </div>`;
}

function mountPanel(root, panelId) {
    const panelNode = root.querySelector(`[data-ref-panel="${panelId}"]`);
    if (!panelNode) return;
    if (panelNode.dataset.mounted === '1') return;
    panelNode.dataset.mounted = '1';
    mountContent(panelNode);
    attachCopyButtons(panelNode);
}

export function mountReference(root) {
    const tabs = Array.from(root.querySelectorAll('[data-ref-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-ref-panel]'));
    const activate = (id) => {
        tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.refTab === id));
        panels.forEach((panelNode) => {
            const active = panelNode.dataset.refPanel === id;
            panelNode.hidden = !active;
            panelNode.classList.toggle('is-active', active);
        });
        mountPanel(root, id);
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activate(tab.dataset.refTab));
    });

    mountPanel(root, 'project');
}
