/* GLQuest — tryb GLSL dla CodeMirror 5 (bez zależności) */

(function (CodeMirror) {
    if (!CodeMirror || CodeMirror.modes.glsl) return;

    const KEYWORDS = (
        'const uniform buffer shared in out inout attribute varying coherent volatile restrict readonly writeonly ' +
        'layout centroid flat smooth noperspective patch sample invariant precise break continue do for while switch case default ' +
        'if else subroutine struct return discard true false precision highp mediump lowp'
    ).split(' ');

    const TYPES = (
        'void bool int uint float double vec2 vec3 vec4 bvec2 bvec3 bvec4 ivec2 ivec3 ivec4 uvec2 uvec3 uvec4 dvec2 dvec3 dvec4 ' +
        'mat2 mat3 mat4 mat2x2 mat2x3 mat2x4 mat3x2 mat3x3 mat3x4 mat4x2 mat4x3 mat4x4 ' +
        'sampler1D sampler2D sampler3D samplerCube sampler1DShadow sampler2DShadow samplerCubeShadow ' +
        'sampler1DArray sampler2DArray samplerCubeArray sampler2DMS sampler2DMSArray ' +
        'isampler2D isampler3D isamplerCube isampler2DArray usampler2D usampler3D usamplerCube usampler2DArray ' +
        'image1D image2D image3D imageCube image2DArray imageBuffer imageCubeArray ' +
        'iimage2D uimage2D atomic_uint'
    ).split(' ');

    const BUILTINS = (
        'gl_Position gl_PointSize gl_VertexID gl_InstanceID gl_FragCoord gl_FrontFacing gl_PointCoord gl_FragDepth ' +
        'gl_SampleID gl_SamplePosition gl_SampleMask gl_SampleMaskIn gl_ClipDistance gl_CullDistance gl_PrimitiveID ' +
        'gl_InvocationID gl_TessCoord gl_TessLevelOuter gl_TessLevelInner gl_PatchVerticesIn gl_WorkGroupID gl_LocalInvocationID ' +
        'gl_GlobalInvocationID gl_LocalInvocationIndex gl_NumWorkGroups gl_WorkGroupSize'
    ).split(' ');

    const FUNCTIONS = (
        'radians degrees sin cos tan asin acos atan sinh cosh tanh asinh acosh atanh pow exp log exp2 log2 sqrt inversesqrt ' +
        'abs sign floor trunc round roundEven ceil fract mod modf min max clamp mix step smoothstep isnan isinf ' +
        'length distance dot cross normalize faceforward reflect refract ' +
        'matrixCompMult outerProduct transpose determinant inverse ' +
        'lessThan lessThanEqual greaterThan greaterThanEqual equal notEqual any all not ' +
        'texture textureProj textureLod textureOffset texelFetch texelFetchOffset textureProjOffset textureLodOffset ' +
        'textureProjLod textureProjLodOffset textureGrad textureGradOffset textureProjGrad textureProjGradOffset ' +
        'textureSize textureQueryLod textureQueryLevels textureSamples ' +
        'dFdx dFdy fwidth interpolateAtCentroid interpolateAtSample interpolateAtOffset ' +
        'imageLoad imageStore imageSize imageSamples imageAtomicAdd imageAtomicMin imageAtomicMax imageAtomicAnd imageAtomicOr imageAtomicXor imageAtomicExchange ' +
        'atomicAdd atomicMin atomicMax atomicAnd atomicOr atomicXor atomicExchange atomicCompSwap ' +
        'memoryBarrier memoryBarrierShared memoryBarrierBuffer memoryBarrierImage groupMemoryBarrier barrier ' +
        'bitfieldExtract bitfieldInsert bitfieldReverse bitCount findLSB findMSB ' +
        'packUnorm2x16 packing helpers'
    ).split(' ');

    function words(list) {
        const set = Object.create(null);
        for (const word of list) set[word] = true;
        return set;
    }

    const KEYWORD_SET = words(KEYWORDS);
    const TYPE_SET = words(TYPES);
    const BUILTIN_SET = words(BUILTINS);
    const FUNCTION_SET = words(FUNCTIONS);

    function tokenBase(stream, state) {
        if (state.inComment) {
            if (stream.skipTo('*/')) {
                stream.match('*/');
                state.inComment = false;
            } else {
                stream.skipToEnd();
            }
            return 'comment';
        }

        if (stream.eatSpace()) return null;

        if (stream.match('//')) {
            stream.skipToEnd();
            return 'comment';
        }
        if (stream.match('/*')) {
            state.inComment = true;
            if (stream.skipTo('*/')) {
                stream.match('*/');
                state.inComment = false;
            } else {
                stream.skipToEnd();
            }
            return 'comment';
        }

        if (stream.match(/^#\s*[a-zA-Z_]+/)) {
            stream.skipToEnd();
            return 'meta';
        }

        if (stream.match(/^(?:0[xX][0-9a-fA-F]+[uU]?|\d+\.\d*(?:[eE][+-]?\d+)?[fF]?|\.\d+(?:[eE][+-]?\d+)?[fF]?|\d+(?:[eE][+-]?\d+)?[uU]?)/)) {
            return 'number';
        }

        if (stream.match(/^[A-Za-z_]\w*/)) {
            const word = stream.current();
            if (KEYWORD_SET[word]) return 'keyword';
            if (TYPE_SET[word]) return 'type';
            if (BUILTIN_SET[word]) return 'builtin';
            if (FUNCTION_SET[word]) return 'builtin';
            return 'variable';
        }

        if (stream.match(/^(?:<<|>>|<=|>=|==|!=|&&|\|\||\+\+|--|\+=|-=|\*=|\/=|%=|&=|\|=|\^=|::)/)) {
            return 'operator';
        }

        if (stream.match(/^[+\-*/%=<>!&|^~?:]/)) return 'operator';

        if (stream.match(/^[{}()[\];,.]/)) return 'punctuation';

        stream.next();
        return null;
    }

    CodeMirror.defineMode('glsl', function () {
        return {
            startState() {
                return { inComment: false };
            },
            token: tokenBase,
            lineComment: '//',
            blockCommentStart: '/*',
            blockCommentEnd: '*/',
            fold: 'brace',
        };
    });

    CodeMirror.defineMIME('text/x-glsl', 'glsl');
}(window.CodeMirror));
