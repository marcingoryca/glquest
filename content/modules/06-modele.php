<?php

declare(strict_types=1);

return [
    'id' => 'modele',
    'title' => 'Modele i wydajność',
    'subtitle' => 'Assimp, instancing, frustum culling i rysowanie pośrednie',
    'description' => 'Importuj modele z plików przez Assimp, rysuj tysiące obiektów jednym wywołaniem, odrzucaj niewidoczne bryły i przejdź na wielokrotne rysowanie pośrednie.',
    'outcome' => 'Wczytujesz zewnętrzne modele i utrzymujesz wysoką liczbę obiektów przy niskim narzucie CPU.',
    'level' => 'Średni',
    'color' => '#38bdf8',
    'icon' => 'layers2',
    'image' => 'assets/img/mod-modele.svg',
    'standard' => 'opengl',
    'stack' => ['Assimp', 'instancing', 'frustum culling', 'MDI'],
    'lessons' => [
        [
            'id' => 'assimp',
            'title' => 'Import modeli przez Assimp',
            'summary' => 'Scena, siatki, materiały, indeksy i mapowanie na bufory GPU.',
            'minutes' => 28,
            'xp' => 55,
            'objectives' => [
                'Wczytać model z pliku glTF/OBJ',
                'Przejść po hierarchii siatek',
                'Przesłać wierzchołki i materiały do GPU',
            ],
            'keywords' => ['Assimp', 'aiScene', 'aiMesh', 'glTF', 'material'],
            'files' => ['src/Model.cpp', 'src/Model.h', 'src/Mesh.cpp'],
            'content' => [
                ['type' => 'p', 'html' => 'Assimp wczytuje dziesiątki formatów i sprowadza je do wspólnej struktury <code>aiScene</code>. Każdy węzeł zawiera siatki, a każda siatka — wierzchołki, indeksy i numer materiału. Z tych danych budujesz własne bufory GPU.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Model.cpp', 'code' => <<<'CPP'
#include <assimp/Importer.hpp>
#include <assimp/scene.h>
#include <assimp/postprocess.h>

Assimp::Importer importer;
const aiScene* scene = importer.ReadFile(path,
    aiProcess_Triangulate |
    aiProcess_GenSmoothNormals |
    aiProcess_CalcTangentSpace |
    aiProcess_JoinIdenticalVertices |
    aiProcess_FlipUVs);

if (!scene || (scene->mFlags & AI_SCENE_FLAGS_INCOMPLETE) || !scene->mRootNode) {
    std::fprintf(stderr, "Assimp: %s\n", importer.GetErrorString());
    return false;
}

processNode(scene->mRootNode, scene);
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Konwersja siatki', 'code' => <<<'CPP'
void processMesh(aiMesh* mesh, const aiScene* scene) {
    std::vector<Vertex> vertices;
    std::vector<unsigned int> indices;

    vertices.reserve(mesh->mNumVertices);
    for (unsigned int i = 0; i < mesh->mNumVertices; ++i) {
        Vertex vertex{};
        vertex.position = {mesh->mVertices[i].x, mesh->mVertices[i].y, mesh->mVertices[i].z};
        if (mesh->HasNormals()) {
            vertex.normal = {mesh->mNormals[i].x, mesh->mNormals[i].y, mesh->mNormals[i].z};
        }
        if (mesh->mTextureCoords[0]) {
            vertex.uv = {mesh->mTextureCoords[0][i].x, mesh->mTextureCoords[0][i].y};
        }
        if (mesh->mTangents) {
            vertex.tangent = {mesh->mTangents[i].x, mesh->mTangents[i].y, mesh->mTangents[i].z};
        }
        vertices.push_back(vertex);
    }

    for (unsigned int i = 0; i < mesh->mNumFaces; ++i) {
        const aiFace& face = mesh->mFaces[i];
        for (unsigned int j = 0; j < face.mNumIndices; ++j) {
            indices.push_back(face.mIndices[j]);
        }
    }

    meshes.emplace_back(vertices, indices, loadMaterial(scene->mMaterials[mesh->mMaterialIndex]));
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/assimp.svg', 'alt' => 'Model kolumny lub budynku wczytany przez Assimp', 'caption' => 'Model z pliku składa się z wielu siatek. Każda siatka ma własny zakres indeksów i materiał.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Postprocessing', 'html' => 'Flagi Assimp są ważne: <code>Triangulate</code> zamienia quady na trójkąty, <code>FlipUVs</code> dopasowuje UV do OpenGL, a <code>CalcTangentSpace</code> przygotowuje dane pod normal mapping. Bez triangulacji rysowanie indeksami może dać błędne prymitywy.'],
                ['type' => 'list', 'items' => [
                    'Assimp zwraca wskaźniki ważne tylko do zniszczenia importera — kopiuj dane.',
                    'Materiały mapuj na własny format (albedo, roughness, metallic), nie trzymaj surowych struktur.',
                    'Dla glTF pamiętaj o osi Y-up i skali jednostek.',
                    'Duże modele ładuj asynchronicznie, żeby nie blokować klatki.',
                ]],
            ],
        ],
        [
            'id' => 'instancing',
            'title' => 'Instancing: tysiące obiektów w jednym draw callu',
            'summary' => 'Atrybuty instancji, dzielone siatki i macierze per instancja.',
            'minutes' => 26,
            'xp' => 55,
            'objectives' => [
                'Dodać atrybuty instancji do VAO',
                'Wywołać glDrawElementsInstanced',
                'Zredukować narzut CPU przy wielu identycznych obiektach',
            ],
            'keywords' => ['instancing', 'glVertexArrayBindingDivisor', 'glDrawElementsInstanced', 'per-instance'],
            'files' => ['src/Instancing.cpp', 'shaders/instanced.vert'],
            'content' => [
                ['type' => 'p', 'html' => 'Jeśli rysujesz ten sam model 10 000 razy, zmiana uniformów i wywołania rysowania zjedzą cały budżet CPU. Instancing pozwala wysłać jedną siatkę i tablicę macierzy per instancja — GPU wykona kopie sam.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Konfiguracja VAO dla instancji', 'code' => <<<'CPP'
GLuint instanceVbo = 0;
glCreateBuffers(1, &instanceVbo);

// 4 kolumny macierzy 4x4 = 4 atrybuty vec4
glVertexArrayVertexBuffer(vao, 1, instanceVbo, 0, sizeof(glm::mat4));
for (int i = 0; i < 4; ++i) {
    glVertexArrayAttribFormat(vao, 2 + i, 4, GL_FLOAT, GL_FALSE,
                              static_cast<GLuint>(sizeof(glm::vec4) * i));
    glVertexArrayAttribBinding(vao, 2 + i, 1);
    glEnableVertexArrayAttrib(vao, 2 + i);
    glVertexArrayBindingDivisor(vao, 1, 1);
}

// Dane aktualizujemy raz na klatkę
glNamedBufferData(instanceVbo,
                  static_cast<GLsizeiptr>(instances.size() * sizeof(glm::mat4)),
                  instances.data(), GL_DYNAMIC_DRAW);

shader.use();
glBindVertexArray(vao);
glDrawElementsInstanced(GL_TRIANGLES, indexCount, GL_UNSIGNED_INT, nullptr,
                        static_cast<GLsizei>(instances.size()));
CPP],
                ['type' => 'code', 'lang' => 'glsl', 'file' => 'shaders/instanced.vert', 'code' => <<<'GLSL'
#version 460 core

layout (location = 0) in vec3 aPosition;
layout (location = 1) in vec3 aNormal;

layout (location = 2) in vec4 aModel0;
layout (location = 3) in vec4 aModel1;
layout (location = 4) in vec4 aModel2;
layout (location = 5) in vec4 aModel3;

uniform mat4 uViewProjection;

out vec3 vNormal;
out vec3 vWorldPos;

void main() {
    mat4 model = mat4(aModel0, aModel1, aModel2, aModel3);
    vec4 world = model * vec4(aPosition, 1.0);
    vWorldPos = world.xyz;
    vNormal = mat3(model) * aNormal;
    gl_Position = uViewProjection * world;
}
GLSL],
                ['type' => 'image', 'src' => 'assets/img/instancing.svg', 'alt' => 'Siatka wielu kolorowych sześcianów narysowanych jednym wywołaniem', 'caption' => 'Wszystkie sześciany to jedna siatka i jedno wywołanie rysowania. Różnią się wyłącznie macierzą instancji.'],
                ['type' => 'callout', 'variant' => 'tip', 'title' => 'Divisor to klucz', 'html' => '<code>glVertexArrayBindingDivisor(vao, binding, 1)</code> sprawia, że atrybut zmienia się raz na instancję, a nie raz na wierzchołek. Bez tego każda kopia dostanie ten sam wierzchołek i zobaczysz jeden obiekt.'],
                ['type' => 'list', 'items' => [
                    'Instancing najlepiej działa dla identycznej geometrii.',
                    'Do kolorów i parametrów użyj dodatkowych atrybutów per-instancja.',
                    'Bufor instancji aktualizuj przez <code>glNamedBufferSubData</code> zamiast tworzyć nowy.',
                    'Dla bardzo wielu instancji rozważ SSBO zamiast atrybutów.',
                ]],
            ],
        ],
        [
            'id' => 'frustum-culling',
            'title' => 'Frustum culling: odrzucanie niewidocznego',
            'summary' => 'Płaszczyzny frustum, bryły otaczające i test widoczności.',
            'minutes' => 30,
            'xp' => 60,
            'objectives' => [
                'Wyliczyć sześć płaszczyzn frustum',
                'Zbudować AABB i przetestować je z frustum',
                'Odrzucać obiekty przed wysłaniem na GPU',
            ],
            'keywords' => ['frustum culling', 'AABB', 'bounding volume', 'plane', 'visibility'],
            'files' => ['src/Frustum.cpp', 'src/Frustum.h'],
            'content' => [
                ['type' => 'p', 'html' => 'GPU nie powinno dostawać geometrii, której kamera nie widzi. Frustum culling testuje bryłę otaczającą obiektu (najczęściej AABB lub sferę) względem sześciu płaszczyzn frustum. Odrzucone obiekty nie trafiają do listy rysowania.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Frustum.h', 'code' => <<<'CPP'
#pragma once
#include <glm/glm.hpp>
#include <array>

struct Plane {
    glm::vec3 normal;
    float distance;

    float signedDistance(const glm::vec3& point) const {
        return glm::dot(normal, point) + distance;
    }
};

struct Aabb {
    glm::vec3 min;
    glm::vec3 max;
    glm::vec3 center() const { return (min + max) * 0.5f; }
    glm::vec3 extents() const { return (max - min) * 0.5f; }
};

class Frustum {
public:
    void update(const glm::mat4& viewProjection);
    bool intersects(const Aabb& box) const;

private:
    std::array<Plane, 6> m_planes{};
};
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'src/Frustum.cpp', 'code' => <<<'CPP'
void Frustum::update(const glm::mat4& vp) {
    // Wiersze macierzy kombinowanej dają równania płaszczyzn.
    glm::vec4 rows[4] = {
        glm::vec4(vp[0][0], vp[1][0], vp[2][0], vp[3][0]),
        glm::vec4(vp[0][1], vp[1][1], vp[2][1], vp[3][1]),
        glm::vec4(vp[0][2], vp[1][2], vp[2][2], vp[3][2]),
        glm::vec4(vp[0][3], vp[1][3], vp[2][3], vp[3][3]),
    };

    auto setPlane = [](Plane& plane, const glm::vec4& p) {
        plane.normal = glm::vec3(p);
        plane.distance = p.w;
        float length = glm::length(plane.normal);
        plane.normal /= length;
        plane.distance /= length;
    };

    setPlane(m_planes[0], rows[3] + rows[0]); // lewa
    setPlane(m_planes[1], rows[3] - rows[0]); // prawa
    setPlane(m_planes[2], rows[3] + rows[1]); // dolna
    setPlane(m_planes[3], rows[3] - rows[1]); // górna
    setPlane(m_planes[4], rows[3] + rows[2]); // bliska
    setPlane(m_planes[5], rows[3] - rows[2]); // daleka
}

bool Frustum::intersects(const Aabb& box) const {
    glm::vec3 center = box.center();
    glm::vec3 extents = box.extents();

    for (const Plane& plane : m_planes) {
        float distance = plane.signedDistance(center);
        float radius = glm::dot(glm::abs(plane.normal), extents);
        if (distance + radius < 0.0f) return false;
    }
    return true;
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/frustum-culling.svg', 'alt' => 'Frustum kamery z widocznymi i odrzuconymi obiektami', 'caption' => 'Zielone obiekty są widoczne, czerwone odrzucone. Test AABB jest tani i wystarcza w większości scen.'],
                ['type' => 'callout', 'variant' => 'info', 'title' => 'Konserwatywny test', 'html' => 'AABB może dawać fałszywe trafienia (obiekt uznany za widoczny, choć nie jest), ale nigdy nie odrzuci widocznego obiektu. To bezpieczny kompromis — fałszywe trafienie kosztuje tylko jedno zbędne rysowanie.'],
                ['type' => 'list', 'items' => [
                    'Płaszczyzny frustum aktualizuj po policzeniu <code>projection * view</code>.',
                    'Dla obiektów obracanych trzymaj AABB w przestrzeni świata lub sferę.',
                    'Testuj najpierw sferę (tańsza), potem dokładniejszy AABB.',
                    'Culling na CPU jest prosty; w module compute zobaczysz wersję GPU-driven.',
                ]],
            ],
        ],
        [
            'id' => 'batching-indirect',
            'title' => 'Batching i rysowanie pośrednie',
            'summary' => 'Sortowanie po stanie, multi-draw indirect i bufory poleceń.',
            'minutes' => 32,
            'xp' => 60,
            'objectives' => [
                'Grupować rysowania według materiału i VAO',
                'Zbudować bufor poleceń indirect',
                'Użyć glMultiDrawElementsIndirect',
            ],
            'keywords' => ['batching', 'glMultiDrawElementsIndirect', 'DrawElementsIndirectCommand', 'AZDO'],
            'files' => ['src/Indirect.cpp', 'shaders/batch.vert'],
            'content' => [
                ['type' => 'p', 'html' => 'Każde wywołanie rysowania ma koszt na CPU. Batching łączy obiekty o tym samym stanie, a rysowanie pośrednie pozwala GPU odczytać parametry wywołania z bufora. To fundament nowoczesnych rendererów AZDO.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Struktura polecenia', 'code' => <<<'CPP'
struct DrawElementsIndirectCommand {
    GLuint count;         // liczba indeksów
    GLuint instanceCount; // liczba instancji
    GLuint firstIndex;    // offset w EBO
    GLuint baseVertex;    // dodawane do indeksów
    GLuint baseInstance;  // start instancji
};

std::vector<DrawElementsIndirectCommand> commands;
commands.push_back({mesh.indexCount, 1, mesh.firstIndex, mesh.baseVertex, 0});

GLuint commandBuffer = 0;
glCreateBuffers(1, &commandBuffer);
glNamedBufferData(commandBuffer,
                  static_cast<GLsizeiptr>(commands.size() * sizeof(DrawElementsIndirectCommand)),
                  commands.data(), GL_DYNAMIC_DRAW);
CPP],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Rysowanie', 'code' => <<<'CPP'
glBindVertexArray(sharedVao);
glBindBuffer(GL_DRAW_INDIRECT_BUFFER, commandBuffer);

glMultiDrawElementsIndirect(
    GL_TRIANGLES,
    GL_UNSIGNED_INT,
    nullptr,                              // offset w buforze poleceń
    static_cast<GLsizei>(commands.size()),// liczba poleceń
    0);                                   // stride 0 = polecenia ciasno w buforze

glBindBuffer(GL_DRAW_INDIRECT_BUFFER, 0);
CPP],
                ['type' => 'p', 'html' => 'W praktyce wszystkie siatki pakuje się do jednego VBO i EBO, a polecenia różnią się zakresem indeksów. Wtedy wystarczy jedno VAO i jedno wywołanie dla całej grupy.'],
                ['type' => 'code', 'lang' => 'cpp', 'file' => 'Sortowanie po stanie', 'code' => <<<'CPP'
std::sort(drawables.begin(), drawables.end(), [](const Drawable& a, const Drawable& b) {
    if (a.material != b.material) return a.material < b.material;
    if (a.vao != b.vao) return a.vao < b.vao;
    return a.depth < b.depth;
});

for (const Drawable& drawable : drawables) {
    if (drawable.material != currentMaterial) {
        currentMaterial = drawable.material;
        bindMaterial(currentMaterial);
    }
    drawable.draw();
}
CPP],
                ['type' => 'image', 'src' => 'assets/img/batching-indirect.svg', 'alt' => 'Diagram bufora poleceń indirect i rysowania wielokrotnego', 'caption' => 'CPU zapisuje polecenia, GPU je wykonuje. Przy dużych scenach polecenia może generować compute shader.'],
                ['type' => 'callout', 'variant' => 'warning', 'title' => 'Stride i offsety', 'html' => 'Ostatni argument <code>glMultiDrawElementsIndirect</code> to stride. Wartość 0 oznacza, że polecenia leżą ciasno w buforze. Jeśli dodasz własne pola, podaj rzeczywisty rozmiar struktury.'],
                ['type' => 'list', 'items' => [
                    'Batching zmniejsza liczbę wywołań, ale zwiększa zużycie pamięci na duże bufory.',
                    'Sortuj najpierw po materiale, potem po VAO — zmiana programu jest najdroższa.',
                    'Indirect pozwala też na zmianę liczby instancji bez synchronizacji CPU.',
                    'Nie nadużywaj indirect dla kilku obiektów — narzut przygotowania może przewyższyć zysk.',
                ]],
            ],
        ],
    ],
];
