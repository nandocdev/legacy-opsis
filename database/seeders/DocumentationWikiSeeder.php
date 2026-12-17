<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\CommunicationsModule\Models\Category;
use App\Modules\CoreModule\Models\User;
use App\Modules\DocumentationModule\Models\WikiArticle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentationWikiSeeder extends Seeder
{
    /**
     * Contenido de ayuda para Wiki / Ayuda (documentation.index → /docs).
     *
     * Tablas: documentation_articles + categorizables + categories.
     * Idempotente: categorías y artículos se actualizan por slug.
     * Las visitas existentes se conservan al volver a ejecutar el seeder.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
        // autor where email = ferncastillo@css.gob.pa 
        $author = User::query()-> where("email", "ferncastillo@css.gob.pa")->first();
            

            if ($author === null) {
                $author = User::factory()->create([
                    'name' => 'Supervisor WFM',
                    'email' => 'admin_wfm@css.gob.pa',
                ]);
            }

            $categories = $this->seedCategories();
            $this->seedArticles((int) $author->id, $categories);
        });
    }

    /**
     * @return array<string, int> mapa slug => id
     */
    private function seedCategories(): array
    {
        $data = [
            ['name' => 'Guía de Inicio', 'slug' => 'wiki-guia-inicio', 'description' => 'Orientación general, navegación y conceptos esenciales de OPSIS.', 'color' => '#3B82F6', 'sort_order' => 10],
            ['name' => 'Mi Trabajo', 'slug' => 'wiki-mi-trabajo', 'description' => 'Autogestión de horarios, jornadas, permisos y cambios de turno.', 'color' => '#10B981', 'sort_order' => 11],
            ['name' => 'Planificación y Operación', 'slug' => 'wiki-planificacion-operacion', 'description' => 'Programación WFM, importaciones, cobertura y seguimiento operativo.', 'color' => '#F59E0B', 'sort_order' => 12],
            ['name' => 'Calidad y Contact Center', 'slug' => 'wiki-calidad-contact-center', 'description' => 'Evaluaciones, calibraciones, coaching y registro de interacciones.', 'color' => '#8B5CF6', 'sort_order' => 13],
            ['name' => 'Soporte y Tickets', 'slug' => 'wiki-soporte-tickets', 'description' => 'Registro de solicitudes, seguimiento y atención de incidencias.', 'color' => '#EF4444', 'sort_order' => 14],
            ['name' => 'FAQ y Accesos', 'slug' => 'wiki-faq-accesos', 'description' => 'Acceso al sistema, permisos, notificaciones y preguntas frecuentes.', 'color' => '#6B7280', 'sort_order' => 15],
            ['name' => 'Personal y Organización', 'slug' => 'wiki-personal-organizacion', 'description' => 'Expedientes, equipos, adscripciones y estructura organizacional.', 'color' => '#0F766E', 'sort_order' => 16],
            ['name' => 'Reportes e Indicadores', 'slug' => 'wiki-reportes-indicadores', 'description' => 'Lectura de tableros, reportes operativos y análisis de resultados.', 'color' => '#7C3AED', 'sort_order' => 17],
        ];

        $ids = [];

        foreach ($data as $row) {
            $category = Category::updateOrCreate(
                ['slug' => $row['slug']],
                $row + ['is_active' => true]
            );

            $ids[$row['slug']] = (int) $category->id;
        }

        return $ids;
    }

    /**
     * @param array<string, int> $categoryIds
     */
    private function seedArticles(int $authorId, array $categoryIds): void
    {
        $articles = [
            [
                'title' => 'Bienvenido a OPSIS: guía de primeros pasos',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 1,
                'view_count' => 800,
                'content' => '<p>OPSIS reúne herramientas para la gestión de personal, planificación WFM, operación, calidad, Contact Center, soporte y conocimiento. Las opciones visibles dependen del perfil y de los permisos asignados a cada cuenta.</p><h3>Para comenzar</h3><ol><li>Inicia sesión con tu cuenta institucional.</li><li>Revisa el Dashboard y las notificaciones pendientes.</li><li>Entra a <strong>Mi Trabajo</strong> para consultar tu horario y solicitudes.</li><li>Utiliza la Wiki / Ayuda cuando necesites conocer el funcionamiento de una pantalla.</li></ol><p>Si no encuentras una opción, comprueba primero que estás utilizando la cuenta correcta. Si el problema continúa, solicita apoyo a tu supervisor o a Soporte.</p>',
            ],
            [
                'title' => 'Cómo consultar Mi Horario y Mi Jornada',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 2,
                'view_count' => 650,
                'content' => '<p>En <strong>Mi Trabajo → Mi Horario</strong> consulta la programación de la semana, los turnos y las actividades registradas. <strong>Mi Jornada</strong> permite concentrarte en el día actual.</p><h3>Qué revisar</h3><ul><li>Fecha y semana seleccionadas.</li><li>Hora de inicio y fin del turno.</li><li>Actividades planificadas y excepciones visibles.</li><li>Actualizaciones o cambios comunicados por tu supervisor.</li></ul><p>Si identificas una diferencia, registra la fecha, el turno esperado y lo que muestra el sistema. Comunícalo por el canal definido por tu equipo; no asumas que una solicitud pendiente ya modificó tu horario.</p>',
            ],
            [
                'title' => 'Cómo solicitar permisos y ausencias',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 3,
                'view_count' => 600,
                'content' => '<p>Utiliza <strong>Mi Trabajo → Solicitar Permiso</strong> para registrar una ausencia o permiso disponible en el catálogo. Selecciona el tipo correspondiente, indica el periodo solicitado y completa la justificación o los datos requeridos por el formulario.</p><h3>Antes de enviar</h3><ul><li>Verifica las fechas y horas.</li><li>Comprueba que el tipo de permiso sea el correcto.</li><li>Adjunta la documentación solicitada cuando aplique.</li><li>Envía la solicitud y conserva su referencia o estado.</li></ul><p>La solicitud debe seguir el flujo de revisión y aprobación configurado. Hasta recibir confirmación, no la consideres aprobada ni asumas que el horario ya fue actualizado.</p>',
            ],
            [
                'title' => 'Cómo solicitar un cambio de turno',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 4,
                'view_count' => 580,
                'content' => '<p>La opción <strong>Cambios de Turno</strong> permite registrar una solicitud de intercambio (swap), cuando esta funcionalidad esté habilitada para tu perfil y equipo.</p><h3>Proceso recomendado</h3><ol><li>Consulta tu turno actual y el turno que deseas intercambiar.</li><li>Selecciona el compañero y la fecha correspondiente, si el formulario lo requiere.</li><li>Revisa las condiciones y confirma los datos antes de enviar.</li><li>Consulta el historial para conocer el estado de la solicitud.</li></ol><p>Un intercambio no modifica por sí solo la programación. Espera la aprobación correspondiente y verifica el horario actualizado antes de asumir el nuevo turno.</p>',
            ],
            [
                'title' => 'Mi Equipo: consulta de integrantes y asistencia',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 5,
                'view_count' => 320,
                'content' => '<p><strong>Mi Equipo</strong> ofrece al supervisor una vista de los colaboradores bajo su ámbito de consulta, junto con información de programación y asistencia disponible.</p><h3>Uso recomendado</h3><ul><li>Confirma el equipo y el periodo seleccionado.</li><li>Revisa los estados y las novedades que requieren seguimiento.</li><li>Abre el detalle del colaborador para validar el contexto antes de actuar.</li><li>Registra o canaliza las incidencias según el procedimiento interno.</li></ul><p>La información mostrada está condicionada por el alcance organizacional y los permisos del usuario. Si falta un integrante, solicita revisar su asignación o ámbito de supervisión.</p>',
            ],
            [
                'title' => 'Planificación semanal: flujo general de trabajo',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 6,
                'view_count' => 280,
                'content' => '<p>La planificación semanal organiza los turnos y actividades de los equipos para un periodo determinado. El trabajo debe realizarse en el contexto de la semana y del equipo correctos.</p><h3>Secuencia recomendada</h3><ol><li>Confirma el periodo que vas a planificar.</li><li>Revisa la demanda, la dotación y las restricciones conocidas.</li><li>Prepara o importa la programación.</li><li>Ejecuta la validación y revisa conflictos y colaboradores sin asignación.</li><li>Corrige las observaciones y vuelve a validar.</li><li>Publica únicamente cuando la planificación esté revisada y autorizada.</li></ol><p>Una planificación publicada puede quedar sujeta a un flujo específico para gestionar cambios posteriores. Comprueba el estado de publicación antes de intentar modificarla.</p>',
            ],
            [
                'title' => 'Importar horarios desde un archivo CSV',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 7,
                'view_count' => 260,
                'content' => '<p>La importación permite cargar una programación preparada externamente. Antes de seleccionar el archivo, confirma que corresponde a la semana y al formato esperado por OPSIS.</p><h3>Pasos</h3><ol><li>Abre la importación desde la semana que deseas trabajar.</li><li>Selecciona el archivo CSV generado con la plantilla o estructura vigente.</li><li>Ejecuta la validación disponible.</li><li>Revisa el resumen: registros considerados, asignaciones, colaboradores sin asignación y conflictos detectados.</li><li>Corrige el archivo o los datos de origen y repite la validación cuando sea necesario.</li><li>Distribuye o publica la programación siguiendo las acciones habilitadas para el periodo.</li></ol><p><strong>Importante:</strong> que el archivo se haya cargado no significa que todos los turnos estén asignados ni que la semana esté lista para publicar. Utiliza los resultados de validación como criterio de revisión.</p>',
            ],
            [
                'title' => 'Cómo interpretar conflictos y colaboradores sin asignación',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 8,
                'view_count' => 240,
                'content' => '<p>La validación de una planificación identifica condiciones que requieren revisión antes de distribuir o publicar los horarios.</p><ul><li><strong>Sin asignación:</strong> colaborador incluido en el alcance de la planificación que no tiene una asignación de turno reconocida.</li><li><strong>Conflicto:</strong> condición detectada por las reglas de validación que puede impedir o cuestionar una asignación.</li><li><strong>Cobertura:</strong> relación entre la necesidad operativa y los recursos programados para el periodo.</li></ul><p>Abre el detalle disponible para identificar al colaborador, la fecha y el motivo. No reduzcas el número de conflictos manualmente ni publiques para ocultar observaciones: corrige la causa y ejecuta nuevamente la validación.</p>',
            ],
            [
                'title' => 'Turnos base y actividades intradía',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 9,
                'view_count' => 220,
                'content' => '<p>Los <strong>turnos base</strong> definen la estructura horaria asignable. Las <strong>actividades intradía</strong> representan bloques o actividades que se organizan dentro de la jornada, de acuerdo con la configuración operativa.</p><p>Los catálogos relacionados permiten administrar tipos de actividad, motivos de ausencia y estados de agente. Antes de cambiar un catálogo, confirma el impacto sobre las programaciones existentes y sigue el proceso de autorización correspondiente.</p><p>Si una actividad no aparece en la planificación, verifica primero que el catálogo esté activo y que el periodo o equipo seleccionado sea el correcto.</p>',
            ],
            [
                'title' => 'Torre de Control y monitoreo en tiempo real',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 10,
                'view_count' => 410,
                'content' => '<p><strong>Operación → Torre de Control</strong> concentra indicadores y señales del estado operativo. La pantalla de <strong>Tiempo Real</strong> permite profundizar en estados de agentes, adherencia y comportamiento de colas, según las fuentes conectadas.</p><h3>Cómo utilizarla</h3><ul><li>Confirma el rango de tiempo y el ámbito seleccionado.</li><li>Identifica alertas y desviaciones que requieran atención.</li><li>Abre el detalle del equipo, agente o cola antes de escalar.</li><li>Contrasta la información con la fuente operativa cuando existan diferencias.</li></ul><p>Los indicadores dependen de la disponibilidad y actualización de sus fuentes. Una pantalla sin datos recientes no debe interpretarse automáticamente como ausencia de actividad.</p>',
            ],
            [
                'title' => 'Forecast, dotación y capacidad: para qué sirve cada vista',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 11,
                'view_count' => 230,
                'content' => '<p>Las herramientas de Forecast, Dotación y Capacidad apoyan el análisis previo a la programación.</p><ul><li><strong>Forecast:</strong> consulta la demanda estimada para el periodo disponible.</li><li><strong>Dotación:</strong> analiza los recursos requeridos o disponibles frente a la demanda.</li><li><strong>Capacidad:</strong> permite revisar si la capacidad planificada responde a las necesidades del servicio.</li><li><strong>Merma:</strong> ayuda a considerar el tiempo que no está disponible para atender demanda productiva.</li><li><strong>Escenarios:</strong> facilita comparar alternativas de planificación.</li></ul><p>Antes de comparar resultados, verifica el periodo, intervalo, cola o equipo y los supuestos utilizados. Una proyección es una estimación y debe revisarse junto con los datos operativos.</p>',
            ],
            [
                'title' => 'Reporte Diario: consulta y lectura de resultados',
                'category' => 'wiki-reportes-indicadores',
                'sort_order' => 12,
                'view_count' => 210,
                'content' => '<p><strong>Operación → Reporte Diario</strong> reúne información del periodo consultado para facilitar la revisión de resultados e incidencias.</p><h3>Buenas prácticas</h3><ol><li>Selecciona la fecha o periodo que deseas analizar.</li><li>Confirma el equipo o colaborador incluido en el alcance.</li><li>Revisa primero el resumen de indicadores.</li><li>Consulta el detalle individual y las incidencias para comprender variaciones.</li><li>Documenta el contexto antes de comunicar conclusiones.</li></ol><p>Los resultados deben interpretarse considerando filtros, cobertura de datos y reglas de cálculo vigentes. No compares periodos con filtros diferentes sin indicarlo.</p>',
            ],
            [
                'title' => 'Indicadores de desempeño: lectura responsable',
                'category' => 'wiki-reportes-indicadores',
                'sort_order' => 13,
                'view_count' => 190,
                'content' => '<p>Los tableros de desempeño resumen distintas dimensiones de la operación. Cada indicador puede tener una fuente, una ventana temporal y una regla de cálculo diferente.</p><p>Al revisar un KPI, identifica su nombre, periodo, unidad de medida, filtros aplicados y población incluida. Si el tablero ofrece comparación, confirma que ambos periodos utilizan criterios equivalentes.</p><p>Un indicador aislado no explica por sí solo el desempeño de una persona o equipo. Antes de tomar decisiones, revisa tendencias, volumen de actividad, incidencias y contexto operativo.</p>',
            ],
            [
                'title' => 'Calidad: evaluaciones, resultados y feedback',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 14,
                'view_count' => 250,
                'content' => '<p>El módulo de Calidad permite gestionar evaluaciones de interacciones, consultar resultados y dar seguimiento al feedback.</p><h3>Flujo de trabajo</h3><ol><li>Accede a Evaluaciones y selecciona o crea una evaluación según tus permisos.</li><li>Revisa la interacción y aplica los criterios del formulario vigente.</li><li>Guarda la evaluación y consulta su resultado.</li><li>Cuando corresponda, registra feedback y acuerda acciones de mejora.</li><li>Da seguimiento a los compromisos mediante las herramientas de coaching disponibles.</li></ol><p>Aplica los criterios de forma consistente y sustenta los hallazgos con evidencia de la interacción. Evita incluir datos personales innecesarios en comentarios.</p>',
            ],
            [
                'title' => 'Calibraciones: alinear criterios de evaluación',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 15,
                'view_count' => 170,
                'content' => '<p>Las calibraciones permiten comparar cómo distintos evaluadores aplican los criterios de calidad sobre una misma interacción o ejercicio de revisión.</p><p>Durante la sesión, revisa el formulario y los criterios vigentes, registra la evaluación individual y utiliza la comparación disponible para identificar diferencias de interpretación.</p><p>Documenta los acuerdos y las aclaraciones necesarias para futuras evaluaciones. La calibración busca consistencia en la aplicación de criterios; no debe utilizarse para modificar resultados sin evidencia o autorización.</p>',
            ],
            [
                'title' => 'Coaching y planes de mejora',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 16,
                'view_count' => 160,
                'content' => '<p>El coaching convierte los hallazgos de calidad o desempeño en acciones concretas de acompañamiento.</p><h3>Una sesión útil debe incluir</h3><ul><li>El comportamiento o resultado que se desea trabajar.</li><li>La evidencia y el contexto que sustentan la observación.</li><li>El acuerdo de mejora y las acciones esperadas.</li><li>Una fecha o mecanismo de seguimiento.</li><li>El registro de avances y próximos pasos.</li></ul><p>Utiliza un lenguaje respetuoso, específico y orientado a la mejora. Registra únicamente información relacionada con el objetivo de la sesión.</p>',
            ],
            [
                'title' => 'Centro de Contacto: registrar casos y llamadas',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 17,
                'view_count' => 300,
                'content' => '<p>El registro de llamadas y casos documenta las interacciones atendidas y facilita su consulta posterior.</p><h3>Al crear un registro</h3><ol><li>Selecciona la cola y el canal correspondientes.</li><li>Indica el subtipo de caso que mejor describe la gestión.</li><li>Completa los campos requeridos por el formulario.</li><li>Resume la interacción con información objetiva y suficiente.</li><li>Guarda el registro y verifica que aparezca en la consulta correspondiente.</li></ol><p>Utiliza datos reales y evita incluir credenciales, información sensible o detalles que no sean necesarios para la atención. Si el registro corresponde a una interacción en curso, sigue el flujo de inicio y cierre configurado.</p>',
            ],
            [
                'title' => 'Base de Conocimiento vs Wiki / Ayuda',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 18,
                'view_count' => 500,
                'content' => '<p>OPSIS dispone de dos espacios con objetivos distintos:</p><ul><li><strong>Base de Conocimiento (/knowledge):</strong> contiene información operativa del negocio, como procedimientos, guiones, orientaciones y criterios que apoyan la atención.</li><li><strong>Wiki / Ayuda (/docs):</strong> explica cómo utilizar OPSIS, sus módulos, pantallas y flujos del sistema.</li></ul><p>Si necesitas saber cómo atender una consulta, busca en la Base de Conocimiento. Si necesitas saber dónde registrar una gestión o cómo utilizar una función del sistema, consulta esta Wiki.</p><p>Si detectas información desactualizada, comunícalo al responsable del contenido para que pueda revisarse.</p>',
            ],
            [
                'title' => 'Soporte: crear y dar seguimiento a un ticket',
                'category' => 'wiki-soporte-tickets',
                'sort_order' => 19,
                'view_count' => 380,
                'content' => '<p>Utiliza <strong>Soporte → Mis Tickets</strong> para reportar una incidencia o solicitar asistencia. Describe el problema con suficiente contexto para que el equipo pueda reproducirlo o investigarlo.</p><h3>Incluye en el ticket</h3><ul><li>Una descripción breve y concreta del problema.</li><li>El módulo o pantalla donde ocurre.</li><li>Fecha y hora aproximada.</li><li>Pasos realizados antes del error.</li><li>Mensaje de error o evidencia no sensible, cuando esté disponible.</li><li>El impacto operativo y la cantidad de usuarios afectados, si se conoce.</li></ul><p>Consulta el estado y responde en el mismo ticket cuando Soporte solicite información. No adjuntes contraseñas, tokens ni datos personales que no sean indispensables. Los tiempos de atención dependen de la prioridad y de los SLA configurados para cada categoría.</p>',
            ],
            [
                'title' => 'Archivos: explorador y centro de descargas',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 20,
                'view_count' => 150,
                'content' => '<p><strong>Archivos → Explorador de Archivos</strong> permite navegar por los recursos disponibles para tu cuenta. El <strong>Centro de Descargas</strong> reúne los archivos preparados para descarga, según las funciones habilitadas.</p><p>Respeta la estructura de carpetas, las cuotas y los permisos de acceso. Antes de compartir un archivo, confirma que los destinatarios están autorizados para consultar su contenido.</p><p>Si no puedes cargar o descargar un archivo, verifica el tamaño, el formato permitido y el espacio disponible. Si el problema persiste, abre un ticket e indica el nombre del archivo y la operación que intentabas realizar.</p>',
            ],
            [
                'title' => 'Personal y expedientes: consulta de colaboradores',
                'category' => 'wiki-personal-organizacion',
                'sort_order' => 21,
                'view_count' => 140,
                'content' => '<p>El módulo de Personal centraliza la consulta y administración de los registros de colaboradores, de acuerdo con los permisos del usuario.</p><p>Al consultar un expediente, confirma la identidad del colaborador y utiliza la información únicamente para fines laborales autorizados. Para crear o actualizar un registro, completa los campos obligatorios y revisa los datos antes de guardar.</p><p>Las operaciones de importación y exportación pueden estar restringidas por permisos específicos. No compartas listados de personal fuera de los canales institucionales autorizados.</p>',
            ],
            [
                'title' => 'Equipos, asignaciones y supervisión',
                'category' => 'wiki-personal-organizacion',
                'sort_order' => 22,
                'view_count' => 130,
                'content' => '<p>Los equipos permiten organizar colaboradores para la operación y planificación. Las asignaciones organizacionales y las relaciones de supervisión determinan otros ámbitos de consulta y responsabilidad.</p><p>Antes de registrar un traslado o cambio, identifica si corresponde a una membresía de equipo, una adscripción organizacional o una relación de supervisión. Son conceptos relacionados, pero no equivalentes.</p><p>Después de guardar un cambio, verifica que el colaborador aparezca en el equipo y ámbito correctos. Si una persona no aparece en una vista, solicita revisar su asignación y el alcance de acceso del usuario que consulta.</p>',
            ],
            [
                'title' => 'Estructura organizacional: unidades, cargos y responsables',
                'category' => 'wiki-personal-organizacion',
                'sort_order' => 23,
                'view_count' => 120,
                'content' => '<p>La estructura organizacional representa las unidades y sus relaciones jerárquicas. Los cargos se vinculan a unidades organizacionales y las responsabilidades permiten identificar quién ejerce una función de conducción o referencia.</p><p>Al crear o modificar una unidad, revisa su nombre, unidad superior, estado y responsable. Antes de mover una unidad, considera el efecto sobre las unidades dependientes y las asignaciones relacionadas.</p><p>Los cambios organizacionales deben responder a una decisión autorizada y registrarse de forma consistente. No utilices equipos operativos como sustituto de la estructura organizacional.</p>',
            ],
            [
                'title' => 'Roles, permisos y acceso al menú',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 24,
                'view_count' => 450,
                'content' => '<p>El menú y las acciones disponibles dependen de los permisos asignados a la cuenta y, en algunas pantallas, del ámbito organizacional del usuario.</p><h3>Si no ves una opción</h3><ol><li>Confirma que iniciaste sesión con la cuenta correcta.</li><li>Verifica si la opción pertenece a otro grupo del menú.</li><li>Comprueba con tu supervisor si tu función requiere acceso a esa herramienta.</li><li>Si el acceso fue autorizado, solicita al administrador que revise el rol, los permisos y el ámbito organizacional.</li></ol><p>No utilices cuentas compartidas ni solicites credenciales de otra persona. Los permisos deben asignarse individualmente y de acuerdo con las responsabilidades del puesto.</p>',
            ],
            [
                'title' => 'Notificaciones: consulta y seguimiento',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 25,
                'view_count' => 110,
                'content' => '<p>El centro de notificaciones permite consultar avisos y novedades generados por los módulos habilitados en OPSIS.</p><p>Revisa el contenido, identifica si requiere una acción y accede al módulo relacionado para completar la gestión. Una notificación informa sobre un evento, pero no sustituye la revisión del estado real de una solicitud, aprobación o tarea.</p><p>Si esperabas una notificación y no aparece, comprueba primero el estado de la operación en su módulo de origen. Si el problema continúa, informa la fecha, el evento esperado y la cuenta afectada a Soporte.</p>',
            ],
            [
                'title' => 'Preguntas frecuentes de navegación y búsqueda',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 26,
                'view_count' => 420,
                'content' => '<p><strong>¿Cómo busco un artículo?</strong> Utiliza el campo de búsqueda de /docs; puedes buscar por título o por palabras presentes en el contenido.</p><p><strong>¿Cómo filtro por tema?</strong> Selecciona una categoría en el panel de navegación y restablece los filtros cuando quieras volver a consultar todos los artículos.</p><p><strong>¿Por qué no abre un artículo?</strong> La vista pública solo muestra artículos publicados. Si el enlace no funciona, confirma que la dirección esté completa y que el artículo siga disponible.</p><p><strong>¿Cómo reporto un error?</strong> Abre un ticket con el enlace, el resultado esperado y lo que ocurrió.</p>',
            ],
            [
                'title' => 'Administrar artículos de la Wiki',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 27,
                'view_count' => 90,
                'content' => '<p>La administración de la Wiki está destinada a usuarios autorizados para gestionar artículos. Desde el espacio de administración se pueden mantener los contenidos que luego se muestran en /docs.</p><h3>Recomendaciones editoriales</h3><ul><li>Utiliza títulos claros que describan una tarea o pregunta.</li><li>Organiza el contenido en contexto, pasos, permisos o restricciones y resultado esperado.</li><li>Incluye únicamente rutas, nombres de pantallas y permisos que hayan sido verificados.</li><li>Revisa enlaces, ortografía y vigencia antes de publicar.</li><li>Retira o actualiza instrucciones que ya no correspondan al sistema.</li></ul><p>Un artículo en borrador no debe comunicarse como procedimiento vigente. Después de publicar, abre el artículo desde la vista pública para comprobar su presentación.</p>',
            ],
            [
                'title' => 'Plantilla para nuevos artículos (borrador de ejemplo)',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 99,
                'view_count' => 0,
                'is_published' => false,
                'content' => '<h3>Objetivo</h3><p>Explica qué tarea permite realizar el procedimiento y a quién está dirigido.</p><h3>Antes de comenzar</h3><ul><li>Requisitos previos:</li><li>Rol o permiso requerido:</li><li>Datos que se deben tener disponibles:</li></ul><h3>Procedimiento</h3><ol><li>Primer paso.</li><li>Segundo paso.</li><li>Verificación del resultado.</li></ol><h3>Resultado esperado</h3><p>Describe cómo confirmar que la tarea se completó correctamente.</p><h3>Ayuda y palabras clave</h3><p>Indica a quién contactar si ocurre un problema y agrega términos que faciliten la búsqueda.</p>',
            ],
        ];

        foreach ($articles as $row) {
            $slug = Str::slug($row['title']);
            $categorySlug = $row['category'];

            $article = WikiArticle::firstOrNew(['slug' => $slug]);
            $isNew = ! $article->exists;

            $article->fill([
                'title' => $row['title'],
                'content' => $row['content'],
                'is_published' => $row['is_published'] ?? true,
                'author_id' => $authorId,
                'sort_order' => $row['sort_order'] ?? 0,
            ]);

            if ($isNew) {
                $article->view_count = $row['view_count'] ?? 0;
            }

            $article->save();

            if (isset($categoryIds[$categorySlug])) {
                $article->categories()->sync([$categoryIds[$categorySlug]]);
            }
        }
    }
}
