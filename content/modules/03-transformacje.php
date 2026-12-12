<?php

declare(strict_types=1);

return [
    'id' => 'transformacje',
    'title' => 'Transformacje i kamera',
    'subtitle' => 'Macierze, rzut perspektywiczny i hierarchia sceny',
    'description' => 'Naucz się świadomie operować przestrzeniami: model, świat, widok i clip. Zbuduj kamerę FPS i orbitę, opanuj rzut perspektywiczny oraz składanie transformacji w hierarchię sceny.',
    'outcome' => 'Samodzielnie ustawiasz kamerę, liczysz macierze w GLM i budujesz sceny z zagnieżdżonymi transformacjami.',
    'level' => 'Początkujący',
    'color' => '#2dd4bf',
    'icon' => 'box',
    'image' => 'assets/img/mod-transformacje.svg',
    'standard' => 'opengl',
    'stack' => ['GLM', 'macierze', 'lookAt', 'quaternion'],
    'lessons' => [
        [
            'id' => 'macierze',
            'title' => 'Macierze model, view i projection',
            'summary' => 'TRS, kolejność mnożenia, GLM i przestrzenie współrzędnych.',
            'minutes' => 24,
            'xp' => 50,
            'objectives' => [
                'Zbudować macierz modelu z translacji, obrotu i skali',
                'Poprawnie łączyć macierze w GLM',
                'Rozumieć rolę przestrzeni świata, widoku i clip',
            ],
            'keywords' => ['GLM', 'mat4', 'model', 'view', 'projection', 'TRS'],
            'files' => ['src/Transform.h', 'src/Camera.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Każdy wierzchołek przechodzi przez łańcuch macierzy: <code>projection · view · model</code>. GLM przechowuje macierze kolumnowo i mnoży je jak w matematyce — <code>A * B</code> oznacza najpierw <code>B</code>, potem <code>A</code>. To najczęstsze źródło błędów początkujących.'],
                ['type' => 'image', 'src' => 'assets/img/macierze.svg', 'alt' => 'Diagram przestrzeni lokalnej, świata, widoku, clip i NDC', 'caption' => 'Trzy macierze prowadzą wierzchołek z lokalnego układu modelu aż do współrzędnych ekranu.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Transform.h', 'code' => <<<'CPP'
#pragma once
#include <glm/glm.hpp>
#include <glm/gtc/matrix_transform.hpp>

struct Transform {
    glm::vec3 position{0.0f};
    glm::vec3 rotation{0.0f}; // stopnie, kolejność XYZ
    glm::vec3 scale{1.0f};

    glm::mat4 matrix() const {
        glm::mat4 m = glm::mat4(1.0f);
        m = glm::translate(m, position);
        m = glm::rotate(m, glm::radians(rotation.y), glm::vec3(0, 1, 0));
        m = glm::rotate(m, glm::radians(rotation.x), glm::vec3(1, 0, 0));
        m = glm::rotate(m, glm::radians(rotation.z), glm::vec3(0, 0, 1));
        m = glm::scale(m, scale);
        return m;
    }
};
CPP],
                ['type' => 'p', 'html' => 'Kolejność w <code>matrix()</code> nie jest przypadkowa. Translacja musi być przed obrotem, a skala na końcu: najpierw skalujemy i obracamy obiekt wokół własnego środka, potem przesuwamy go w świecie. Odwrotna kolejność obraca obiekt wokół punktu (0,0,0), co wygląda jak orbita.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Macierze kamery i rzutu', 'code' => <<<'CPP'
glm::mat4 view = glm::lookAt(
    camera.position,
    camera.position + camera.forward(),
    glm::vec3(0.0f, 1.0f, 0.0f));

float aspect = static_cast<float>(width) / static_cast<float>(height);
glm::mat4 projection = glm::perspective(glm::radians(60.0f), aspect, 0.05f, 500.0f);

shader.set("uModel", transform.matrix());
shader.set("uView", view);
shader.set("uProjection", projection);
CPP],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Najpierw model, potem widok', 'html' => 'W shaderze pisz <code>projection * view * model * vec4(pos, 1.0)</code>. Mnożenie od prawej do lewej odpowiada kolejności przejść: lokalna → świat → widok → clip.'],
                ['type' => 'list', 'items' => [
                    'GLM używa kolumn; <code>mat4[3]</code> to kolumna translacji.',
                    'Kąt w <code>glm::rotate</code> jest w radianach — używaj <code>glm::radians</code>.',
                    'Skala ujemna odwraca normalne i zmienia stronę ścian — unikaj jej lub koryguj <code>glFrontFace</code>.',
                    'Do normalnych używaj macierzy 3×3 z transpozycją odwrotności macierzy modelu.',
                ]],
            ],
        ],
        [
            'id' => 'kamera',
            'title' => 'Kamera FPS i orbita',
            'summary' => 'lookAt, yaw/pitch, mysz, delta time i płynny ruch.',
            'minutes' => 24,
            'xp' => 50,
            'objectives' => [
                'Zbudować wektory bazy kamery',
                'Obsłużyć mysz i klawiaturę z delta time',
                'Zaimplementować kamerę orbitującą wokół celu',
            ],
            'keywords' => ['lookAt', 'yaw', 'pitch', 'delta time', 'orbit', 'GLFW input'],
            'files' => ['src/Camera.h', 'src/Camera.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Kamera to pozycja i orientacja. Z kątów <strong>yaw</strong> (obrót w poziomie) i <strong>pitch</strong> (pochylenie) liczymy wektor patrzenia. <code>glm::lookAt</code> buduje macierz widoku, która przenosi świat do układu kamery.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Camera.h', 'code' => <<<'CPP'
#pragma once
#include <glm/glm.hpp>

class Camera {
public:
    glm::vec3 position{0.0f, 1.2f, 4.0f};
    float yaw   = -90.0f;
    float pitch = 0.0f;
    float fov   = 60.0f;
    float nearPlane = 0.05f;
    float farPlane  = 500.0f;

    glm::vec3 forward() const {
        glm::vec3 dir;
        dir.x = cos(glm::radians(yaw)) * cos(glm::radians(pitch));
        dir.y = sin(glm::radians(pitch));
        dir.z = sin(glm::radians(yaw)) * cos(glm::radians(pitch));
        return glm::normalize(dir);
    }

    glm::vec3 right() const {
        return glm::normalize(glm::cross(forward(), glm::vec3(0, 1, 0)));
    }

    glm::mat4 view() const {
        return glm::lookAt(position, position + forward(), glm::vec3(0, 1, 0));
    }

    glm::mat4 projection(float aspect) const {
        return glm::perspective(glm::radians(fov), aspect, nearPlane, farPlane);
    }

    void rotate(float dx, float dy, float sensitivity = 0.08f) {
        yaw   += dx * sensitivity;
        pitch = glm::clamp(pitch - dy * sensitivity, -89.0f, 89.0f);
    }

    void move(const glm::vec3& local, float speed, float dt) {
        glm::vec3 wish = right() * local.x + forward() * local.z;
        if (glm::length(wish) > 0.0f) wish = glm::normalize(wish);
        position += wish * speed * dt;
    }
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Obsługa wejścia w pętli', 'code' => <<<'CPP'
float last = static_cast<float>(glfwGetTime());
double lastX = 640.0, lastY = 360.0;

while (!glfwWindowShouldClose(window)) {
    float now = static_cast<float>(glfwGetTime());
    float dt = now - last;
    last = now;

    double mx = 0.0, my = 0.0;
    glfwGetCursorPos(window, &mx, &my);
    if (glfwGetMouseButton(window, GLFW_MOUSE_BUTTON_RIGHT) == GLFW_PRESS) {
        camera.rotate(static_cast<float>(mx - lastX), static_cast<float>(my - lastY));
    }
    lastX = mx;
    lastY = my;

    glm::vec3 input{0.0f};
    if (glfwGetKey(window, GLFW_KEY_W) == GLFW_PRESS) input.z += 1.0f;
    if (glfwGetKey(window, GLFW_KEY_S) == GLFW_PRESS) input.z -= 1.0f;
    if (glfwGetKey(window, GLFW_KEY_D) == GLFW_PRESS) input.x += 1.0f;
    if (glfwGetKey(window, GLFW_KEY_A) == GLFW_PRESS) input.x -= 1.0f;
    camera.move(input, 3.0f, dt);

    glfwPollEvents();
    render(camera);
    glfwSwapBuffers(window);
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/kamera.svg', 'alt' => 'Scena z kamerą i kilkoma sześcianami', 'caption' => 'Kamera porusza się w swojej lokalnej bazie: przód, prawo i góra. Delta time sprawia, że prędkość nie zależy od FPS.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Pitch pod kątem ±89°', 'html' => 'Przy dokładnie ±90° wektor forward staje się równoległy do wektora up i <code>lookAt</code> degeneruje się. Ogranicz pitch i unikaj kamer „do góry nogami” bez osobnej obsługi roll.'],
                ['type' => 'list', 'items' => [
                    'Mysz licz w pikselach, ale czułość skaluj tak, by nie zależała od DPI.',
                    'W trybie FPS wyłącz kursor: <code>glfwSetInputMode(window, GLFW_CURSOR, GLFW_CURSOR_DISABLED)</code>.',
                    'Orbita to pozycja liczona ze sfery: <code>target + radius * (cos, sin)</code>.',
                    'Delta time ogranicz do np. 0.1 s, aby po przerwie kamera nie „teleportowała się”.',
                ]],
            ],
        ],
        [
            'id' => 'rzut-i-perspektywa',
            'title' => 'Rzut perspektywiczny, FOV i reversed-Z',
            'summary' => 'Perspektywa vs ortografia, precyzja głębi i nowoczesny reversed-Z.',
            'minutes' => 22,
            'xp' => 45,
            'objectives' => [
                'Dobierać FOV i zakres near/far do sceny',
                'Rozumieć nieliniowy rozkład głębi',
                'Skonfigurować reversed-Z dla dużej precyzji',
            ],
            'keywords' => ['perspective', 'orthographic', 'depth precision', 'reversed-Z', 'glClipControl'],
            'files' => ['src/Camera.cpp', 'docs/depth.md'],
            'content' => [
                ['type' => 'p', 'html' => 'Rzut perspektywiczny zamienia stożek widzenia na sześcian NDC. Im większy FOV, tym więcej sceny widzisz, ale obiekty na brzegach są mocniej zniekształcone. Dla UI i cieni ortograficznych używa się rzutu równoległego.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Dwa rodzaje rzutu', 'code' => <<<'CPP'
float aspect = static_cast<float>(width) / static_cast<float>(height);

// Perspektywa: obiekty maleją z odległością
glm::mat4 perspective = glm::perspective(glm::radians(60.0f), aspect, 0.1f, 1000.0f);

// Ortografia: równoległe promienie, np. dla cienia kierunkowego
glm::mat4 ortho = glm::ortho(-20.0f, 20.0f, -20.0f, 20.0f, 0.1f, 200.0f);
CPP],
                ['type' => 'p', 'html' => 'Precyzja głębi w OpenGL nie jest liniowa. Najwięcej bitów zużywa się blisko kamery, a daleko wartości zlewają się. Podnoszenie <code>near</code> z 0.001 na 0.1 potrafi zmniejszyć z-fighting bardziej niż jakikolwiek trick z polygon offset.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Reversed-Z w OpenGL 4.6', 'code' => <<<'CPP'
// Raz, przy inicjalizacji kontekstu:
glClipControl(GL_LOWER_LEFT, GL_ZERO_TO_ONE);

// Macierz perspektywy z odwróconym zakresem (GLM 0.9.9+):
glm::mat4 projection = glm::perspectiveRH_ZO(glm::radians(60.0f), aspect, farPlane, nearPlane);

// Test głębi:
glDepthFunc(GL_GREATER);
glClearDepth(0.0);
glClear(GL_DEPTH_BUFFER_BIT);
CPP],
                ['type' => 'image', 'src' => 'assets/img/rzut-i-perspektywa.svg', 'alt' => 'Frustum kamery i obiekty wewnątrz', 'caption' => 'Frustum wyznacza FOV, proporcje i zakres near/far. Wszystko poza nim jest obcinane.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Dlaczego reversed-Z?', 'html' => 'Przy <code>GL_ZERO_TO_ONE</code> i odwróconej głębi błędy zmiennoprzecinkowe skupiają się tam, gdzie i tak nie ma geometrii. Zyskujesz kilka rzędów wielkości precyzji na dużych dystansach — szczególnie w grach z otwartym światem.'],
                ['type' => 'table', 'headers' => ['Scena', 'near', 'far', 'Rzut'], 'rows' => [
                    ['Model w pokoju', '0.05', '100', 'perspektywa 50–70°'],
                    ['Otwarty świat', '0.1', '5000+', 'reversed-Z'],
                    ['Cień kierunkowy', '—', '—', 'ortografia dopasowana do sceny'],
                    ['UI 2D', '—', '—', '<code>glm::ortho(0, w, h, 0, -1, 1)</code>'],
                ]],
                ['type' => 'list', 'items' => [
                    'Zbyt mały <code>near</code> psuje precyzję głębi w całej scenie.',
                    'FOV 60° to bezpieczny start; 90°+ wymaga szerokich tekstur i częściej powoduje artefakty.',
                    'Przy reversed-Z wszystkie passy (cienie, SSAO) muszą używać tej samej konwencji.',
                    'Do cieni ortograficznych dopasuj zakres do widocznej części sceny, nie do całego świata.',
                ]],
            ],
        ],
        [
            'id' => 'hierarchia-sceny',
            'title' => 'Hierarchia sceny i kwaterniony',
            'summary' => 'Lokalne i światowe macierze, parent-child, obroty bez gimbal locka.',
            'minutes' => 26,
            'xp' => 50,
            'objectives' => [
                'Zbudować drzewo transformacji',
                'Liczyć macierz świata z rodziców',
                'Używać kwaternionów do orientacji',
            ],
            'keywords' => ['scene graph', 'parent', 'world matrix', 'quaternion', 'glm::quat'],
            'files' => ['src/SceneNode.h', 'src/Scene.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Scena to drzewo. Każdy węzeł ma transformację lokalną względem rodzica; macierz świata powstaje przez pomnożenie macierzy rodzica i lokalnej. Obracając rodzica, przesuwasz całe ramię razem z dłonią i palcami — bez ręcznego przeliczania każdego obiektu.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/SceneNode.h', 'code' => <<<'CPP'
#pragma once
#include <glm/glm.hpp>
#include <vector>
#include <memory>

class SceneNode {
public:
    glm::mat4 local{1.0f};
    glm::mat4 world{1.0f};
    SceneNode* parent = nullptr;
    std::vector<std::unique_ptr<SceneNode>> children;

    SceneNode* addChild(std::unique_ptr<SceneNode> child) {
        child->parent = this;
        SceneNode* raw = child.get();
        children.push_back(std::move(child));
        return raw;
    }

    void updateWorld(const glm::mat4& parentWorld = glm::mat4(1.0f)) {
        world = parentWorld * local;
        for (auto& child : children) {
            child->updateWorld(world);
        }
    }
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Budowa prostej hierarchii', 'code' => <<<'CPP'
auto root = std::make_unique<SceneNode>();
auto torso = root->addChild(std::make_unique<SceneNode>());
auto arm   = torso->addChild(std::make_unique<SceneNode>());

torso->local = glm::translate(glm::mat4(1.0f), glm::vec3(0.0f, 1.0f, 0.0f));
arm->local   = glm::translate(glm::mat4(1.0f), glm::vec3(0.7f, 0.4f, 0.0f));
arm->local   = glm::rotate(arm->local, glm::radians(35.0f), glm::vec3(0, 0, 1));

root->updateWorld();
CPP],
                ['type' => 'p', 'html' => 'Do orientacji lepiej używać kwaternionów niż kątów Eulera. Kwaternion interpoluje się sferycznie (<code>slerp</code>), nie ma gimbal locka i łatwo łączy obroty. GLM udostępnia <code>glm::quat</code> oraz konwersję do macierzy.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Orientacja kwaternionem', 'code' => <<<'CPP'
glm::quat orientation = glm::quat(glm::radians(glm::vec3(0.0f, 45.0f, 0.0f)));
glm::quat spin = glm::angleAxis(glm::radians(90.0f), glm::vec3(0, 1, 0));
orientation = glm::normalize(spin * orientation);

glm::mat4 model = glm::translate(glm::mat4(1.0f), position)
                * glm::mat4_cast(orientation)
                * glm::scale(glm::mat4(1.0f), scale);

// Płynne przejście między orientacjami
orientation = glm::slerp(orientation, target, 0.1f);
CPP],
                ['type' => 'image', 'src' => 'assets/img/hierarchia-sceny.svg', 'alt' => 'Drzewo węzłów sceny z relacjami parent-child', 'caption' => 'Zmiana lokalnej transformacji węzła wpływa na całe jego poddrzewo — to podstawa animacji szkieletowych i kamer.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Kolejność aktualizacji', 'html' => 'Najpierw policz macierze świata dla całego drzewa (DFS od korzenia), potem sortuj obiekty do rysowania i dopiero na końcu wysyłaj uniformy. Mieszanie tych etapów prowadzi do trudnych do znalezienia błędów.'],
                ['type' => 'list', 'items' => [
                    '<code>world = parentWorld * local</code> — zawsze w tej kolejności.',
                    'Do znajdowania węzłów po nazwie dodaj mapę <code>id → node</code>.',
                    'Animacje szkieletowe to hierarchia kości z macierzami odwrotnymi bind pose.',
                    'Przy dużej scenie rozważ flat listę instancji i osobne drzewo tylko dla transformacji.',
                ]],
            ],
        ],
    ],
];
