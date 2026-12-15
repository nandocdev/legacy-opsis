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
     * Alimenta la entrada de menú Wiki / Ayuda (documentation.index → /docs*).
     *
     * Tablas: documentation_articles + categorizables (pivot) + categories.
     * Idempotente: firstOrCreate / updateOrCreate por slug + sync().
     */
    public function run(): void
    {
        DB::transaction(function () {
            $author = User::query()->first();
            if ($author === null) {
                $author = User::factory()->create([
                    'name' => 'Supervisor WFM',
                    'email' => 'supervisor_wfm@css.gob.pa',
                ]);
            }

            $categories = $this->seedCategories();
            $this->seedArticles($author->id, $categories);
        });
    }

    /**
     * @return array<string, int> mapa slug => id
     */
    private function seedCategories(): array
    {
        $data = [
            ['name' => 'Guía de Inicio', 'slug' => 'wiki-guia-inicio', 'description' => 'Primeros pasos y uso general de OPSIS.', 'color' => '#3B82F6', 'sort_order' => 10],
            ['name' => 'Mi Trabajo', 'slug' => 'wiki-mi-trabajo', 'description' => 'Mi Horario, Mi Jornada, Permisos y Cambios de Turno.', 'color' => '#10B981', 'sort_order' => 11],
            ['name' => 'Planificación y Operación', 'slug' => 'wiki-planificacion-operacion', 'description' => 'Planificación Semanal, Torre de Control y Tiempo Real.', 'color' => '#F59E0B', 'sort_order' => 12],
            ['name' => 'Calidad y Contact Center', 'slug' => 'wiki-calidad-contact-center', 'description' => 'Evaluaciones, coaching y registro de casos y llamadas.', 'color' => '#8B5CF6', 'sort_order' => 13],
            ['name' => 'Soporte y Tickets', 'slug' => 'wiki-soporte-tickets', 'description' => 'Mesa de ayuda, SLA y seguimiento de tickets.', 'color' => '#EF4444', 'sort_order' => 14],
            ['name' => 'FAQ y Accesos', 'slug' => 'wiki-faq-accesos', 'description' => 'Roles, permisos y preguntas frecuentes de navegación.', 'color' => '#6B7280', 'sort_order' => 15],
        ];

        $ids = [];
        foreach ($data as $row) {
            $category = Category::firstOrCreate(
                ['slug' => $row['slug']],
                $row + ['is_active' => true]
            );
            $ids[$row['slug']] = $category->id;
        }

        return $ids;
    }

    private function seedArticles(int $authorId, array $categoryIds): void
    {
        $articles = [
            [
                'title' => 'Bienvenido a OPSIS: guía de primeros pasos',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 1,
                'view_count' => 800,
                'content' => '<p>OPSIS integra Mi Trabajo, Planificación, Operación, Calidad, Contact Center, Inventario, Comunicaciones, Soporte y Documentación en un solo menú lateral.</p><p>Empieza por <strong>Dashboard</strong>, luego visita <strong>Mi Horario</strong> y esta <strong>Wiki / Ayuda</strong> (/docs) cuando necesites orientación.</p><p>Usa el buscador por título o contenido y el filtro por categoría del lateral izquierdo.</p>',
            ],
            [
                'title' => 'Cómo consultar Mi Horario y Mi Jornada',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 2,
                'view_count' => 650,
                'content' => '<p>Ve a <strong>Mi Trabajo → Mi Horario</strong> para ver tu semana: turnos, excepciones y actividades intradía.</p><p><strong>Mi Jornada</strong> muestra solo el día puntual. Si ves diferencias entre ambos, el Horario manda: incluye la semana completa.</p><p>Palabras clave: horario, jornada, turno base, excepción, actividad intradía.</p>',
            ],
            [
                'title' => 'Cómo pedir Permisos y Cambios de Turno',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 3,
                'view_count' => 600,
                'content' => '<p>Ve a <strong>Mi Trabajo → Mis Permisos</strong> para crear una solicitud de permiso y a <strong>Cambios de Turno</strong> para intercambios (swap).</p><p>El supervisor aprueba en <strong>Mi Equipo → Solicitudes y Aprobaciones</strong>. Recibirás el estado en tu bandeja; revisa el historial si queda pendiente.</p><p>Palabras clave: permiso, vacaciones, swap, aprobación, solicitud.</p>',
            ],
            [
                'title' => 'Mi Equipo: asistencia y aprobaciones para supervisores',
                'category' => 'wiki-mi-trabajo',
                'sort_order' => 4,
                'view_count' => 320,
                'content' => '<p><strong>Mi Equipo → Integrantes y Asistencia</strong> muestra roster, estados en vivo, cobertura y acciones (registrar incidencia, exportar).</p><p><strong>Solicitudes y Aprobaciones</strong> centraliza permisos, swaps y workflows pendientes. Requiere permiso <code>schedules.view_team</code> o <code>schedules.approve_requests</code>.</p>',
            ],
            [
                'title' => 'Planificación Semanal y Catálogos WFM',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 5,
                'view_count' => 280,
                'content' => '<p><strong>Planificación → Planificación Semanal</strong> genera la malla de turnos. Complementos: <strong>Turnos Base</strong>, <strong>Actividades Intradía</strong>, <strong>Actividades Programadas</strong> y <strong>Catálogos WFM</strong> (tipos de actividad, ausencias, estados de agente).</p><p>Las pantallas Forecast, Dotación, Capacidad, Merma y Escenarios dimensionan la demanda antes de planificar.</p>',
            ],
            [
                'title' => 'Torre de Control y Tiempo Real',
                'category' => 'wiki-planificacion-operacion',
                'sort_order' => 6,
                'view_count' => 410,
                'content' => '<p><strong>Operación → Torre de Control</strong> es la vista agregada del día. <strong>Tiempo Real</strong> muestra estado vivo por agente/equipo, adherencia y colas.</p><p>Si buscas disponibilidad programada vs real, usa Tiempo Real: Disponibilidad es un subconjunto de esta vista.</p><p>Otras vistas: Estado de Colas, Intervalos, Monitor de Llamadas, Reporte Diario.</p>',
            ],
            [
                'title' => 'Calidad: evaluaciones, calibración y coaching',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 7,
                'view_count' => 250,
                'content' => '<p><strong>Calidad → Panel de Calidad</strong> resume evaluaciones. El flujo es: <strong>Evaluaciones → Calibración → Coaching y Feedback</strong>.</p><p>La <strong>Administración de QA</strong> (Formularios, Criterios, Hallazgos críticos, Configuración por cola) requiere <code>quality.forms.view</code>, <code>quality.criteria.view</code> o <code>quality.redflags.view</code>.</p>',
            ],
            [
                'title' => 'Centro de Contacto: registro de casos y llamadas',
                'category' => 'wiki-calidad-contact-center',
                'sort_order' => 8,
                'view_count' => 300,
                'content' => '<p><strong>Centro de Contacto → Registro de Casos y Llamadas</strong> documenta cada interacción con cola, canal y subtipo de caso.</p><p><strong>Mi Panel</strong> es la vista del agente; <strong>Panel General</strong> requiere <code>call_records.viewAny</code>. Para dudas operativas del negocio (citas, laboratorio), usa la <strong>Base de Conocimiento</strong> (/knowledge), no esta wiki.</p>',
            ],
            [
                'title' => 'Base de Conocimiento vs Wiki Ayuda: cuándo usar cada una',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 9,
                'view_count' => 500,
                'content' => '<p><strong>Base de Conocimiento</strong> (/knowledge): conocimiento del negocio para operadores en llamada (procedimientos, guiones, escalamientos por cola). Permiso <code>knowledge.viewAny</code>.</p><p><strong>Wiki / Ayuda</strong> (/docs): ayuda del sistema OPSIS (cómo usar cada menú). Sin permiso de lectura; gestión con <code>articles.manage</code>.</p><p>Regla: ¿atiendes un paciente? Base de Conocimiento. ¿no sabes dónde hacer clic? Wiki.</p>',
            ],
            [
                'title' => 'Soporte: crear y seguir Mis Tickets y SLA',
                'category' => 'wiki-soporte-tickets',
                'sort_order' => 10,
                'view_count' => 380,
                'content' => '<p>Ve a <strong>Soporte → Mis Tickets</strong> para crear un ticket (categoría, prioridad, descripción). La <strong>Bandeja de Soporte</strong> es para agentes con <code>helpdesk.manage</code>.</p><p>Cada categoría tiene SLA en horas (ej. Audio/Telefonía 4h, Equipos 24h). Agrega comentarios para aportar evidencia; los internos solo los ve soporte.</p>',
            ],
            [
                'title' => 'Comunicaciones: cartelera, noticias y encuestas',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 11,
                'view_count' => 180,
                'content' => '<p>La cartelera (<strong>Mi Trabajo → Comunicaciones</strong>) es lectura. La gestión está en <strong>Comunicaciones</strong> (Noticias, Encuestas, Reconocimientos, Moderación) y requiere <code>news.create</code>, <code>polls.manage</code> o <code>shoutouts.manage</code>.</p>',
            ],
            [
                'title' => 'Archivos: explorador y centro de descargas',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 12,
                'view_count' => 150,
                'content' => '<p><strong>Archivos → Explorador de Archivos</strong> navega carpetas; <strong>Centro de Descargas</strong> concentra lo descargable. Respeta las cuotas de almacenamiento (<code>filesystem.quotas</code>).</p>',
            ],
            [
                'title' => 'Roles, permisos y acceso al menú',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 13,
                'view_count' => 450,
                'content' => '<p>El menú se filtra por permisos (MenuHelper). Si no ves una sección, te falta el permiso: ej. <code>schedules.view_team</code> para Mi Equipo, <code>operations.view</code> para Operación, <code>articles.manage</code> para Administrar Artículos.</p><p>Roles base: operator, supervisor, coordinator, chief, director, wfm, admin. El alta de permisos vive en <code>RolesAndPermissionsSeeder</code>; pide a tu administrador la asignación correcta.</p>',
            ],
            [
                'title' => 'Preguntas frecuentes de navegación y búsqueda',
                'category' => 'wiki-faq-accesos',
                'sort_order' => 14,
                'view_count' => 420,
                'content' => '<p><strong>¿Cómo busco?</strong> En /docs usa el campo Buscar (filtra por título y contenido).</p><p><strong>¿Cómo filtro por tema?</strong> Usa la lista de categorías del lateral (Mi Trabajo, Soporte, FAQ…).</p><p><strong>¿Por qué un artículo no abre?</strong> Solo los publicados abren; los borradores devuelven 404.</p><p><strong>¿Cómo cuento una vista?</strong> Cada visita a /docs/{slug} incrementa el contador automáticamente.</p>',
            ],
            [
                'title' => 'Plantilla para nuevos artículos (borrador de ejemplo)',
                'category' => 'wiki-guia-inicio',
                'sort_order' => 99,
                'view_count' => 0,
                'is_published' => false,
                'content' => '<p><strong>Contexto:</strong> …</p><p><strong>Pasos:</strong> 1. … 2. … 3. …</p><p><strong>Permiso requerido:</strong> …</p><p><strong>Palabras clave:</strong> …</p>',
            ],
        ];

        foreach ($articles as $row) {
            $slug = Str::slug($row['title']);
            $categorySlug = $row['category'];

            $article = WikiArticle::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $row['title'],
                    'content' => $row['content'],
                    'is_published' => $row['is_published'] ?? true,
                    'author_id' => $authorId,
                    'view_count' => $row['view_count'] ?? 0,
                    'sort_order' => $row['sort_order'] ?? 0,
                ]
            );

            if (isset($categoryIds[$categorySlug])) {
                $article->categories()->sync([$categoryIds[$categorySlug]]);
            }
        }
    }
}
