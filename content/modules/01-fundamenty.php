<?php

declare(strict_types=1);

return [
    'id' => 'fundamenty',
    'title' => 'Fundamenty i pierwszy trójkąt',
    'subtitle' => 'Kontekst 4.6 Core, okno GLFW, VAO/VBO i pierwsze shadery',
    'description' => 'Przygotuj projekt w Visual Studio, utwórz kontekst OpenGL 4.6 Core, wyślij wierzchołki do GPU i narysuj pierwszy trójkąt. Zrozumiesz bufory, atrybuty i minimalny potok shaderów.',
    'outcome' => 'Masz działające okno OpenGL 4.6 i rysujesz własne prymitywy z użyciem VAO, VBO i shaderów.',
    'level' => 'Początkujący',
    'color' => '#10b981',
    'icon' => 'triangle',
    'image' => 'assets/img/mod-fundamenty.svg',
    'standard' => 'opengl',
    'stack' => ['Visual Studio 2022', 'CMake', 'vcpkg', 'GLFW', 'GLEW'],
    'lessons' => [
        [
            'id' => 'srodowisko',
            'title' => 'Środowisko: Visual Studio, CMake i kontekst 4.6',
            'summary' => 'Projekt CMake z vcpkg, okno GLFW, loader GLEW i debug callback.',
            'minutes' => 18,
            'xp' => 35,
            'objectives' => [
                'Utworzyć projekt CMake z manifestem vcpkg',
                'Otworzyć okno i kontekst OpenGL 4.6 Core',
                'Włączyć KHR_debug i odbierać komunikaty sterownika',
            ],
            'keywords' => ['GLFW', 'GLEW', 'CMake', 'vcpkg', 'context', 'GL_DEBUG_OUTPUT'],
            'files' => ['CMakeLists.txt', 'vcpkg.json', 'src/main.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'GLQuest nie kompiluje kodu w przeglądarce. Każdy listing kopiujesz do projektu <strong>Visual Studio 2022</strong> i uruchamiasz lokalnie przez CMake. Dzięki temu pracujesz z prawdziwym sterownikiem GPU, a nie z emulatorem.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Standard kursu', 'html' => 'OpenGL <strong>4.6 Core</strong>, GLSL <strong>4.60</strong>, C++20, GLFW, GLEW, GLM, Assimp i stb_image. W kontekście Core nie ma stałego potoku — wszystko rysujemy shaderami.'],
                ['type' => 'steps', 'items' => [
                    ['title' => 'Zainstaluj Visual Studio 2022', 'html' => 'Zaznacz <em>Desktop development with C++</em>, CMake tools oraz Windows 11 SDK.'],
                    ['title' => 'Dodaj vcpkg', 'html' => 'Sklonuj repozytorium vcpkg i uruchom <code>bootstrap-vcpkg.bat</code>. Ustaw zmienną <code>VCPKG_ROOT</code>.'],
                    ['title' => 'Utwórz pliki projektu', 'html' => 'W jednym katalogu umieść <code>CMakeLists.txt</code>, <code>vcpkg.json</code> oraz folder <code>src/</code>.'],
                    ['title' => 'Otwórz folder i uruchom', 'html' => '<em>File → Open → Folder…</em>, konfiguracja <code>x64-debug</code>, a potem <kbd class="kbd">F5</kbd>.'],
                ]],
                ['type' => 'code', 'lang' => 'json', 'file' => 'vcpkg.json', 'code' => <<<'JSON'
{
  "name": "glquest",
  "version": "1.0.0",
  "dependencies": [
    "glfw3",
    "glew",
    "glm",
    "assimp",
    "stb"
  ]
}
JSON],
                ['type' => 'code', 'lang' => 'cmake', 'file' => 'CMakeLists.txt', 'code' => <<<'CMAKE'
cmake_minimum_required(VERSION 3.25)
project(glquest LANGUAGES CXX)

set(CMAKE_CXX_STANDARD 20)
set(CMAKE_CXX_STANDARD_REQUIRED ON)
set(CMAKE_CXX_EXTENSIONS OFF)

find_package(glfw3 CONFIG REQUIRED)
find_package(GLEW REQUIRED)
find_package(glm CONFIG REQUIRED)
find_package(assimp CONFIG REQUIRED)
find_package(stb CONFIG REQUIRED)

add_executable(glquest
    src/main.cpp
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
    target_compile_options(glquest PRIVATE /W4 /permissive- /utf-8)
endif()
CMAKE],
                ['type' => 'p', 'html' => 'Kolejność inicjalizacji jest sztywna: najpierw <code>glfwInit()</code>, potem hinty kontekstu, okno, <code>glfwMakeContextCurrent()</code>, a na końcu <code>glewInit()</code>. Dopiero po tym można wywoływać funkcje OpenGL 4.6, w tym DSA i compute.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/main.cpp', 'code' => <<<'CPP'
#include <GL/glew.h>
#include <GLFW/glfw3.h>
#include <cstdio>

static void APIENTRY onGlMessage(GLenum source, GLenum type, GLuint id,
                                 GLenum severity, GLsizei, const GLchar* message,
                                 const void*) {
    if (severity == GL_DEBUG_SEVERITY_NOTIFICATION) return;
    const char* level = severity == GL_DEBUG_SEVERITY_HIGH ? "HIGH"
                      : severity == GL_DEBUG_SEVERITY_MEDIUM ? "MEDIUM" : "LOW";
    std::fprintf(stderr, "[GL %s %u] %s\n", level, id, message);
}

int main() {
    if (!glfwInit()) return 1;

    glfwWindowHint(GLFW_CONTEXT_VERSION_MAJOR, 4);
    glfwWindowHint(GLFW_CONTEXT_VERSION_MINOR, 6);
    glfwWindowHint(GLFW_OPENGL_PROFILE, GLFW_OPENGL_CORE_PROFILE);
    glfwWindowHint(GLFW_OPENGL_DEBUG_CONTEXT, GLFW_TRUE);
    glfwWindowHint(GLFW_SAMPLES, 4);

    GLFWwindow* window = glfwCreateWindow(1280, 720, "GLQuest", nullptr, nullptr);
    if (!window) { glfwTerminate(); return 1; }

    glfwMakeContextCurrent(window);
    glfwSwapInterval(1);

    glewExperimental = GL_TRUE;
    if (glewInit() != GLEW_OK) {
        std::fprintf(stderr, "GLEW init failed\n");
        return 1;
    }

    glEnable(GL_DEBUG_OUTPUT);
    glEnable(GL_DEBUG_OUTPUT_SYNCHRONOUS);
    glDebugMessageCallback(onGlMessage, nullptr);

    std::printf("OpenGL: %s\nGLSL: %s\n", glGetString(GL_VERSION),
                                           glGetString(GL_SHADING_LANGUAGE_VERSION));

    while (!glfwWindowShouldClose(window)) {
        glfwPollEvents();
        int width = 0, height = 0;
        glfwGetFramebufferSize(window, &width, &height);
        glViewport(0, 0, width, height);
        glClearColor(0.02f, 0.03f, 0.025f, 1.0f);
        glClear(GL_COLOR_BUFFER_BIT);
        glfwSwapBuffers(window);
    }

    glfwDestroyWindow(window);
    glfwTerminate();
    return 0;
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/srodowisko.svg', 'alt' => 'Puste okno OpenGL 4.6 z ciemnym tłem i trójkątem', 'caption' => 'Po uruchomieniu powinno pojawić się okno 1280×720 z ciemnym tłem. W następnej lekcji wypełnimy je trójkątem.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Debug zawsze włączony', 'html' => 'Zamiast zgadywać, dlaczego ekran jest czarny, ustaw callback <code>KHR_debug</code> już w pierwszym pliku. Większość błędów (niezwiązany VAO, zły format, brak shaderów) zgłosi sam sterownik.'],
                ['type' => 'list', 'items' => [
                    'Kontekst <strong>Core 4.6</strong> nie obsługuje <code>glBegin</code>, <code>glVertex</code> ani <code>gluPerspective</code>.',
                    '<code>glewExperimental = GL_TRUE</code> jest wymagane na Windows, żeby GLEW załadował nowoczesne wejścia.',
                    'Jeśli vcpkg nie znajdzie pakietów, sprawdź, czy Visual Studio widzi <code>VCPKG_ROOT</code> i czy projekt używa właściwego toolchainu.',
                    'Pętla zdarzeń nie może zawierać sleepów — GLFW ma <code>glfwWaitEventsTimeout</code>, gdy chcesz oszczędzać CPU.',
                ]],
            ],
        ],
        [
            'id' => 'pierwszy-trojkat',
            'title' => 'Pierwszy trójkąt: VAO, VBO i potok shaderów',
            'summary' => 'Trzy wierzchołki w buforze, minimalne shadery i wywołanie glDrawArrays.',
            'minutes' => 22,
            'xp' => 40,
            'objectives' => [
                'Przesłać dane wierzchołków do VBO',
                'Skonfigurować VAO i atrybuty wierzchołków',
                'Skompilować i połączyć program shaderów',
            ],
            'keywords' => ['VAO', 'VBO', 'glDrawArrays', 'shader', 'vertex attributes', 'GLSL'],
            'files' => ['src/main.cpp', 'src/Shader.h', 'shaders/basic.vert', 'shaders/basic.frag'],
            'content' => [
                ['type' => 'p', 'html' => 'Trójkąt to najkrótsza droga przez cały potok graficzny. Wierzchołki trzymamy w <strong>VBO</strong> (Vertex Buffer Object), ich interpretację opisuje <strong>VAO</strong> (Vertex Array Object), a kolory wylicza para shaderów: wierzchołkowy i fragmentów.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Geometria i bufory', 'code' => <<<'CPP'
struct Vertex {
    glm::vec3 position;
    glm::vec3 color;
};

const Vertex vertices[] = {
    {{ 0.0f,  0.6f, 0.0f}, {0.06f, 0.73f, 0.51f}},
    {{ 0.6f, -0.5f, 0.0f}, {0.13f, 0.83f, 0.93f}},
    {{-0.6f, -0.5f, 0.0f}, {0.66f, 0.91f, 0.44f}},
};

GLuint vao = 0, vbo = 0;
glCreateVertexArrays(1, &vao);
glCreateBuffers(1, &vbo);

glNamedBufferData(vbo, sizeof(vertices), vertices, GL_STATIC_DRAW);
glVertexArrayVertexBuffer(vao, 0, vbo, 0, sizeof(Vertex));

glVertexArrayAttribFormat(vao, 0, 3, GL_FLOAT, GL_FALSE, offsetof(Vertex, position));
glVertexArrayAttribFormat(vao, 1, 3, GL_FLOAT, GL_FALSE, offsetof(Vertex, color));
glVertexArrayAttribBinding(vao, 0, 0);
glVertexArrayAttribBinding(vao, 1, 0);
glEnableVertexArrayAttrib(vao, 0);
glEnableVertexArrayAttrib(vao, 1);
CPP],
                ['type' => 'p', 'html' => 'Shader wierzchołkowy przetwarza każdy wierzchołek i musi ustawić <code>gl_Position</code>. Shader fragmentów dostaje interpolowane wartości i zwraca kolor piksela. Nazwy zmiennych <code>out</code>/<code>in</code> muszą pasować.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/basic.vert', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) in vec3 aPosition;
layout (location = 1) in vec3 aColor;

out vec3 vColor;

void main() {
    vColor = aColor;
    gl_Position = vec4(aPosition, 1.0);
}
GLSL],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/basic.frag', 'code' => <<<'GLSL'
#version 460 core

in vec3 vColor;
out vec4 fragColor;

void main() {
    fragColor = vec4(vColor, 1.0);
}
GLSL],
                ['type' => 'p', 'html' => 'Kompilacja i linkowanie to trzy sprawdzenia: <code>glGetShaderiv(GL_COMPILE_STATUS)</code>, <code>glGetProgramiv(GL_LINK_STATUS)</code> oraz log błędów. Ładowanie plików tekstowych trzymaj w jednym miejscu, np. w klasie <code>Shader</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Pętla renderowania', 'code' => <<<'CPP'
glUseProgram(program);
glBindVertexArray(vao);
glDrawArrays(GL_TRIANGLES, 0, 3);
glBindVertexArray(0);
CPP],
                ['type' => 'image', 'src' => 'assets/img/pierwszy-trojkat.svg', 'alt' => 'Trójkąt z gradientem kolorów wierzchołków', 'caption' => 'Kolory wierzchołków są interpolowane przez rasteryzator. To pierwszy dowód, że potok działa end-to-end.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Czarny ekran?', 'html' => 'Sprawdź kolejność: program związany, VAO związane, bufor zawiera dane, a shadery skompilowane. Pusty ekran przy poprawnym kodzie oznacza zwykle brak <code>glUseProgram</code> lub rysowanie poza NDC.'],
                ['type' => 'list', 'items' => [
                    '<strong>NDC</strong> to sześcian <code>x,y ∈ [-1,1]</code>, <code>z ∈ [-1,1]</code>. Wierzchołek poza nim zostanie obcięty.',
                    'Atrybut 0 i 1 muszą być włączone przez <code>glEnableVertexArrayAttrib</code>.',
                    'Kolejność atrybutów w VAO musi odpowiadać <code>layout(location = N)</code> w shaderze.',
                    'GLSL 4.60 wymaga <code>#version 460 core</code> w pierwszej linii — przed komentarzami i dyrektywami.',
                ]],
            ],
        ],
        [
            'id' => 'shadery-podstawy',
            'title' => 'Shadery: atrybuty, uniformy i interpolacja',
            'summary' => 'Klasa Shader, uniformy, macierze i przekazywanie danych z CPU do GPU.',
            'minutes' => 20,
            'xp' => 40,
            'objectives' => [
                'Zbudować własną klasę Shader z cachowaniem lokalizacji',
                'Ustawiać uniformy bez wiązania programu (DSA)',
                'Rozumieć interpolację varying i flat',
            ],
            'keywords' => ['uniform', 'glProgramUniform', 'varying', 'interpolacja', 'Shader'],
            'files' => ['src/Shader.h', 'src/Shader.cpp', 'shaders/basic.vert'],
            'content' => [
                ['type' => 'p', 'html' => 'Atrybuty (<code>in</code>) zmieniają się per wierzchołek. Uniformy są stałe dla całego wywołania rysowania — idealne na macierze, czas, kolor światła czy numer tekstury. OpenGL 4.6 pozwala ustawiać je bez <code>glUseProgram</code> przez rodzinę <code>glProgramUniform*</code>.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Shader.h', 'code' => <<<'CPP'
#pragma once
#include <GL/glew.h>
#include <glm/glm.hpp>
#include <string>

class Shader {
public:
    Shader() = default;
    ~Shader() { if (m_program) glDeleteProgram(m_program); }
    Shader(const Shader&) = delete;
    Shader& operator=(const Shader&) = delete;

    bool loadFromFiles(const char* vertexPath, const char* fragmentPath);
    void use() const { glUseProgram(m_program); }
    GLuint id() const { return m_program; }

    void set(const char* name, int value) const
    { glProgramUniform1i(m_program, loc(name), value); }

    void set(const char* name, float value) const
    { glProgramUniform1f(m_program, loc(name), value); }

    void set(const char* name, const glm::vec3& v) const
    { glProgramUniform3fv(m_program, loc(name), 1, &v.x); }

    void set(const char* name, const glm::mat4& m) const
    { glProgramUniformMatrix4fv(m_program, loc(name), 1, GL_FALSE, &m[0][0]); }

private:
    GLint loc(const char* name) const { return glGetUniformLocation(m_program, name); }
    GLuint compile(GLenum type, const std::string& source) const;
    GLuint m_program = 0;
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Shader.cpp — kompilacja', 'code' => <<<'CPP'
GLuint Shader::compile(GLenum type, const std::string& source) const {
    GLuint shader = glCreateShader(type);
    const char* src = source.c_str();
    glShaderSource(shader, 1, &src, nullptr);
    glCompileShader(shader);

    GLint ok = GL_FALSE;
    glGetShaderiv(shader, GL_COMPILE_STATUS, &ok);
    if (!ok) {
        GLint length = 0;
        glGetShaderiv(shader, GL_INFO_LOG_LENGTH, &length);
        std::string log(static_cast<size_t>(length), '\0');
        glGetShaderInfoLog(shader, length, nullptr, log.data());
        std::fprintf(stderr, "Shader error:\n%s\n", log.c_str());
        glDeleteShader(shader);
        return 0;
    }
    return shader;
}
CPP],
                ['type' => 'p', 'html' => 'Wartości przekazane z wierzchołka do fragmentu są interpolowane barycentrycznie. Jeśli chcesz uniknąć interpolacji (np. numer warstwy atlasu), użyj kwalifikatora <code>flat</code> po obu stronach.'],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/basic.vert — pełny przykład', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) in vec3 aPosition;
layout (location = 1) in vec3 aNormal;
layout (location = 2) in vec2 aUv;

uniform mat4 uModel;
uniform mat4 uView;
uniform mat4 uProjection;

out vec3 vWorldPos;
out vec3 vNormal;
out vec2 vUv;

void main() {
    vec4 world = uModel * vec4(aPosition, 1.0);
    vWorldPos = world.xyz;
    vNormal = mat3(transpose(inverse(uModel))) * aNormal;
    vUv = aUv;
    gl_Position = uProjection * uView * world;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/shadery-podstawy.svg', 'alt' => 'Podgląd kodu shadera GLSL z podświetloną składnią', 'caption' => 'Dobra praktyka: shader wierzchołkowy liczy pozycję świata i normalną, a fragment korzysta z gotowych danych.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Transpozycja odwrotności macierzy', 'html' => 'Normalne nie transformują się jak pozycje. Dla niejednorodnego skalowania użyj <code>mat3(transpose(inverse(uModel)))</code> albo trzymaj normalne w przestrzeni świata już na CPU.'],
                ['type' => 'list', 'items' => [
                    'Nie ustawiaj uniformów w pętli dla każdego wierzchołka — to dane per draw call.',
                    '<code>glGetUniformLocation</code> zwraca <code>-1</code> dla nieużywanego uniformu; nie traktuj tego jako błędu.',
                    '<code>layout(binding = N)</code> dla samplerów eliminuje większość wywołań <code>glUniform1i</code>.',
                    'Komentarze w GLSL to <code>//</code> i <code>/* */</code>; dyrektywy preprocesora działają jak w C.',
                ]],
            ],
        ],
        [
            'id' => 'indeksy-i-bufory',
            'title' => 'Indeksy, instancje i diagnostyka buforów',
            'summary' => 'EBO, rysowanie indeksowane, DSA i sprawdzanie stanu obiektów.',
            'minutes' => 22,
            'xp' => 45,
            'objectives' => [
                'Użyć EBO do współdzielenia wierzchołków',
                'Rysować kwadrat przez glDrawElements',
                'Sprawdzić poprawność VAO i buforów bez zgadywania',
            ],
            'keywords' => ['EBO', 'glDrawElements', 'DSA', 'glGetNamedBufferParameter', 'debug'],
            'files' => ['src/main.cpp', 'src/Mesh.h'],
            'content' => [
                ['type' => 'p', 'html' => 'Kwadrat z dwóch trójkątów ma sześć wierzchołków, ale tylko cztery unikalne pozycje. <strong>Element Buffer Object</strong> przechowuje indeksy, więc GPU czyta wierzchołki raz i składa z nich trójkąty. To podstawa każdej siatki.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Geometria kwadratu', 'code' => <<<'CPP'
const float positions[] = {
    -0.5f, -0.5f, 0.0f,
     0.5f, -0.5f, 0.0f,
     0.5f,  0.5f, 0.0f,
    -0.5f,  0.5f, 0.0f,
};

const unsigned int indices[] = {
    0, 1, 2,
    2, 3, 0,
};

GLuint vao = 0, vbo = 0, ebo = 0;
glCreateVertexArrays(1, &vao);
glCreateBuffers(1, &vbo);
glCreateBuffers(1, &ebo);

glNamedBufferData(vbo, sizeof(positions), positions, GL_STATIC_DRAW);
glNamedBufferData(ebo, sizeof(indices), indices, GL_STATIC_DRAW);

glVertexArrayVertexBuffer(vao, 0, vbo, 0, 3 * sizeof(float));
glVertexArrayElementBuffer(vao, ebo);

glVertexArrayAttribFormat(vao, 0, 3, GL_FLOAT, GL_FALSE, 0);
glVertexArrayAttribBinding(vao, 0, 0);
glEnableVertexArrayAttrib(vao, 0);
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Rysowanie', 'code' => <<<'CPP'
glBindVertexArray(vao);
glDrawElements(GL_TRIANGLES, 6, GL_UNSIGNED_INT, nullptr);
glBindVertexArray(0);
CPP],
                ['type' => 'p', 'html' => 'Diagnostyka w OpenGL 4.6 jest prosta: każdy obiekt można odpytać po nazwie, bez wiązania. Poniższy helper wypisze rozmiar bufora i błędy, które często umykają w logach.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Kontrola stanu', 'code' => <<<'CPP'
void checkBuffer(GLuint buffer, const char* label) {
    GLint size = 0, mapped = 0;
    glGetNamedBufferParameteriv(buffer, GL_BUFFER_SIZE, &size);
    glGetNamedBufferParameteriv(buffer, GL_BUFFER_MAPPED, &mapped);
    std::printf("%s: %d bajtow, mapped=%d\n", label, size, mapped);

    GLenum error = glGetError();
    if (error != GL_NO_ERROR) {
        std::fprintf(stderr, "Blad OpenGL 0x%04X przy %s\n", error, label);
    }
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/indeksy-i-bufory.svg', 'alt' => 'Diagram VAO, VBO, EBO i shaderów', 'caption' => 'VAO nie przechowuje danych — przechowuje opis, gdzie te dane są i jak je czytać.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Kolejność indeksów ma znaczenie', 'html' => 'OpenGL domyślnie uznaje za front ściany zgodnie z ruchem wskazówek zegara (CW). Włącz <code>GL_CULL_FACE</code> i ustaw <code>glFrontFace(GL_CCW)</code>, jeśli twoje siatki są nawinięte przeciwnie.'],
                ['type' => 'list', 'items' => [
                    '<code>glDrawElements</code> przyjmuje liczbę <em>indeksów</em>, nie wierzchołków.',
                    'Dla dużych siatek używaj <code>GL_UNSIGNED_INT</code>; dla małych wystarczy <code>GL_UNSIGNED_SHORT</code>.',
                    'DSA (<code>glNamedBufferData</code>, <code>glVertexArrayAttribFormat</code>) eliminuje przypadkowe zmiany globalnego stanu.',
                    'Po każdym rysowaniu możesz odpytać <code>glGetError</code> — ale w kodzie produkcyjnym lepiej użyj callbacku debug.',
                ]],
            ],
        ],
    ],
];
