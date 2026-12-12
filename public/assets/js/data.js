/* GLQuest — dostęp do programu nauczania */

export const Data = {
    modules: [],
    lessons: [],
    lessonMap: new Map(),
    moduleMap: new Map(),
    totals: { modules: 0, lessons: 0, minutes: 0, xp: 0 },
    loaded: false,

    load(curriculum) {
        this.modules = Array.isArray(curriculum?.modules) ? curriculum.modules : [];
        this.lessons = [];
        this.lessonMap = new Map();
        this.moduleMap = new Map();

        for (const module of this.modules) {
            module.lessons = Array.isArray(module.lessons) ? module.lessons : [];
            this.moduleMap.set(module.id, module);
            for (const lesson of module.lessons) {
                lesson.moduleId = module.id;
                lesson.moduleTitle = module.title;
                this.lessons.push(lesson);
                this.lessonMap.set(lesson.id, lesson);
            }
        }

        this.totals = curriculum?.totals || {
            modules: this.modules.length,
            lessons: this.lessons.length,
            minutes: 0,
            xp: 0,
        };
        this.loaded = true;
    },

    lesson(id) {
        return this.lessonMap.get(id) || null;
    },

    module(id) {
        return this.moduleMap.get(id) || null;
    },

    moduleOf(lessonId) {
        const lesson = this.lesson(lessonId);
        return lesson ? this.module(lesson.moduleId) : null;
    },

    indexOf(lessonId) {
        return this.lessons.findIndex((lesson) => lesson.id === lessonId);
    },

    neighbors(lessonId) {
        const index = this.indexOf(lessonId);
        return {
            previous: index > 0 ? this.lessons[index - 1] : null,
            next: index >= 0 && index < this.lessons.length - 1 ? this.lessons[index + 1] : null,
        };
    },

    firstLesson() {
        return this.lessons[0] || null;
    },

    nextIncomplete(isComplete) {
        return this.lessons.find((lesson) => !isComplete(lesson.id)) || null;
    },

    moduleLessonIds(moduleId) {
        const module = this.module(moduleId);
        return module ? module.lessons.map((lesson) => lesson.id) : [];
    },

    search(query) {
        const q = String(query || '').trim().toLowerCase();
        if (!q) return { lessons: [], modules: [] };
        const lessons = [];
        const modules = [];

        for (const module of this.modules) {
            const haystack = `${module.title} ${module.subtitle} ${module.description} ${(module.stack || []).join(' ')}`.toLowerCase();
            if (haystack.includes(q)) modules.push(module);
        }

        for (const lesson of this.lessons) {
            const haystack = `${lesson.title} ${lesson.summary} ${lesson.moduleTitle} ${(lesson.objectives || []).join(' ')} ${(lesson.keywords || []).join(' ')}`.toLowerCase();
            if (haystack.includes(q)) lessons.push(lesson);
        }

        return { lessons, modules };
    },
};
