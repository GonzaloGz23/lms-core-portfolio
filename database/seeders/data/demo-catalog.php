<?php

/**
 * Catálogo de demostración: 3 cursos completos.
 *
 * Por lección:
 *   - title:   string
 *   - content: string en texto plano; los párrafos se separan con \n\n
 *   - video:   bool, false = lección solo texto (introducciones y cierres)
 *   - free:    bool, true = visible sin comprar
 *
 * @return list<array{
 *     slug: string,
 *     title: string,
 *     description: string,
 *     syllabus: string,
 *     level: string,
 *     base_price: float,
 *     offer_price: float|null,
 *     duration_months: int,
 *     extension_price_month: float|null,
 *     is_published: bool,
 *     modules: list<array{
 *         title: string,
 *         description: string,
 *         lessons: list<array{title: string, content: string, video?: bool, free?: bool}>
 *     }>
 * }>
 */

return [
    // ─────────────────────────────────────────────────────────────
    // 1. Laravel desde cero
    // ─────────────────────────────────────────────────────────────
    [
        'slug'                  => 'laravel-desde-cero',
        'title'                 => 'Laravel desde cero: tu primera aplicación',
        'description'           => 'Aprendé Laravel construyendo una plataforma de cursos: rutas, modelos, relaciones, autenticación y permisos.',
        'syllabus'              => "Módulo 1: instalación y el ciclo de una petición.\nMódulo 2: migraciones, Eloquent y relaciones.\nMódulo 3: autenticación con Fortify y policies.",
        'level'                 => 'beginner',
        'base_price'            => 19900.0,
        'offer_price'           => 14900.0,
        'duration_months'       => 3,
        'extension_price_month' => 4900.0,
        'is_published'          => true,
        'modules'               => [
            [
                'title'       => 'Primeros pasos',
                'description' => 'Qué es Laravel, cómo se instala y cómo se organiza un proyecto.',
                'lessons'     => [
                    [
                        'title'   => 'Bienvenida al curso',
                        'content' => "Vas a construir una aplicación real: catálogo de cursos, módulos y lecciones, con autenticación y videos.\n\nNo vamos a memorizar comandos. La idea es entender qué problema resuelve cada pieza de Laravel y por qué está donde está.",
                        'video'   => false,
                        'free'    => true,
                    ],
                    [
                        'title'   => 'Instalando el entorno y creando el proyecto',
                        'content' => "Necesitás PHP 8.3 o superior, Composer y una base de datos. Con esas piezas, el comando laravel new crea el esqueleto completo.\n\nAl terminar vas a tener la aplicación corriendo en tu máquina y un repositorio listo para versionar.",
                        'free'    => true,
                    ],
                    [
                        'title'   => 'El ciclo de una petición: rutas, controladores y respuestas',
                        'content' => "Cada vez que el navegador pide una URL, Laravel busca una ruta, ejecuta un controlador y devuelve una respuesta.\n\nEntender ese recorrido te dice en qué archivo mirar cuando algo no funciona.",
                    ],
                    [
                        'title'   => 'Checklist de la primera semana',
                        'content' => "Antes de seguir: el proyecto arranca, podés cambiar una ruta y ver el resultado, y sabés qué hay en public frente al resto de las carpetas.\n\nSi algo falla, revisá la versión de PHP y los permisos de storage.",
                        'video'   => false,
                    ],
                ],
            ],
            [
                'title'       => 'Datos y Eloquent',
                'description' => 'Migraciones, modelos, relaciones y consultas.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: dónde vive la información',
                        'content' => "Una aplicación web es una forma cómoda de leer y escribir datos. La base guarda los hechos; la aplicación decide qué mostrar y cuándo.\n\nEn este módulo vas a modelar cursos, módulos y lecciones, y las relaciones entre ellos.",
                        'video'   => false,
                    ],
                    [
                        'title'   => 'Migraciones: versionar la base de datos',
                        'content' => "Una migración es un archivo que describe un cambio en la base: crear una tabla, agregar una columna, borrar un índice.\n\nComo está versionada en git, todo el equipo puede reconstruir la misma base con un solo comando.",
                    ],
                    [
                        'title'   => 'Modelos y relaciones uno a muchos',
                        'content' => "Un modelo representa una tabla y sus reglas. Una relación uno a muchos dice que un curso tiene muchos módulos, pero cada módulo pertenece a un solo curso.\n\nLaravel traduce esa idea a dos métodos: hasMany y belongsTo.",
                    ],
                    [
                        'title'   => 'Consultas con Eloquent y scopes',
                        'content' => "Eloquent evita escribir SQL a mano en el 90 por ciento de los casos. Los scopes agrupan condiciones que se repiten, como publicados u ordenados.\n\nUn scope bien nombrado hace que la consulta se lea como una frase.",
                    ],
                    [
                        'title'   => 'Errores comunes con migraciones',
                        'content' => "Los tres errores que más tiempo cuestan: correr migraciones sobre una base con datos incompatibles, olvidar el rollback y editar una migración que ya se ejecutó en otro entorno.\n\nLa regla práctica: una migración ya compartida no se toca, se agrega otra.",
                        'video'   => false,
                    ],
                ],
            ],
            [
                'title'       => 'Autenticación y autorización',
                'description' => 'Quién entra y qué puede hacer una vez adentro.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: quién puede hacer qué',
                        'content' => "Autenticación responde quién sos. Autorización responde qué podés hacer. Son dos preguntas distintas y conviene no mezclarlas.\n\nEn este módulo vas a implementar las dos con las herramientas de Laravel.",
                        'video'   => false,
                    ],
                    [
                        'title'   => 'Registro, login y sesiones con Fortify',
                        'content' => "Fortify provee las rutas y la lógica de registro, login, recuperación de contraseña y verificación de email.\n\nVos te ocupás de las vistas y de las reglas de negocio; Fortify del flujo seguro.",
                    ],
                    [
                        'title'   => 'Policies: permisos por recurso',
                        'content' => "Una policy concentra las reglas de un modelo: quién puede verlo, editarlo o borrarlo.\n\nSe escribe una vez y se reutiliza en controladores, vistas y componentes con el método can.",
                    ],
                    [
                        'title'   => 'Cierre del curso y próximos pasos',
                        'content' => "Ya tenés una aplicación con datos reales, autenticación y permisos. El siguiente paso es el video: subir archivos, procesarlos y reproducirlos con seguridad.\n\nEse es exactamente el camino de la Fase B de este proyecto.",
                        'video'   => false,
                    ],
                ],
            ],
        ],
    ],

    // ─────────────────────────────────────────────────────────────
    // 2. React + TypeScript
    // ─────────────────────────────────────────────────────────────
    [
        'slug'                  => 'react-typescript',
        'title'                 => 'React + TypeScript para frontends reales',
        'description'           => 'Componentes, estado, efectos y tipado estricto para construir interfaces que se mantienen en el tiempo.',
        'syllabus'              => "Módulo 1: componentes, props y estado.\nMódulo 2: efectos y datos remotos.\nMódulo 3: arquitectura y testing.",
        'level'                 => 'intermediate',
        'base_price'            => 24900.0,
        'offer_price'           => null,
        'duration_months'       => 4,
        'extension_price_month' => 5900.0,
        'is_published'          => true,
        'modules'               => [
            [
                'title'       => 'Fundamentos',
                'description' => 'Componentes, JSX, props y el estado que cambia con el usuario.',
                'lessons'     => [
                    [
                        'title'   => 'Qué vas a construir y cómo pensar en componentes',
                        'content' => "Vas a construir una interfaz real dividida en piezas pequeñas que se pueden entender por separado.\n\nUn componente es una función que recibe datos y devuelve interfaz. Nada más, y nada menos.",
                        'video'   => false,
                        'free'    => true,
                    ],
                    [
                        'title'   => 'JSX, props y composición',
                        'content' => "JSX parece HTML, pero es una forma de escribir llamadas a funciones que producen elementos.\n\nLas props son los datos que un componente recibe desde afuera: viajan en una sola dirección y el hijo no las modifica.",
                        'free'    => true,
                    ],
                    [
                        'title'   => 'Estado local y eventos',
                        'content' => "El estado es memoria que sobrevive entre renders. Cuando cambia, React vuelve a dibujar el componente.\n\nLos eventos conectan lo que hace el usuario con ese estado.",
                    ],
                    [
                        'title'   => 'TypeScript sin pelear: tipos que ayudan',
                        'content' => "TypeScript no está para pelear: está para que el editor te avise antes de abrir el navegador.\n\nUn tipo bien puesto documenta la forma de los datos y elimina una categoría entera de errores.",
                    ],
                ],
            ],
            [
                'title'       => 'Datos y efectos',
                'description' => 'Efectos secundarios, pedidos al servidor y formularios.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: el problema del estado compartido',
                        'content' => "Cuando dos componentes necesitan el mismo dato, el estado tiene que vivir más arriba.\n\nEn este módulo vas a decidir dónde poner cada pedazo de estado sin duplicarlo.",
                        'video'   => false,
                    ],
                    [
                        'title'   => 'useEffect y el ciclo de vida',
                        'content' => "useEffect sirve para sincronizar el componente con algo externo: una API, el título del documento, un timer.\n\nLa clave es la lista de dependencias: dice cuándo hay que volver a ejecutar el efecto.",
                    ],
                    [
                        'title'   => 'Consumo de APIs y estados de carga',
                        'content' => "Una pantalla que pide datos tiene al menos tres estados: cargando, con datos y con error.\n\nModelarlos explícitamente evita pantallas vacías que parecen rotas.",
                    ],
                    [
                        'title'   => 'Formularios controlados y validación',
                        'content' => "En un formulario controlado, el valor de cada campo vive en el estado y no en el DOM.\n\nEso permite validar en tiempo real y mostrar errores sin leer el HTML a mano.",
                    ],
                ],
            ],
            [
                'title'       => 'Arquitectura',
                'description' => 'Dónde poner cada cosa y cómo probarlo.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: dónde poner cada cosa',
                        'content' => "La pregunta no es qué carpeta crear, sino qué responsabilidad tiene cada pieza.\n\nEn este módulo separamos presentación, lógica y acceso a datos.",
                        'video'   => false,
                    ],
                    [
                        'title'   => 'Separar presentación de lógica',
                        'content' => "Un componente que pide datos, los transforma y los dibuja es difícil de probar y de reutilizar.\n\nExtraer la lógica a un hook o a una función pura deja el componente con una sola tarea.",
                    ],
                    [
                        'title'   => 'Testing de componentes',
                        'content' => "Un test de componente no verifica cómo está escrito, sino qué ve y qué puede hacer el usuario.\n\nBuscás texto, roles y etiquetas: lo mismo que usa una persona con lector de pantalla.",
                    ],
                    [
                        'title'   => 'Checklist antes de publicar',
                        'content' => "Antes de publicar: estados de carga, estados vacíos, errores visibles, textos alternativos y navegación con teclado.\n\nSi esos cinco puntos están cubiertos, la interfaz se siente terminada.",
                        'video'   => false,
                    ],
                ],
            ],
        ],
    ],

    // ─────────────────────────────────────────────────────────────
    // 3. SQL y modelado (borrador a propósito)
    // ─────────────────────────────────────────────────────────────
    [
        'slug'                  => 'sql-modelado',
        'title'                 => 'SQL y modelado de datos',
        'description'           => 'Consultas que escalan y modelos que no se rompen: del SELECT básico a las transacciones.',
        'syllabus'              => "Módulo 1: consultas, joins y agregaciones.\nMódulo 2: claves, índices y transacciones.",
        'level'                 => 'advanced',
        'base_price'            => 32900.0,
        'offer_price'           => 27900.0,
        'duration_months'       => 2,
        'extension_price_month' => 6900.0,
        'is_published'          => false,
        'modules'               => [
            [
                'title'       => 'Consultas esenciales',
                'description' => 'Pensar en conjuntos y combinar tablas.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: pensar en conjuntos',
                        'content' => "SQL no recorre filas una por una: describe el conjunto de resultados que querés.\n\nCambiar esa forma de pensar es la mitad del aprendizaje.",
                        'video'   => false,
                        'free'    => true,
                    ],
                    [
                        'title'   => 'SELECT, WHERE y ORDER BY',
                        'content' => "SELECT elige columnas, WHERE filtra filas y ORDER BY define el orden del resultado.\n\nSon tres decisiones independientes y conviene pensarlas por separado.",
                    ],
                    [
                        'title'   => 'JOINs explicados con ejemplos reales',
                        'content' => "Un join combina filas de dos tablas usando una condición. INNER deja solo las coincidencias; LEFT conserva todo lo de la izquierda.\n\nLa mayoría de los reportes raros nacen de un join mal elegido.",
                    ],
                    [
                        'title'   => 'Agregaciones y GROUP BY',
                        'content' => "COUNT, SUM y AVG resumen muchas filas en una. GROUP BY define qué constituye cada grupo.\n\nSi una columna no está agregada ni agrupada, la consulta está mal planteada.",
                    ],
                ],
            ],
            [
                'title'       => 'Modelado',
                'description' => 'Claves, índices, transacciones y concurrencia.',
                'lessons'     => [
                    [
                        'title'   => 'Introducción: normalizar sin dogma',
                        'content' => "Normalizar evita datos repetidos y contradicciones. Desnormalizar a veces mejora la lectura.\n\nLa decisión se toma midiendo, no por regla fija.",
                        'video'   => false,
                    ],
                    [
                        'title'   => 'Claves, índices y rendimiento',
                        'content' => "Un índice es una estructura que permite encontrar filas sin leer la tabla entera.\n\nTiene costo de escritura y espacio: se indexa lo que se busca, no todo.",
                    ],
                    [
                        'title'   => 'Transacciones y concurrencia',
                        'content' => "Una transacción agrupa operaciones que deben confirmarse juntas o ninguna.\n\nLos bloqueos evitan que dos procesos lean y escriban el mismo dato al mismo tiempo.",
                    ],
                    [
                        'title'   => 'Cierre: del modelo a la consulta',
                        'content' => "Un buen modelo hace que las consultas sean simples. Un mal modelo obliga a compensar con SQL complicado.\n\nAntes de optimizar una consulta, revisá el modelo.",
                        'video'   => false,
                    ],
                ],
            ],
        ],
    ],
];
