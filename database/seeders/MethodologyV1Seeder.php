<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\project\MethodologyQuestion;
use App\Models\project\MethodologyOption;
use Illuminate\Support\Facades\DB;

class MethodologyV1Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // =======================================
            // SECCIÓN 1: Grado y Nivel de Impacto
            // =======================================
            $this->bulkInsertSection("IMP", "Grado y Nivel de Impacto", [
                [
                    "code" => "IMP-01",
                    "text" =>
                        "¿Cuál es la criticidad operativa del sistema que será implementado?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Crítico (El sistema es esencial para las operaciones diarias; su fallo paralizaría el negocio).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Alto (Afecta procesos clave, pero existen alternativas temporales).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Medio (Importante, pero no detendría operaciones críticas).",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "Bajo (Sistema complementario; impacto mínimo en operaciones).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-02",
                    "text" =>
                        "¿Qué ocurrirá si el proyecto no se implementa correctamente en el tiempo establecido?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Pérdida financiera grave (Multas, pérdida de clientes, costos elevados).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Interrupción operativa significativa (Parálisis parcial del negocio).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Retrasos moderados (Impacto en eficiencia pero sin crisis).",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "Impacto mínimo (Solo afecta proyectos futuros o mejoras secundarias).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-03",
                    "text" =>
                        "¿Qué impacto tendrá el proyecto sobre los KPIs estratégicos de la empresa?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Directo y alto (Afecta KPIs centrales como ingresos, satisfacción cliente).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Indirecto pero relevante (Impacta métricas de soporte o departamentales).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Marginal (Solo mejora procesos internos sin reflejo en KPIs).",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "Ninguno (No alineado con objetivos estratégicos).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-04",
                    "text" =>
                        "¿Cuántas áreas del negocio se verán directamente afectadas por la implementación?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "5+ áreas (Ej.: Operaciones, TI, Finanzas, Logística, Ventas).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "3-4 áreas (Impacto transversal pero no masivo).",
                        ],
                        [
                            "key" => "C",
                            "label" => "1-2 áreas (Cambios localizados).",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "Ninguna (Proyecto aislado o prueba piloto).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-05",
                    "text" =>
                        "¿Existe dependencia crítica de este proyecto con otras áreas o sistemas?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, múltiples dependencias (Integración con sistemas core o procesos críticos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Dependencias moderadas (Requiere ajustes en otros sistemas).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Pocas dependencias (Autónomo con interfaces simples).",
                        ],
                        [
                            "key" => "D",
                            "label" => "Ninguna (Proyecto independiente).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-06",
                    "text" =>
                        "¿Qué porcentaje de los procesos logísticos serán afectados por esta implementación?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                ">75% (Reestructuración mayor de la cadena logística).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "50-75% (Cambios significativos en flujos clave).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "25-49% (Impacto en procesos secundarios).",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "<25% (Afecta solo procedimientos específicos).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-07",
                    "text" =>
                        "¿Quién es el stakeholder clave afectado directamente?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Alta dirección y clientes (Ej.: CEO, clientes estratégicos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Gerentes y equipos internos (Ej.: Operaciones, TI).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Proveedores o socios externos.",
                        ],
                        ["key" => "D", "label" => "Solo equipo del proyecto."],
                    ],
                ],
                [
                    "code" => "IMP-08",
                    "text" =>
                        "¿Cuántos usuarios estarán implicados o afectados por este sistema?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Toda la organización (500+ usuarios).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Múltiples departamentos (100-500 usuarios).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Un equipo específico (10-99 usuarios).",
                        ],
                        ["key" => "D", "label" => "Pocos usuarios (<10)."],
                    ],
                ],
                [
                    "code" => "IMP-09",
                    "text" =>
                        "¿Se requiere continuidad operativa mientras ocurre la implementación?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, sin interrupciones (Servicios 24/7; tolerancia cero a fallos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Ventanas de mantenimiento limitadas (Horarios específicos).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Pueden pausarse operaciones parcialmente.",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "No es crítica (Implementación en entornos de prueba).",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-10",
                    "text" =>
                        "¿Hay aspectos regulatorios o legales que puedan verse afectados?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, cumplimiento obligatorio (Ej.: GDPR, normativa sectorial).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Impacto potencial (Depende de auditorías futuras).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Solo documentación interna.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-11",
                    "text" =>
                        "¿Qué áreas externas (clientes o proveedores) serán afectadas por el proyecto?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Clientes estratégicos o masivos (Ej.: Plataforma pública).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Proveedores críticos (Ej.: Cadena de suministro).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Socios menores o grupos pequeños.",
                        ],
                        ["key" => "D", "label" => "Ninguno."],
                    ],
                ],
                [
                    "code" => "IMP-12",
                    "text" =>
                        "¿Se requiere migración o integración con otros sistemas existentes?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, migración compleja (Legacy systems, data crítica).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Integraciones API o middleware.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Solo sincronización básica.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-13",
                    "text" =>
                        "¿Se prevén impactos sobre la seguridad laboral o cibernética?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Riesgo alto (Ej.: Exposición de datos sensibles).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Riesgo moderado (Requiere protocolos adicionales).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Riesgo bajo (Impacto mínimo).",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-14",
                    "text" =>
                        "¿Existen acuerdos contractuales que puedan verse afectados significativamente?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, contratos con clientes/proveedores clave.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Acuerdos internos (Ej.: SLA entre áreas).",
                        ],
                        ["key" => "C", "label" => "Solo ajustes menores."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-15",
                    "text" =>
                        "¿Cuántas sedes o instalaciones estarán involucradas?",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Más de 5 sedes."],
                        ["key" => "B", "label" => "3-5 sedes."],
                        ["key" => "C", "label" => "1-2 sedes."],
                        ["key" => "D", "label" => "Solo sede central."],
                    ],
                ],
                [
                    "code" => "IMP-16",
                    "text" =>
                        "¿Existe historial previo de problemas con proyectos similares en la organización?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, fracasos graves (Ej.: Retrasos >6 meses, sobrecostos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Problemas moderados (Ej.: Resistencia al cambio).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Solo desafíos técnicos menores.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No hay historial relevante.",
                        ],
                    ],
                ],
                [
                    "code" => "IMP-17",
                    "text" =>
                        "¿El proyecto implica algún cambio sustancial en la cultura organizacional actual?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, transformación radical (Ej.: Nueva metodología de trabajo).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Cambios en procesos específicos.",
                        ],
                        ["key" => "C", "label" => "Ajustes menores."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-18",
                    "text" =>
                        "¿Se espera un aumento considerable en la carga de trabajo del personal clave?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí, >50% de carga adicional temporal.",
                        ],
                        ["key" => "B", "label" => "Moderado (20-50%)."],
                        ["key" => "C", "label" => "Leve (<20%)."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "IMP-19",
                    "text" =>
                        "¿Cuáles son los recursos críticos requeridos para la ejecución?",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Personal especializado externo + infraestructura costosa.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Recursos internos clave + herramientas existentes.",
                        ],
                        ["key" => "C", "label" => "Recursos estándar."],
                        ["key" => "D", "label" => "Mínimos."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 2: Definición y Alcance del Proyecto
            // =======================================
            $this->bulkInsertSection(
                "ALC",
                "Definición y Alcance del Proyecto",
                [
                    [
                        "code" => "ALC-01",
                        "text" =>
                            "¿Se cuenta con los objetivos específicos del proyecto? (Definición clara del propósito)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, están formalizados y alineados con la estrategia.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Parcialmente, hay borradores o discusiones en curso.",
                            ],
                            [
                                "key" => "C",
                                "label" =>
                                    "No, pero se trabajarán durante la ejecución.",
                            ],
                            [
                                "key" => "D",
                                "label" =>
                                    "No aplica (proyecto en fase muy temprana).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-02",
                        "text" =>
                            "¿Se tienen claros los criterios específicos para la aceptación del proyecto? (Éxito medible)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, definidos con métricas y firmas de stakeholders.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Algunos criterios, pero falta formalización.",
                            ],
                            [
                                "key" => "C",
                                "label" =>
                                    "No, se definirán \"sobre la marcha\".",
                            ],
                            [
                                "key" => "D",
                                "label" =>
                                    "No aplica (proyecto interno sin entregables formales).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-03",
                        "text" =>
                            "¿Se cuenta con los límites claros del alcance del proyecto (qué incluye y qué no incluye)? (Evitar scope creep)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, documentado en un acta de alcance firmada.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Parcialmente, hay listas informales.",
                            ],
                            [
                                "key" => "C",
                                "label" =>
                                    "No, pero se delimitará en fases posteriores.",
                            ],
                            [
                                "key" => "D",
                                "label" =>
                                    "No hay necesidad (alcance flexible).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-04",
                        "text" =>
                            "¿Existe documentación previa del alcance acordado? (Base legal/contractual)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, contrato o acta con firma de partes.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Solo correos o minutas no vinculantes.",
                            ],
                            ["key" => "C", "label" => "No, pero se generará."],
                            [
                                "key" => "D",
                                "label" => "No aplica (proyecto informal).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-05",
                        "text" =>
                            "¿El alcance podría sufrir cambios importantes durante la ejecución? (Riesgo de desviación)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Alto riesgo (cliente voluble o entorno dinámico).",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Moderado (ajustes esperados pero controlados).",
                            ],
                            [
                                "key" => "C",
                                "label" => "Bajo (alcance muy definido).",
                            ],
                            [
                                "key" => "D",
                                "label" => "No se permiten cambios.",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-06",
                        "text" =>
                            "¿Se cuenta con las funcionalidades específicas del software que deben entregarse (si aplica)? (Requisitos técnicos clave)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, listado detallado con prioridades.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Solo funcionalidades básicas acordadas.",
                            ],
                            [
                                "key" => "C",
                                "label" =>
                                    "No, se definirán durante el desarrollo.",
                            ],
                            [
                                "key" => "D",
                                "label" => "No aplica (proyecto no técnico).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-07",
                        "text" =>
                            "¿Qué documentos específicos se han acordado como entregables formales del proyecto? (Compromisos concretos)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Lista completa (ej.: manuales, código, informes).",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Solo entregables principales (ej.: MVP).",
                            ],
                            ["key" => "C", "label" => "No definidos aún."],
                            [
                                "key" => "D",
                                "label" => "No hay entregables formales.",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-08",
                        "text" =>
                            "¿Existen requisitos técnicos detallados definidos por el cliente? (Especificaciones claras)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí, documentados y validados.",
                            ],
                            [
                                "key" => "B",
                                "label" => "Algunos, pero faltan detalles.",
                            ],
                            [
                                "key" => "C",
                                "label" => "No, son genéricos o ambiguos.",
                            ],
                            [
                                "key" => "D",
                                "label" => "No aplica (proyecto no técnico).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-09",
                        "text" =>
                            "¿Existen casos de uso claramente definidos? (Flujos de trabajo)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí, con diagramas y escenarios.",
                            ],
                            [
                                "key" => "B",
                                "label" => "Solo descripciones textuales.",
                            ],
                            ["key" => "C", "label" => "No, pero se crearán."],
                            ["key" => "D", "label" => "No aplica."],
                        ],
                    ],
                    [
                        "code" => "ALC-10",
                        "text" =>
                            "¿Se han identificado claramente los objetivos fuera del alcance para evitar confusión? (Exclusiones explícitas)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí, listados y comunicados.",
                            ],
                            [
                                "key" => "B",
                                "label" =>
                                    "Parcialmente, mencionados en reuniones.",
                            ],
                            [
                                "key" => "C",
                                "label" => "No, podrían surgir malentendidos.",
                            ],
                            ["key" => "D", "label" => "No es relevante."],
                        ],
                    ],
                    [
                        "code" => "ALC-11",
                        "text" =>
                            "¿Existen interfaces o módulos que deben desarrollarse adicionalmente? (Dependencias técnicas)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí, con especificaciones técnicas.",
                            ],
                            [
                                "key" => "B",
                                "label" => "Algunos, pero sin detalle.",
                            ],
                            [
                                "key" => "C",
                                "label" => "No, todo está incluido.",
                            ],
                            ["key" => "D", "label" => "No aplica."],
                        ],
                    ],
                    [
                        "code" => "ALC-12",
                        "text" =>
                            "¿Cuál es el nivel de detalle requerido en la documentación inicial del alcance? (Profundidad de planning)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Alto (ej.: diagramas UML, especificaciones técnicas).",
                            ],
                            [
                                "key" => "B",
                                "label" => "Medio (listados y descripciones).",
                            ],
                            [
                                "key" => "C",
                                "label" => "Bajo (solo resumen ejecutivo).",
                            ],
                            [
                                "key" => "D",
                                "label" => "No se requiere documentación.",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-13",
                        "text" =>
                            "¿Existe una matriz RACI definida para la etapa inicial del proyecto? (Roles y responsabilidades)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí, con dueños claros por tarea.",
                            ],
                            [
                                "key" => "B",
                                "label" => "Parcialmente, roles generales.",
                            ],
                            [
                                "key" => "C",
                                "label" => "No, pero se asignarán luego.",
                            ],
                            [
                                "key" => "D",
                                "label" =>
                                    "No aplica (equipo pequeño/autogestionado).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-14",
                        "text" =>
                            "¿Cuántas reuniones de definición inicial del alcance han ocurrido hasta ahora? (Esfuerzo de alineación)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "3+ reuniones con minutas formales.",
                            ],
                            [
                                "key" => "B",
                                "label" => "1-2 reuniones informales.",
                            ],
                            ["key" => "C", "label" => "Ninguna."],
                            [
                                "key" => "D",
                                "label" => "No aplica (alcance predefinido).",
                            ],
                        ],
                    ],
                    [
                        "code" => "ALC-15",
                        "text" =>
                            "¿Cuál es el nivel de participación requerido del cliente para definir claramente el alcance? (Involucramiento)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Alto (revisión constante y firmas).",
                            ],
                            [
                                "key" => "B",
                                "label" => "Medio (validación en hitos).",
                            ],
                            [
                                "key" => "C",
                                "label" => "Bajo (equipo interno decide).",
                            ],
                            ["key" => "D", "label" => "Cliente no participa."],
                        ],
                    ],
                    [
                        "code" => "ALC-16",
                        "text" =>
                            "¿Se ha incluido en el alcance la capacitación final para usuarios y administradores del sistema? (Soporte post-implementación)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" =>
                                    "Sí, con horas y materiales definidos.",
                            ],
                            [
                                "key" => "B",
                                "label" => "Solo mencionado sin detalles.",
                            ],
                            [
                                "key" => "C",
                                "label" =>
                                    "No, pero se agregará si es necesario.",
                            ],
                            ["key" => "D", "label" => "No aplica."],
                        ],
                    ],
                    [
                        "code" => "ALC-17",
                        "text" =>
                            "¿Existen políticas internas claras que limiten o guíen el alcance del proyecto? (Restricciones organizativas)",
                        "type" => "single_4",
                        "options" => [
                            [
                                "key" => "A",
                                "label" => "Sí (ej.: compliance, seguridad).",
                            ],
                            [
                                "key" => "B",
                                "label" => "Algunas líneas generales.",
                            ],
                            [
                                "key" => "C",
                                "label" => "No, flexibilidad total.",
                            ],
                            ["key" => "D", "label" => "No aplica."],
                        ],
                    ],
                ]
            );

            // =======================================
            // SECCIÓN 3: Planificación
            // =======================================
            $this->bulkInsertSection("PLA", "Planificación", [
                [
                    "code" => "PLA-01",
                    "text" =>
                        "¿Cuál es la duración prevista del proyecto? (Base para toda la planificación)",
                    "type" => "single_6",
                    "options" => [
                        ["key" => "A", "label" => "Menor a un mes"],
                        ["key" => "B", "label" => "Corto plazo (1-3 meses)."],
                        ["key" => "C", "label" => "Mediano plazo (3-6 meses)."],
                        [
                            "key" => "D",
                            "label" => "Plazo Intermedio (6-12 meses).",
                        ],
                        ["key" => "E", "label" => "Largo plazo (>1 año)."],
                        ["key" => "F", "label" => "No definida aún."],
                    ],
                ],
                [
                    "code" => "PLA-02",
                    "text" =>
                        "¿Cuál es la estructura de desglose del trabajo (EDT/WBS)? (Organización de tareas)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Completa y validada (con paquetes de trabajo detallados).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcialmente definida (faltan niveles inferiores).",
                        ],
                        ["key" => "C", "label" => "Solo fases generales."],
                        ["key" => "D", "label" => "No existe."],
                    ],
                ],
                [
                    "code" => "PLA-03",
                    "text" =>
                        "¿Existen restricciones de tiempo críticas conocidas? (Riesgos de cronograma)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (fechas inflexibles por regulaciones/clientes).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Algunas (dependencias externas moderadas).",
                        ],
                        ["key" => "C", "label" => "No, hay flexibilidad."],
                        ["key" => "D", "label" => "No se han identificado."],
                    ],
                ],
                [
                    "code" => "PLA-04",
                    "text" =>
                        "¿Quién será responsable de la creación y mantenimiento del cronograma? (Roles clave)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Project Manager dedicado."],
                        [
                            "key" => "B",
                            "label" =>
                                "Equipo compartido (ej.: líder técnico + PM).",
                        ],
                        ["key" => "C", "label" => "No asignado aún."],
                        [
                            "key" => "D",
                            "label" =>
                                "No aplica (proyecto ágil sin cronograma fijo).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-05",
                    "text" =>
                        "¿Qué herramientas tecnológicas se usarán para la planificación y seguimiento? (Eficiencia operativa)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Software profesional (ej.: MS Project, Jira).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Herramientas básicas (Excel, Trello).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Manual (documentos físicos o emails).",
                        ],
                        ["key" => "D", "label" => "No definidas."],
                    ],
                ],
                [
                    "code" => "PLA-06",
                    "text" =>
                        "¿Qué métricas se usarán para evaluar el desempeño del proyecto? (Medición de éxito)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "KPIs claros (ej.: EVM, cumplimiento de hitos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Métricas cualitativas (reuniones de avance).",
                        ],
                        ["key" => "C", "label" => "No definidas."],
                        ["key" => "D", "label" => "No son necesarias."],
                    ],
                ],
                [
                    "code" => "PLA-07",
                    "text" =>
                        "¿Cuántas personas formarán parte del equipo del proyecto? (Recursos humanos)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Equipo grande (>30 personas).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Equipo mediano (15-30 personas).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Equipo pequeño (<15 personas).",
                        ],
                        ["key" => "D", "label" => "No definido."],
                    ],
                ],
                [
                    "code" => "PLA-08",
                    "text" =>
                        "¿Se ha definido la carga horaria semanal del equipo del proyecto? (Disponibilidad real)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí, con asignación detallada por rol.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcialmente (estimaciones generales).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se ajustará sobre la marcha.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No aplica (equipo full-time dedicado).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-09",
                    "text" =>
                        "¿Existe planificación formal de comunicaciones del proyecto? (Flujo de información)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (plan de comunicaciones con stakeholders).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (canales definidos pero no formalizados).",
                        ],
                        ["key" => "C", "label" => "No, se improvisará."],
                        [
                            "key" => "D",
                            "label" =>
                                "No es necesaria (equipo co-localizado).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-10",
                    "text" =>
                        "¿Se han considerado holguras específicas dentro del cronograma para imprevistos? (Gestión de riesgos)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (márgenes de tiempo por riesgo calculado).",
                        ],
                        ["key" => "B", "label" => "Solo en hitos críticos."],
                        ["key" => "C", "label" => "No, se asume optimismo."],
                        [
                            "key" => "D",
                            "label" => "No aplica (metodología ágil).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-11",
                    "text" =>
                        "¿Qué documentos se usarán para registrar los avances y seguimiento del proyecto? (Transparencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Informes formales (ej.: dashboards, actas).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Actualizaciones informales (emails/reuniones).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No hay seguimiento documentado.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "PLA-12",
                    "text" =>
                        "¿Existe una planificación específica para la gestión del cambio? (Adaptabilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (protocolos para cambios de alcance/tiempo).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (solo para cambios críticos).",
                        ],
                        ["key" => "C", "label" => "No, se resolverán ad-hoc."],
                        ["key" => "D", "label" => "No aplica (alcance fijo)."],
                    ],
                ],
                [
                    "code" => "PLA-13",
                    "text" =>
                        "¿Qué mecanismo de alerta se utilizará ante desviaciones significativas del cronograma? (Control proactivo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sistema automatizado (alertas del sistema Kentro360).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Revisiones semanales con stakeholders.",
                        ],
                        ["key" => "C", "label" => "No hay protocolo definido."],
                        ["key" => "D", "label" => "No es necesario."],
                    ],
                ],
                [
                    "code" => "PLA-14",
                    "text" =>
                        "¿Existen planes alternativos en caso de que falle el proveedor principal? (Contingencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (proveedores secundarios o soluciones internas).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (acuerdos genéricos sin detalle).",
                        ],
                        ["key" => "C", "label" => "No, es un riesgo aceptado."],
                        [
                            "key" => "D",
                            "label" => "No aplica (sin proveedores externos).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-15",
                    "text" =>
                        "¿Existen mecanismos específicos de revisión periódica del cronograma con el cliente? (Alineación externa)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (reuniones programadas con entregables).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo revisiones informales.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, el cliente no participa.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No aplica (proyecto interno).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-16",
                    "text" =>
                        "¿Se ha contemplado planificación específica para pruebas de estrés o carga del sistema? (Calidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (escenarios y recursos asignados).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (pruebas básicas sin estrés).",
                        ],
                        ["key" => "C", "label" => "No, no son relevantes."],
                        [
                            "key" => "D",
                            "label" => "No aplica (proyecto no técnico).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-17",
                    "text" =>
                        "¿Cómo se manejarán las vacaciones o ausencias inesperadas del personal clave? (Continuidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Plan de backup (sustitutos capacitados).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Ajuste de cronograma sobre la marcha.",
                        ],
                        ["key" => "C", "label" => "No hay plan."],
                        [
                            "key" => "D",
                            "label" => "No aplica (equipo siempre disponible).",
                        ],
                    ],
                ],
                [
                    "code" => "PLA-18",
                    "text" =>
                        "¿Existe planificación formal para el onboarding de nuevos integrantes al equipo? (Escalabilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (documentación y mentoría asignada).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (inducción básica).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, aprenderán \"sobre la marcha\".",
                        ],
                        ["key" => "D", "label" => "No aplica (equipo fijo)."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 4: Gestión de Riesgos
            // =======================================
            $this->bulkInsertSection("RIS", "Gestión de Riesgos", [
                [
                    "code" => "RIS-01",
                    "text" =>
                        "¿Se realizó un análisis inicial de riesgos detallado? (Base para la gestión proactiva)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, con matriz de riesgos priorizada y validada.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcialmente, lista inicial sin profundizar.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, pero se hará durante la ejecución.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No aplica (proyecto de bajo riesgo).",
                        ],
                    ],
                ],
                [
                    "code" => "RIS-02",
                    "text" =>
                        "¿Cuáles son los principales riesgos técnicos identificados? (Amenazas a la ejecución)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Críticos (ej.: fallos en integración, tecnología no probada).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Moderados (ej.: dependencia de recursos externos).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Menores (ej.: ajustes menores en desarrollo).",
                        ],
                        ["key" => "D", "label" => "No se identificaron."],
                    ],
                ],
                [
                    "code" => "RIS-03",
                    "text" =>
                        "¿Existen riesgos financieros críticos identificados? (Impacto en presupuesto)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Sí"],
                        [
                            "key" => "B",
                            "label" =>
                                "Potenciales (ej.: retrasos con costos moderados).",
                        ],
                        ["key" => "C", "label" => "No significativos."],
                        [
                            "key" => "D",
                            "label" => "No aplica (presupuesto fijo blindado).",
                        ],
                    ],
                ],
                [
                    "code" => "RIS-04",
                    "text" =>
                        "¿Qué riesgos operativos clave se han identificado? (Impacto en procesos)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Alto (ej.: interrupción de operaciones críticas).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Medio (ej.: afectación parcial a procesos).",
                        ],
                        ["key" => "C", "label" => "Bajo (impacto marginal)."],
                        ["key" => "D", "label" => "Ninguno."],
                    ],
                ],
                [
                    "code" => "RIS-05",
                    "text" =>
                        "¿Quién lidera la gestión de riesgos del proyecto? (Responsabilidad clara)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "PM dedicado con apoyo de comité de riesgos.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Equipo compartido (ej.: PM + líder técnico).",
                        ],
                        ["key" => "C", "label" => "No asignado aún."],
                        [
                            "key" => "D",
                            "label" => "No es necesario (proyecto simple).",
                        ],
                    ],
                ],
                [
                    "code" => "RIS-06",
                    "text" =>
                        "¿Existe un plan formal de respuesta ante riesgos críticos? (Acciones definidas)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí, con dueños y acciones específicas.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (solo para riesgos prioritarios).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se actuará reactivamente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-07",
                    "text" =>
                        "¿Está claramente identificado el impacto económico potencial de cada riesgo principal? (Cuantificación)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (ej.: rango de costos por riesgo).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo cualitativo (alto/medio/bajo).",
                        ],
                        ["key" => "C", "label" => "No cuantificado."],
                        ["key" => "D", "label" => "No relevante."],
                    ],
                ],
                [
                    "code" => "RIS-08",
                    "text" =>
                        "¿Está contemplado un presupuesto específico para gestión de riesgos y contingencias? (Recursos asignados)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: 10-15% del presupuesto total).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (solo para riesgos conocidos).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se ajustará si ocurren.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-09",
                    "text" =>
                        "¿Hay riesgos relacionados con la integración tecnológica o de interfaces? (Complejidad técnica)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Alto (ej.: sistemas legacy sin documentación).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Medio (ej.: APIs con limitaciones).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Bajo (integración estándar).",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-10",
                    "text" =>
                        "¿Existen riesgos identificados relacionados con proveedores externos? (Dependencias)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: plazos largos, calidad incierta).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Algunos (ej.: comunicación limitada).",
                        ],
                        ["key" => "C", "label" => "No significativos."],
                        [
                            "key" => "D",
                            "label" => "No hay proveedores externos.",
                        ],
                    ],
                ],
                [
                    "code" => "RIS-11",
                    "text" =>
                        "¿Existen riesgos específicos asociados a la tecnología seleccionada para el proyecto? (Madurez/obsolescencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: tecnología nueva sin soporte).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Potenciales (ej.: curva de aprendizaje).",
                        ],
                        ["key" => "C", "label" => "No, tecnología probada."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-12",
                    "text" =>
                        "¿Qué documentos específicos se utilizan para registrar riesgos? (Seguimiento)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Matriz de riesgos + registro actualizable.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Lista simple en actas de reuniones.",
                        ],
                        ["key" => "C", "label" => "No documentados."],
                        ["key" => "D", "label" => "No se registran."],
                    ],
                ],
                [
                    "code" => "RIS-13",
                    "text" =>
                        "¿Qué reuniones específicas están planeadas para la gestión de riesgos? (Revisiones periódicas)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Reuniones mensuales dedicadas.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parte de revisiones generales de proyecto.",
                        ],
                        ["key" => "C", "label" => "Solo si surge un problema."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-14",
                    "text" =>
                        "¿Cuál es la frecuencia de la revisión y actualización de los riesgos? (Actualización proactiva)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Semanal o quincenal."],
                        ["key" => "B", "label" => "Mensual."],
                        [
                            "key" => "C",
                            "label" => "Esporádica (según necesidad).",
                        ],
                        ["key" => "D", "label" => "No se revisan."],
                    ],
                ],
                [
                    "code" => "RIS-15",
                    "text" =>
                        "¿Se ha considerado formalmente el riesgo de rotación del equipo clave? (Continuidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (plan de reemplazo + documentación).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (se cubriría con recursos existentes).",
                        ],
                        ["key" => "C", "label" => "No, es improbable."],
                        [
                            "key" => "D",
                            "label" => "No aplica (equipo estable).",
                        ],
                    ],
                ],
                [
                    "code" => "RIS-16",
                    "text" =>
                        "¿Existen riesgos identificados relacionados con cumplimiento normativo o ético? (Legal/Reputación)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: GDPR, regulaciones sectoriales).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Potenciales (depende de auditorías).",
                        ],
                        ["key" => "C", "label" => "No relevantes."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "RIS-17",
                    "text" =>
                        "¿Existe experiencia previa en gestión de riesgos similares? (Lecciones aprendidas)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (documentada y aplicable).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (experiencia informal).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, es nuevo para el equipo.",
                        ],
                        ["key" => "D", "label" => "No relevante."],
                    ],
                ],
                [
                    "code" => "RIS-18",
                    "text" =>
                        "¿Cuál es el nivel de tolerancia al riesgo del cliente o sponsor? (Apetito de riesgo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Baja (evitar riesgos a toda costa).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Moderada (acepta riesgos controlados).",
                        ],
                        ["key" => "C", "label" => "Alta (enfoque agresivo)."],
                        ["key" => "D", "label" => "No definida."],
                    ],
                ],
                [
                    "code" => "RIS-19",
                    "text" =>
                        "¿Cómo se documentarán las respuestas y decisiones tomadas ante riesgos materializados? (Transparencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "En informes formales y sistema de gestión.",
                        ],
                        ["key" => "B", "label" => "Minutas de reuniones."],
                        ["key" => "C", "label" => "No se documentarán."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 5: Ejecución
            // =======================================
            $this->bulkInsertSection("EJE", "Ejecución", [
                [
                    "code" => "EJE-01",
                    "text" =>
                        "¿Se tiene especificado quién es el responsable de la ejecución técnica diaria del proyecto? (Liderazgo claro)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, asignado formalmente (ej.: Líder Técnico/Scrum Master).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Compartido entre varios roles.",
                        ],
                        ["key" => "C", "label" => "No definido aún."],
                        [
                            "key" => "D",
                            "label" => "No aplica (equipo autogestionado).",
                        ],
                    ],
                ],
                [
                    "code" => "EJE-02",
                    "text" =>
                        "¿Existe un plan específico de comunicación interna durante la ejecución? (Coordinación eficiente)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (canales, frecuencia y responsables definidos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (solo reuniones regulares sin estructura).",
                        ],
                        ["key" => "C", "label" => "No, se improvisará."],
                        [
                            "key" => "D",
                            "label" =>
                                "No es necesario (equipo pequeño/co-localizado).",
                        ],
                    ],
                ],
                [
                    "code" => "EJE-03",
                    "text" =>
                        "¿Existe un protocolo ante desviaciones del plan original? (Control de crisis)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (flujos de escalamiento y acciones correctivas).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo para desviaciones mayores.",
                        ],
                        ["key" => "C", "label" => "No, se resolverá ad-hoc."],
                        [
                            "key" => "D",
                            "label" => "No aplica (metodología ágil flexible).",
                        ],
                    ],
                ],
                [
                    "code" => "EJE-04",
                    "text" =>
                        "¿Quién aprueba los cambios durante la ejecución? (Gobernanza)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Comité de Cambios (ej.: PM, cliente, sponsor).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Project Manager o Líder Técnico.",
                        ],
                        ["key" => "C", "label" => "Equipo en consenso."],
                        ["key" => "D", "label" => "No hay proceso formal."],
                    ],
                ],
                [
                    "code" => "EJE-05",
                    "text" =>
                        "¿Existe una estrategia específica de contingencia operativa durante la implementación? (Resiliencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: rollback plan, equipos de reserva).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (soluciones genéricas).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se actuará reactivamente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-06",
                    "text" =>
                        "¿Cuál es el método principal de seguimiento del progreso? (Monitoreo continuo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Daily Stand-ups + herramientas (Jira, MS Project).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Reuniones semanales formales.",
                        ],
                        ["key" => "C", "label" => "Informes mensuales."],
                        ["key" => "D", "label" => "No hay método definido."],
                    ],
                ],
                [
                    "code" => "EJE-07",
                    "text" =>
                        "¿Qué métricas específicas se revisarán periódicamente durante la ejecución? (Medición objetiva)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "KPIs técnicos y de negocio (ej.: velocidad, ROI).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Solo avance de tareas (ej.: % completado).",
                        ],
                        ["key" => "C", "label" => "No se usan métricas."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-08",
                    "text" =>
                        "¿Cómo se documentan y gestionan las solicitudes de cambios? (Trazabilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sistema centralizado (ej.: Jira, Change Log).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Documentos compartidos (ej.: Excel, Google Docs).",
                        ],
                        ["key" => "C", "label" => "Solo comunicación verbal."],
                        [
                            "key" => "D",
                            "label" => "No se gestionan formalmente.",
                        ],
                    ],
                ],
                [
                    "code" => "EJE-09",
                    "text" =>
                        "¿Quién monitorea y asegura el cumplimiento de los procesos definidos? (Calidad/QA)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Rol dedicado (ej.: QA Manager, PMO).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Equipo de proyecto en conjunto.",
                        ],
                        ["key" => "C", "label" => "Nadie específico."],
                        [
                            "key" => "D",
                            "label" => "No aplica (procesos informales).",
                        ],
                    ],
                ],
                [
                    "code" => "EJE-10",
                    "text" =>
                        "¿Qué documentos específicos se deben completar en cada fase ejecutiva? (Entregables)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Lista formal (ej.: actas, informes técnicos, pruebas).",
                        ],
                        ["key" => "B", "label" => "Solo entregables finales."],
                        [
                            "key" => "C",
                            "label" => "No hay requerimientos documentales.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-11",
                    "text" =>
                        "¿Existen equipos distribuidos geográficamente durante la ejecución? (Complejidad operativa)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí, en múltiples zonas horarias.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Sí, pero con horarios solapados.",
                        ],
                        ["key" => "C", "label" => "No, equipo localizado."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-12",
                    "text" =>
                        "¿Cómo se manejarán las desviaciones técnicas menores? (Agilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Protocolo rápido (ej.: ticket + solución en 24h).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Revisión en reuniones semanales.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Según disponibilidad del equipo.",
                        ],
                        ["key" => "D", "label" => "No hay protocolo."],
                    ],
                ],
                [
                    "code" => "EJE-13",
                    "text" =>
                        "¿Existe un mecanismo formal para gestión de conflictos en el equipo? (Clima laboral)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (ej.: mediación por RRHH o PM).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (se escalan a líderes informales).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se resuelven orgánicamente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-14",
                    "text" =>
                        "¿Se cuenta con protocolos específicos para la documentación diaria de actividades y decisiones? (Transparencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: bitácora digital, minutas firmadas).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo registro de hitos importantes.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No se documenta el día a día.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-15",
                    "text" =>
                        "¿Quién valida formalmente que los hitos ejecutados cumplen expectativas técnicas? (Control de calidad)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Cliente + equipo técnico."],
                        ["key" => "B", "label" => "Solo el líder técnico."],
                        ["key" => "C", "label" => "No hay validación formal."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-16",
                    "text" =>
                        "¿Existe planificación específica de respaldo técnico en caso de problemas graves? (Redundancia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (equipo de soporte 24/7 + backups).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (recursos limitados).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se resolverá sobre la marcha.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "EJE-17",
                    "text" =>
                        "¿Qué frecuencia tendrá el reporte formal de avances a stakeholders externos? (Comunicación externa)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Semanal."],
                        ["key" => "B", "label" => "Quincenal/Mensual."],
                        [
                            "key" => "C",
                            "label" => "Solo al final del proyecto.",
                        ],
                        ["key" => "D", "label" => "No hay reportes formales."],
                    ],
                ],
                [
                    "code" => "EJE-18",
                    "text" =>
                        "¿Está definida una política formal para gestionar horas extras o esfuerzos extraordinarios? (Bienestar del equipo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (límites, compensación, aprobación).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (acuerdos verbales).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se espera disponibilidad total.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 6: Calidad
            // =======================================
            $this->bulkInsertSection("CAL", "Calidad", [
                [
                    "code" => "CAL-01",
                    "text" =>
                        "¿Tiene los criterios específicos de calidad acordados previamente? (Base para todo el control de calidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí, documentados y firmados por stakeholders.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcialmente, hay criterios generales pero no detallados.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se definirán durante el proyecto.",
                        ],
                        [
                            "key" => "D",
                            "label" =>
                                "No aplica (proyecto sin requisitos formales de calidad).",
                        ],
                    ],
                ],
                [
                    "code" => "CAL-02",
                    "text" =>
                        "¿Quién aprueba formalmente los entregables antes de pasar a producción? (Responsabilidad clave)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Comité de Calidad (ej.: QA, cliente, PM).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Líder Técnico o Project Manager.",
                        ],
                        ["key" => "C", "label" => "Equipo de desarrollo."],
                        ["key" => "D", "label" => "No hay aprobación formal."],
                    ],
                ],
                [
                    "code" => "CAL-03",
                    "text" =>
                        "¿Qué pruebas de aceptación de usuario están definidas formalmente? (Validación final)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Casos de prueba detallados + firma del cliente.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Pruebas generales sin documentación rigurosa.",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "No hay pruebas de aceptación definidas.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-04",
                    "text" =>
                        "¿Existen pruebas técnicas específicas obligatorias? (Calidad técnica)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: pruebas de estrés, seguridad, rendimiento).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo pruebas funcionales básicas.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se confía en el desarrollo.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-05",
                    "text" =>
                        "¿Qué metodología o estándar específico de calidad se aplica? (Marco de trabajo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Estándar reconocido (ISO 9001, CMMI, Six Sigma).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Normas internas de la empresa.",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "Ninguno, se sigue experiencia del equipo.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-06",
                    "text" =>
                        "¿Qué documentos formales de calidad deben entregarse? (Trazabilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Informes de pruebas, certificados, actas de auditoría.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo reportes finales de calidad.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No hay requerimientos documentales.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-07",
                    "text" =>
                        "¿Quién realiza las auditorías internas de calidad del proyecto? (Verificación independiente)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Equipo de QA/QC dedicado."],
                        [
                            "key" => "B",
                            "label" => "PM o líder técnico con apoyo externo.",
                        ],
                        ["key" => "C", "label" => "No se realizan auditorías."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-08",
                    "text" =>
                        "¿Existe un procedimiento formal para gestionar no-conformidades encontradas en auditorías? (Acción correctiva)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (flujo de escalamiento y plazos de corrección).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (se registran pero sin protocolo claro).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se resuelven informalmente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-09",
                    "text" =>
                        "¿Qué acciones específicas se deben tomar ante resultados negativos en pruebas? (Respuesta rápida)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Plan de corrección + reevaluación obligatoria.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Análisis ad-hoc según gravedad.",
                        ],
                        ["key" => "C", "label" => "No hay acciones definidas."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-10",
                    "text" =>
                        "¿Cuál es el plan formal ante una falla crítica identificada en etapas finales? (Contingencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Rollback plan + revisión de root cause.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Ajustes temporales hasta solución definitiva.",
                        ],
                        ["key" => "C", "label" => "No hay plan."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-11",
                    "text" =>
                        "¿Cómo se gestionarán formalmente los re-trabajos derivados de problemas de calidad? (Costo/tiempo)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Con registro en sistema y aprobación de cambios.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Según disponibilidad del equipo.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No se gestionan formalmente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CAL-12",
                    "text" =>
                        "¿Se han definido claramente los roles del equipo de calidad para cada etapa? (Responsabilidades)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: tester, auditor, gestor de documentos).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcialmente (roles generales sin detalle).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, el equipo se autoasigna tareas.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No hay equipo de calidad dedicado.",
                        ],
                    ],
                ],
                [
                    "code" => "CAL-13",
                    "text" =>
                        "¿Cuál es la periodicidad de los informes de calidad? (Monitoreo)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "Semanal o por hito."],
                        ["key" => "B", "label" => "Mensual."],
                        [
                            "key" => "C",
                            "label" => "Solo al final del proyecto.",
                        ],
                        ["key" => "D", "label" => "No se generan informes."],
                    ],
                ],
                [
                    "code" => "CAL-14",
                    "text" =>
                        "¿Existe un estándar interno de documentación de calidad que el equipo debe seguir? (Consistencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (plantillas y formatos obligatorios).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (algunas guías sin enforce).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, cada uno documenta como puede.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 7: Cierre del Proyecto
            // =======================================
            $this->bulkInsertSection("CIE", "Cierre del Proyecto", [
                [
                    "code" => "CIE-01",
                    "text" =>
                        "¿Quién autoriza formalmente el cierre del proyecto? (Responsabilidad clave)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Comité directivo o sponsor del proyecto.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Project Manager + cliente principal.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Equipo interno sin validación externa.",
                        ],
                        ["key" => "D", "label" => "No está definido."],
                    ],
                ],
                [
                    "code" => "CIE-02",
                    "text" =>
                        "¿Qué documentación formal de cierre se requiere? (Evidencia legal)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Acta de cierre firmada + informe final.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo informe ejecutivo resumido.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Documentación mínima (emails).",
                        ],
                        ["key" => "D", "label" => "No se requiere."],
                    ],
                ],
                [
                    "code" => "CIE-03",
                    "text" =>
                        "¿Existen entregables específicos obligatorios para cierre? (Compromisos finales)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (manuales, código fuente, certificados).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo entregables principales.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No hay requisitos formales.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-04",
                    "text" =>
                        "¿Está definido quién será responsable de mantener actualizados documentos posteriores al cierre? (Continuidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "PMO o área de archivo corporativo.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Project Manager temporalmente.",
                        ],
                        ["key" => "C", "label" => "No asignado."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-05",
                    "text" =>
                        "¿Qué reuniones específicas son necesarias para formalizar el cierre? (Alineación)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Revisión de cierre con stakeholders + equipo.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo reunión interna del equipo.",
                        ],
                        ["key" => "C", "label" => "No se planean reuniones."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-06",
                    "text" =>
                        "¿Existen procedimientos específicos para liberación de recursos? (Transición ordenada)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (protocolo para equipo, proveedores, activos).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (solo para recursos críticos).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No, se liberan informalmente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-07",
                    "text" =>
                        "¿Qué documentación de aprobación de stakeholders se necesita? (Validación externa)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Firmas formales en acta de aceptación.",
                        ],
                        ["key" => "B", "label" => "Aprobación por email."],
                        [
                            "key" => "C",
                            "label" => "No se solicita aprobación explícita.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-08",
                    "text" =>
                        "¿Se realizan evaluaciones finales del desempeño del equipo? (Retroalimentación)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (360° + revisión de objetivos).",
                        ],
                        ["key" => "B", "label" => "Solo evaluación informal."],
                        ["key" => "C", "label" => "No se evalúa."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-09",
                    "text" =>
                        "¿Existen garantías posteriores al cierre del proyecto? (Soporte post-entrega)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (período de garantía documentado).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Solo soporte básico por 30 días.",
                        ],
                        ["key" => "C", "label" => "No hay garantías."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-10",
                    "text" =>
                        "¿Cómo se documentarán formalmente las lecciones aprendidas? (Mejora continua)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Informe estructurado + repositorio corporativo.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Minutas de reuniones internas.",
                        ],
                        ["key" => "C", "label" => "No se documentan."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-11",
                    "text" =>
                        "¿Se tiene contemplado un checklist formal de actividades obligatorias para el cierre? (Control de procesos)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (lista verificada por PMO).",
                        ],
                        ["key" => "B", "label" => "Checklist informal."],
                        ["key" => "C", "label" => "No existe."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-12",
                    "text" =>
                        "¿Existe un informe específico que documente el desempeño financiero final del proyecto? (Rendición de cuentas)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (análisis de ROI, desviaciones, EBITDA).",
                        ],
                        ["key" => "B", "label" => "Solo resumen ejecutivo."],
                        ["key" => "C", "label" => "No se genera."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-13",
                    "text" =>
                        "¿Se ha considerado formalmente el proceso de liberación del equipo humano hacia otros proyectos? (Gestión de talento)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (plan de transición + HR).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (conversaciones informales).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "No, el equipo se redistribuye orgánicamente.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-14",
                    "text" =>
                        "¿Cuál es el mecanismo específico para garantizar la correcta transferencia técnica a los usuarios? (Capacitación/soporte)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Capacitación formal + documentación técnica.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Sesiones ad-hoc según demanda.",
                        ],
                        [
                            "key" => "C",
                            "label" => "No hay transferencia planificada.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-15",
                    "text" =>
                        "¿Quién coordina específicamente el cierre formal con proveedores externos involucrados? (Gestión contractual)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "PM o área de compras."],
                        ["key" => "B", "label" => "Equipo legal."],
                        [
                            "key" => "C",
                            "label" => "No se coordina formalmente.",
                        ],
                        [
                            "key" => "D",
                            "label" => "No hay proveedores externos.",
                        ],
                    ],
                ],
                [
                    "code" => "CIE-16",
                    "text" =>
                        "¿Está definida una política específica para gestionar reclamos o pendientes tras el cierre formal? (Protección legal)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (plazos, responsables, SLA post-cierre).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (acuerdos verbales).",
                        ],
                        ["key" => "C", "label" => "No hay política."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-17",
                    "text" =>
                        "¿Qué procedimiento se seguirá para archivar formalmente toda la documentación del proyecto? (Gestión del conocimiento)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Repositorio central con metadatos y permisos.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Almacenamiento local (ej.: carpeta compartida).",
                        ],
                        ["key" => "C", "label" => "No se archiva formalmente."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-18",
                    "text" =>
                        "¿Existe un plan específico para asegurar la aceptación formal de los entregables finales? (Validación)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (checklist de aceptación + firma).",
                        ],
                        ["key" => "B", "label" => "Validación informal."],
                        ["key" => "C", "label" => "No hay plan."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "CIE-19",
                    "text" =>
                        "¿Está considerado el tiempo adicional necesario para documentación final posterior al cierre? (Planificación realista)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (incluido en cronograma con recursos asignados).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Parcial (se hará si hay tiempo).",
                        ],
                        [
                            "key" => "C",
                            "label" =>
                                "No, se asume que estará listo para la fecha de cierre.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
            ]);

            // =======================================
            // SECCIÓN 8: Revisión y Mejora Continua
            // =======================================
            $this->bulkInsertSection("REV", "Revisión y Mejora Continua", [
                [
                    "code" => "REV-01",
                    "text" =>
                        "¿Quién liderará la revisión post-implementación? (Responsabilidad clave)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "PMO o líder dedicado a mejora continua.",
                        ],
                        ["key" => "B", "label" => "Project Manager original."],
                        ["key" => "C", "label" => "Equipo interno rotativo."],
                        ["key" => "D", "label" => "No asignado."],
                    ],
                ],
                [
                    "code" => "REV-02",
                    "text" =>
                        "¿Qué métricas específicas se utilizarán para evaluar desempeño post-proyecto? (Medición objetiva)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "KPIs alineados a objetivos (ej.: ROI, satisfacción cliente).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Métricas operativas básicas (ej.: tiempo de respuesta).",
                        ],
                        ["key" => "C", "label" => "No hay métricas definidas."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-03",
                    "text" =>
                        "¿Qué documentación formal se requiere para la evaluación? (Evidencia estructurada)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Informe ejecutivo + datos crudos + actas de reuniones.",
                        ],
                        ["key" => "B", "label" => "Solo informe resumido."],
                        [
                            "key" => "C",
                            "label" => "Documentación mínima (emails/notas).",
                        ],
                        ["key" => "D", "label" => "No se requiere."],
                    ],
                ],
                [
                    "code" => "REV-04",
                    "text" =>
                        "¿Quién es responsable de documentar las lecciones aprendidas? (Trazabilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Líder de revisión + equipo transversal.",
                        ],
                        ["key" => "B", "label" => "Solo Project Manager."],
                        ["key" => "C", "label" => "Participación voluntaria."],
                        ["key" => "D", "label" => "Nadie asignado."],
                    ],
                ],
                [
                    "code" => "REV-05",
                    "text" =>
                        "¿Qué plan existe para implementación de mejoras? (Acción concreta)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Roadmap con dueños, plazos y recursos.",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Lista de sugerencias sin planificación.",
                        ],
                        ["key" => "C", "label" => "No hay plan."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-06",
                    "text" =>
                        "¿Qué frecuencia tendrán las revisiones continuas posteriores? (Seguimiento)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Mensual (primeros 3 meses) + trimestral.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Una revisión final a los 6 meses.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Esporádica (según disponibilidad).",
                        ],
                        ["key" => "D", "label" => "No se realizarán."],
                    ],
                ],
                [
                    "code" => "REV-07",
                    "text" =>
                        "¿Cómo se almacenarán y compartirán las lecciones aprendidas? (Accesibilidad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Repositorio corporativo + sesiones de socialización.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Drive compartido con acceso limitado.",
                        ],
                        [
                            "key" => "C",
                            "label" => "Archivos locales no centralizados.",
                        ],
                        ["key" => "D", "label" => "No se compartirán."],
                    ],
                ],
                [
                    "code" => "REV-08",
                    "text" =>
                        "¿Quién validará las mejoras propuestas? (Gobernanza)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Comité directivo o sponsor.",
                        ],
                        ["key" => "B", "label" => "Líder de área afectada."],
                        ["key" => "C", "label" => "Autovalidación por equipo."],
                        ["key" => "D", "label" => "No hay validación formal."],
                    ],
                ],
                [
                    "code" => "REV-09",
                    "text" =>
                        "¿Qué nivel de involucramiento tendrán stakeholders en el proceso de revisión continua? (Compromiso)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Alto (reuniones dedicadas + firmas de aval).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Moderado (encuestas o revisiones puntuales).",
                        ],
                        [
                            "key" => "C",
                            "label" => "Bajo (solo notificaciones).",
                        ],
                        ["key" => "D", "label" => "Ninguno."],
                    ],
                ],
                [
                    "code" => "REV-10",
                    "text" =>
                        "¿Qué metodología específica se usará para evaluar retrospectivamente la efectividad del equipo? (Enfoque estructurado)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Retrospectiva ágil + SWOT + 5 Whys.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Discusión abierta sin metodología.",
                        ],
                        ["key" => "C", "label" => "No se evaluará."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-11",
                    "text" =>
                        "¿Existe un mecanismo formal para recoger retroalimentación anónima del equipo y stakeholders? (Transparencia)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (encuestas anónimas + buzón de sugerencias).",
                        ],
                        ["key" => "B", "label" => "Solo feedback verbal."],
                        ["key" => "C", "label" => "No se solicitará."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-12",
                    "text" =>
                        "¿Se ha definido claramente cómo se comunicarán las mejoras identificadas a toda la organización? (Difusión)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (newsletters, talleres, intranet).",
                        ],
                        [
                            "key" => "B",
                            "label" =>
                                "Parcial (email a involucrados directos).",
                        ],
                        [
                            "key" => "C",
                            "label" => "No hay plan de comunicación.",
                        ],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-13",
                    "text" =>
                        "¿Qué acciones específicas se tomarán para institucionalizar las lecciones aprendidas? (Cambio cultural)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Actualización de procesos + capacitación obligatoria.",
                        ],
                        [
                            "key" => "B",
                            "label" => "Recomendaciones no vinculantes.",
                        ],
                        ["key" => "C", "label" => "Ninguna acción."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-14",
                    "text" =>
                        "¿Existe un proceso formal para evaluar periódicamente la eficacia de las mejoras implementadas? (Mejora continua)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (auditorías cada 6 meses).",
                        ],
                        ["key" => "B", "label" => "Parcial (revisión ad-hoc)."],
                        ["key" => "C", "label" => "No."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-15",
                    "text" =>
                        "¿Quién es responsable de asegurar la implementación efectiva de mejoras identificadas? (Accountability)",
                    "type" => "single_4",
                    "options" => [
                        ["key" => "A", "label" => "PMO o área de Calidad."],
                        ["key" => "B", "label" => "Líderes de área afectada."],
                        ["key" => "C", "label" => "No asignado."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-16",
                    "text" =>
                        "¿Se ha definido un periodo específico para realizar una revisión extendida de beneficios post-proyecto? (Medición de impacto)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" => "Sí (ej.: 6 y 12 meses post-cierre).",
                        ],
                        ["key" => "B", "label" => "Solo una revisión inicial."],
                        ["key" => "C", "label" => "No definido."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-17",
                    "text" =>
                        "¿Existen criterios claros para determinar la efectividad de las mejoras aplicadas? (Objetividad)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: reducción de incidencias, aumento de productividad).",
                        ],
                        [
                            "key" => "B",
                            "label" => "Criterios cualitativos subjetivos.",
                        ],
                        ["key" => "C", "label" => "No definidos."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-18",
                    "text" =>
                        "¿Se ha establecido un comité específico de revisión continua con roles definidos claramente? (Estructura)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Sí (ej.: líder, facilitador, documentador).",
                        ],
                        ["key" => "B", "label" => "Roles informales."],
                        ["key" => "C", "label" => "No existe comité."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
                [
                    "code" => "REV-19",
                    "text" =>
                        "¿Qué documentación formal registrará específicamente los resultados de la revisión continua? (Histórico)",
                    "type" => "single_4",
                    "options" => [
                        [
                            "key" => "A",
                            "label" =>
                                "Informes estándar + sistema de gestión.",
                        ],
                        ["key" => "B", "label" => "Minutas de reuniones."],
                        ["key" => "C", "label" => "No se documentarán."],
                        ["key" => "D", "label" => "No aplica."],
                    ],
                ],
            ]);

            // ====== ROUTING & VISIBILITY (al final del transaction) ======
            $this->applyRouting();
        });
    }

    private function bulkInsertSection(
        string $sectionCode,
        string $sectionName,
        array $questions
    ): void {
        // Orden determinístico por posición del array (idempotente)
        $order = 1;

        foreach ($questions as $row) {
            $question = MethodologyQuestion::updateOrCreate(
                ["code" => $row["code"]],
                [
                    "section_code" => $sectionCode,
                    "section_name" => $sectionName,
                    "text" => $row["text"],
                    "type" => $row["type"],
                    "order" => $order++,
                    "is_active" => true,
                    "logic" => null, // se reescribe luego en applyRouting()
                ]
            );

            $optOrder = 1;
            foreach ($row["options"] as $opt) {
                MethodologyOption::updateOrCreate(
                    [
                        "question_id" => $question->id,
                        "key" => $opt["key"],
                    ],
                    [
                        "label" => $opt["label"],
                        "order" => $optOrder++,
                        "score" => null,
                        "next_question_id" => null, // se setea luego en applyRouting()
                    ]
                );
            }
        }
    }

    private function applyRouting(): void
{
    $ids = MethodologyQuestion::pluck("id", "code"); // code -> id helper

    // Helper: set next_question_id for a specific option
    $setNext = function (string $qCode, string $optKey, ?string $toCode) use ($ids) {
        if (!isset($ids[$qCode])) return;
        \App\Models\project\MethodologyOption::where("question_id", $ids[$qCode])
            ->where("key", $optKey)
            ->update([
                "next_question_id" => ($toCode && isset($ids[$toCode])) ? $ids[$toCode] : null,
            ]);
    };

    // Helper: append ask_if rule instead of overwriting (no pisa reglas previas)
    $setAskIfMerge = function (string $qCode, array $rule) use ($ids) {
        if (!isset($ids[$qCode])) return;
        $q = \App\Models\project\MethodologyQuestion::find($ids[$qCode]);
        $logic = $q->logic ? json_decode($q->logic, true) : [];
        if (!isset($logic["ask_if"]) || !is_array($logic["ask_if"])) {
            $logic["ask_if"] = [];
        }
        $logic["ask_if"][] = $rule;
        $q->update(["logic" => json_encode($logic, JSON_UNESCAPED_UNICODE)]);
    };

    // =========================
    // IMP (Impacto)
    // =========================
    $setNext("IMP-01","A","IMP-02");
    $setNext("IMP-01","B","IMP-02");
    $setNext("IMP-01","C","IMP-04");
    $setNext("IMP-01","D","IMP-08");

    // Visibilidad ejemplo (ya en tu seeder)
    $setAskIfMerge("IMP-03", ["any" => [["q"=>"IMP-01","in"=>["A","B"]]]]);

    $setNext("IMP-02","A","IMP-03");
    $setNext("IMP-02","B","IMP-03");
    $setNext("IMP-02","C","IMP-04");
    $setNext("IMP-02","D","IMP-04");

    $setNext("IMP-03","A","IMP-04");
    $setNext("IMP-03","B","IMP-04");
    $setNext("IMP-03","C","IMP-06");
    $setNext("IMP-03","D","IMP-06");

    $setNext("IMP-04","A","IMP-05");
    $setNext("IMP-04","B","IMP-05");
    $setNext("IMP-04","C","IMP-07");
    $setNext("IMP-04","D","IMP-09");

    $setNext("IMP-05","A","IMP-06");
    $setNext("IMP-05","B","IMP-06");
    $setNext("IMP-05","C","IMP-09");
    $setNext("IMP-05","D","IMP-10");

    $setNext("IMP-06","A","IMP-07");
    $setNext("IMP-06","B","IMP-07");
    $setNext("IMP-06","C","IMP-07");
    $setNext("IMP-06","D","IMP-10");

    $setNext("IMP-07","A","IMP-08");
    $setNext("IMP-07","B","IMP-08");
    $setNext("IMP-07","C","IMP-08");
    $setNext("IMP-07","D","IMP-10");

    $setNext("IMP-08","A","IMP-09");
    $setNext("IMP-08","B","IMP-09");
    $setNext("IMP-08","C","IMP-09");
    $setNext("IMP-08","D","IMP-10");

    $setNext("IMP-09","A","IMP-10");
    $setNext("IMP-09","B","IMP-10");
    $setNext("IMP-09","C","IMP-10");
    $setNext("IMP-09","D","IMP-12");

    $setNext("IMP-10","A","IMP-11");
    $setNext("IMP-10","B","IMP-11");
    $setNext("IMP-10","C","IMP-12");
    $setNext("IMP-10","D","IMP-12");

    $setNext("IMP-11","A","IMP-12");
    $setNext("IMP-11","B","IMP-12");
    $setNext("IMP-11","C","IMP-12");
    $setNext("IMP-11","D","IMP-12");

    $setNext("IMP-12","A","IMP-13");
    $setNext("IMP-12","B","IMP-13");
    $setNext("IMP-12","C","IMP-15");
    $setNext("IMP-12","D","IMP-15");

    $setNext("IMP-13","A","IMP-14");
    $setNext("IMP-13","B","IMP-14");
    $setNext("IMP-13","C","IMP-15");
    $setNext("IMP-13","D","IMP-18");

    $setNext("IMP-14","A","IMP-15");
    $setNext("IMP-14","B","IMP-15");
    $setNext("IMP-14","C","IMP-15");
    $setNext("IMP-14","D","IMP-18");

    $setNext("IMP-15","A","IMP-16");
    $setNext("IMP-15","B","IMP-16");
    $setNext("IMP-15","C","IMP-18");
    $setNext("IMP-15","D","IMP-18");

    $setNext("IMP-16","A","IMP-17");
    $setNext("IMP-16","B","IMP-17");
    $setNext("IMP-16","C","IMP-18");
    $setNext("IMP-16","D","IMP-19");

    $setNext("IMP-17","A","IMP-18");
    $setNext("IMP-17","B","IMP-18");
    $setNext("IMP-17","C","IMP-18");
    $setNext("IMP-17","D","IMP-19");

    $setNext("IMP-18","A","IMP-19");
    $setNext("IMP-18","B","IMP-19");
    $setNext("IMP-18","C","IMP-19");
    $setNext("IMP-18","D","IMP-19");

    // IMP-19 → ALC-01 (todas)
    foreach (["A","B","C","D"] as $k) $setNext("IMP-19",$k,"ALC-01");

    // =========================
    // ALC (Alcance)
    // =========================
    $setNext("ALC-01","A","ALC-04");
    $setNext("ALC-01","B","ALC-03");
    $setNext("ALC-01","C","ALC-02");
    $setNext("ALC-01","D","ALC-02");

    $setNext("ALC-02","A","ALC-05");
    $setNext("ALC-02","B","ALC-04");
    $setNext("ALC-02","C","ALC-03");
    $setNext("ALC-02","D","ALC-03");

    $setNext("ALC-03","A","ALC-09");
    $setNext("ALC-03","B","ALC-06");
    $setNext("ALC-03","C","ALC-05");
    $setNext("ALC-03","D","ALC-04");

    $setNext("ALC-04","A","ALC-06");
    $setNext("ALC-04","B","ALC-06");
    $setNext("ALC-04","C","ALC-05");
    $setNext("ALC-04","D","ALC-05");

    $setNext("ALC-05","A","ALC-06");
    $setNext("ALC-05","B","ALC-06");
    $setNext("ALC-05","C","ALC-09");
    $setNext("ALC-05","D","ALC-09");

    $setNext("ALC-06","A","ALC-10");
    $setNext("ALC-06","B","ALC-10");
    $setNext("ALC-06","C","ALC-08");
    $setNext("ALC-06","D","ALC-07");

    $setNext("ALC-07","A","ALC-10");
    $setNext("ALC-07","B","ALC-10");
    $setNext("ALC-07","C","ALC-08");
    $setNext("ALC-07","D","ALC-08");

    $setNext("ALC-08","A","ALC-12");
    $setNext("ALC-08","B","ALC-09");
    $setNext("ALC-08","C","ALC-09");
    $setNext("ALC-08","D","ALC-09");

    $setNext("ALC-09","A","ALC-13");
    $setNext("ALC-09","B","ALC-12");
    $setNext("ALC-09","C","ALC-10");
    $setNext("ALC-09","D","ALC-10");

    $setNext("ALC-10","A","ALC-13");
    $setNext("ALC-10","B","ALC-13");
    $setNext("ALC-10","C","ALC-11");
    $setNext("ALC-10","D","ALC-11");

    $setNext("ALC-11","A","ALC-12");
    $setNext("ALC-11","B","ALC-12");
    $setNext("ALC-11","C","ALC-12");
    $setNext("ALC-11","D","ALC-12");

    $setNext("ALC-12","A","ALC-13");
    $setNext("ALC-12","B","ALC-13");
    $setNext("ALC-12","C","ALC-13");
    $setNext("ALC-12","D","ALC-13");

    $setNext("ALC-13","A","ALC-14");
    $setNext("ALC-13","B","ALC-14");
    $setNext("ALC-13","C","ALC-14");
    $setNext("ALC-13","D","ALC-14");

    $setNext("ALC-14","A","ALC-16");
    $setNext("ALC-14","B","ALC-15");
    $setNext("ALC-14","C","ALC-15");
    $setNext("ALC-14","D","ALC-15");

    $setNext("ALC-15","A","ALC-16");
    $setNext("ALC-15","B","ALC-16");
    $setNext("ALC-15","C","ALC-17");
    $setNext("ALC-15","D","ALC-17");

    $setNext("ALC-16","A","ALC-17");
    $setNext("ALC-16","B","ALC-17");
    $setNext("ALC-16","C","ALC-17");
    $setNext("ALC-16","D","ALC-17");

    // ALC-17 → PLA-01
    foreach (["A","B","C","D"] as $k) $setNext("ALC-17",$k,"PLA-01");

    // =========================
    // PLA (Planificación)
    // =========================
    // PLA-01 (6 opciones)
    $setNext("PLA-01","A","PLA-07");
    $setNext("PLA-01","B","PLA-04");
    $setNext("PLA-01","C","PLA-05");
    $setNext("PLA-01","D","PLA-02");
    $setNext("PLA-01","E","PLA-02");
    $setNext("PLA-01","F","PLA-02");

    // PLA-02 (corregido: 05/04/03)
    $setNext("PLA-02","A","PLA-05");
    $setNext("PLA-02","B","PLA-04");
    $setNext("PLA-02","C","PLA-03");
    $setNext("PLA-02","D","PLA-03");

    $setNext("PLA-03","A","PLA-04");
    $setNext("PLA-03","B","PLA-05");
    $setNext("PLA-03","C","PLA-06");
    $setNext("PLA-03","D","PLA-04");

    $setNext("PLA-04","A","PLA-07");
    $setNext("PLA-04","B","PLA-07");
    $setNext("PLA-04","C","PLA-05");
    $setNext("PLA-04","D","PLA-05");

    $setNext("PLA-05","A","PLA-09");
    $setNext("PLA-05","B","PLA-09");
    $setNext("PLA-05","C","PLA-07");
    $setNext("PLA-05","D","PLA-06");

    $setNext("PLA-06","A","PLA-09");
    $setNext("PLA-06","B","PLA-09");
    $setNext("PLA-06","C","PLA-07");
    $setNext("PLA-06","D","PLA-07");

    $setNext("PLA-07","A","PLA-08");
    $setNext("PLA-07","B","PLA-08");
    $setNext("PLA-07","C","PLA-10");
    $setNext("PLA-07","D","PLA-08");

    $setNext("PLA-08","A","PLA-11");
    $setNext("PLA-08","B","PLA-11");
    $setNext("PLA-08","C","PLA-09");
    $setNext("PLA-08","D","PLA-09");

    $setNext("PLA-09","A","PLA-13");
    $setNext("PLA-09","B","PLA-12");
    $setNext("PLA-09","C","PLA-10");
    $setNext("PLA-09","D","PLA-10");

    $setNext("PLA-10","A","PLA-17");
    $setNext("PLA-10","B","PLA-15");
    $setNext("PLA-10","C","PLA-11");
    $setNext("PLA-10","D","PLA-11");

    $setNext("PLA-11","A","PLA-15");
    $setNext("PLA-11","B","PLA-15");
    $setNext("PLA-11","C","PLA-12");
    $setNext("PLA-11","D","PLA-12");

    $setNext("PLA-12","A","PLA-15");
    $setNext("PLA-12","B","PLA-13");
    $setNext("PLA-12","C","PLA-13");
    $setNext("PLA-12","D","PLA-13");

    $setNext("PLA-13","A","PLA-18");
    $setNext("PLA-13","B","PLA-17");
    $setNext("PLA-13","C","PLA-14");
    $setNext("PLA-13","D","PLA-14");

    $setNext("PLA-14","A","PLA-18");
    $setNext("PLA-14","B","PLA-15");
    $setNext("PLA-14","C","PLA-15");
    $setNext("PLA-14","D","PLA-15");

    $setNext("PLA-15","A","PLA-18");
    $setNext("PLA-15","B","PLA-16");
    $setNext("PLA-15","C","PLA-16");
    $setNext("PLA-15","D","PLA-16");

    $setNext("PLA-16","A","PLA-17");
    $setNext("PLA-16","B","PLA-17");
    $setNext("PLA-16","C","PLA-17");
    $setNext("PLA-16","D","PLA-17");

    $setNext("PLA-17","A","PLA-18");
    $setNext("PLA-17","B","PLA-18");
    $setNext("PLA-17","C","PLA-18");
    $setNext("PLA-17","D","PLA-18");

    // PLA-18 → RIS-01
    foreach (["A","B","C","D"] as $k) $setNext("PLA-18",$k,"RIS-01");

    // =========================
    // RIS (Riesgos)
    // =========================
    $setNext("RIS-01","A","RIS-05");
    $setNext("RIS-01","B","RIS-05");
    $setNext("RIS-01","C","RIS-02");
    $setNext("RIS-01","D","RIS-02");

    $setNext("RIS-02","A","RIS-03");
    $setNext("RIS-02","B","RIS-03");
    $setNext("RIS-02","C","RIS-05");
    $setNext("RIS-02","D","RIS-09");

    $setNext("RIS-03","A","RIS-04");
    $setNext("RIS-03","B","RIS-04");
    $setNext("RIS-03","C","RIS-06");
    $setNext("RIS-03","D","RIS-09");

    $setNext("RIS-04","A","RIS-05");
    $setNext("RIS-04","B","RIS-05");
    $setNext("RIS-04","C","RIS-05");
    $setNext("RIS-04","D","RIS-06");

    $setNext("RIS-05","A","RIS-09");
    $setNext("RIS-05","B","RIS-08");
    $setNext("RIS-05","C","RIS-06");
    $setNext("RIS-05","D","RIS-06");

    $setNext("RIS-06","A","RIS-09");
    $setNext("RIS-06","B","RIS-08");
    $setNext("RIS-06","C","RIS-07");
    $setNext("RIS-06","D","RIS-07");

    $setNext("RIS-07","A","RIS-09");
    $setNext("RIS-07","B","RIS-09");
    $setNext("RIS-07","C","RIS-08");
    $setNext("RIS-07","D","RIS-08");

    $setNext("RIS-08","A","RIS-12");
    $setNext("RIS-08","B","RIS-10");
    $setNext("RIS-08","C","RIS-09");
    $setNext("RIS-08","D","RIS-09");

    $setNext("RIS-09","A","RIS-10");
    $setNext("RIS-09","B","RIS-10");
    $setNext("RIS-09","C","RIS-13");
    $setNext("RIS-09","D","RIS-13");

    $setNext("RIS-10","A","RIS-11");
    $setNext("RIS-10","B","RIS-11");
    $setNext("RIS-10","C","RIS-13");
    $setNext("RIS-10","D","RIS-12");

    $setNext("RIS-11","A","RIS-12");
    $setNext("RIS-11","B","RIS-12");
    $setNext("RIS-11","C","RIS-16");
    $setNext("RIS-11","D","RIS-15");

    $setNext("RIS-12","A","RIS-15");
    $setNext("RIS-12","B","RIS-15");
    $setNext("RIS-12","C","RIS-13");
    $setNext("RIS-12","D","RIS-13");

    $setNext("RIS-13","A","RIS-18");
    $setNext("RIS-13","B","RIS-17");
    $setNext("RIS-13","C","RIS-14");
    $setNext("RIS-13","D","RIS-14");

    $setNext("RIS-14","A","RIS-18");
    $setNext("RIS-14","B","RIS-15");
    $setNext("RIS-14","C","RIS-15");
    $setNext("RIS-14","D","RIS-15");

    $setNext("RIS-15","A","RIS-18");
    $setNext("RIS-15","B","RIS-16");
    $setNext("RIS-15","C","RIS-16");
    $setNext("RIS-15","D","RIS-16");

    $setNext("RIS-16","A","RIS-17");
    $setNext("RIS-16","B","RIS-17");
    $setNext("RIS-16","C","RIS-17");
    $setNext("RIS-16","D","RIS-19");

    $setNext("RIS-17","A","RIS-18");
    $setNext("RIS-17","B","RIS-18");
    $setNext("RIS-17","C","RIS-18");
    $setNext("RIS-17","D","RIS-19");

    $setNext("RIS-18","A","RIS-19");
    $setNext("RIS-18","B","RIS-19");
    $setNext("RIS-18","C","RIS-19");
    $setNext("RIS-18","D","RIS-19");

    // RIS-19 → EJE-01
    foreach (["A","B","C","D"] as $k) $setNext("RIS-19",$k,"EJE-01");

    // =========================
    // EJE (Ejecución)
    // =========================
    $setNext("EJE-01","A","EJE-06");
    $setNext("EJE-01","B","EJE-06");
    $setNext("EJE-01","C","EJE-02");
    $setNext("EJE-01","D","EJE-02");

    $setNext("EJE-02","A","EJE-06");
    $setNext("EJE-02","B","EJE-06");
    $setNext("EJE-02","C","EJE-03");
    $setNext("EJE-02","D","EJE-03");

    $setNext("EJE-03","A","EJE-05");
    $setNext("EJE-03","B","EJE-05");
    $setNext("EJE-03","C","EJE-04");
    $setNext("EJE-03","D","EJE-04");

    $setNext("EJE-04","A","EJE-06");
    $setNext("EJE-04","B","EJE-06");
    $setNext("EJE-04","C","EJE-05");
    $setNext("EJE-04","D","EJE-05");

    $setNext("EJE-05","A","EJE-08");
    $setNext("EJE-05","B","EJE-08");
    $setNext("EJE-05","C","EJE-06");
    $setNext("EJE-05","D","EJE-06");

    $setNext("EJE-06","A","EJE-14");
    $setNext("EJE-06","B","EJE-09");
    $setNext("EJE-06","C","EJE-07");
    $setNext("EJE-06","D","EJE-07");

    $setNext("EJE-07","A","EJE-09");
    $setNext("EJE-07","B","EJE-09");
    $setNext("EJE-07","C","EJE-08");
    $setNext("EJE-07","D","EJE-08");

    $setNext("EJE-08","A","EJE-12");
    $setNext("EJE-08","B","EJE-10");
    $setNext("EJE-08","C","EJE-09");
    $setNext("EJE-08","D","EJE-09");

    $setNext("EJE-09","A","EJE-10");
    $setNext("EJE-09","B","EJE-10");
    $setNext("EJE-09","C","EJE-10");
    $setNext("EJE-09","D","EJE-10");

    $setNext("EJE-10","A","EJE-11");
    $setNext("EJE-10","B","EJE-11");
    $setNext("EJE-10","C","EJE-13");
    $setNext("EJE-10","D","EJE-12");

    $setNext("EJE-11","A","EJE-12");
    $setNext("EJE-11","B","EJE-12");
    $setNext("EJE-11","C","EJE-16");
    $setNext("EJE-11","D","EJE-15");

    $setNext("EJE-12","A","EJE-15");
    $setNext("EJE-12","B","EJE-15");
    $setNext("EJE-12","C","EJE-13");
    $setNext("EJE-12","D","EJE-13");

    $setNext("EJE-13","A","EJE-14");
    $setNext("EJE-13","B","EJE-14");
    $setNext("EJE-13","C","EJE-14");
    $setNext("EJE-13","D","EJE-14");

    $setNext("EJE-14","A","EJE-17");
    $setNext("EJE-14","B","EJE-17");
    $setNext("EJE-14","C","EJE-15");
    $setNext("EJE-14","D","EJE-15");

    $setNext("EJE-15","A","EJE-18");
    $setNext("EJE-15","B","EJE-18");
    $setNext("EJE-15","C","EJE-16");
    $setNext("EJE-15","D","EJE-16");

    $setNext("EJE-16","A","EJE-17");
    $setNext("EJE-16","B","EJE-17");
    $setNext("EJE-16","C","EJE-17");
    $setNext("EJE-16","D","EJE-18");

    $setNext("EJE-17","A","EJE-18");
    $setNext("EJE-17","B","EJE-18");
    $setNext("EJE-17","C","EJE-18");
    $setNext("EJE-17","D","EJE-18");

    // EJE-18 → CAL-01 (Calidad va después de Ejecución)
    foreach (["A","B","C","D"] as $k) $setNext("EJE-18",$k,"CAL-01");

    // =========================
    // CAL (Calidad) — según matriz adjunta
    // =========================
    $setNext("CAL-01","A","CAL-06");
    $setNext("CAL-01","B","CAL-04");
    $setNext("CAL-01","C","CAL-02");
    $setNext("CAL-01","D","CAL-02");

    $setNext("CAL-02","A","CAL-06");
    $setNext("CAL-02","B","CAL-04");
    $setNext("CAL-02","C","CAL-03");
    $setNext("CAL-02","D","CAL-03");

    $setNext("CAL-03","A","CAL-06");
    $setNext("CAL-03","B","CAL-04");
    $setNext("CAL-03","C","CAL-04");
    $setNext("CAL-03","D","CAL-04");

    $setNext("CAL-04","A","CAL-06");
    $setNext("CAL-04","B","CAL-05");
    $setNext("CAL-04","C","CAL-05");
    $setNext("CAL-04","D","CAL-05");

    $setNext("CAL-05","A","CAL-06");
    $setNext("CAL-05","B","CAL-06");
    $setNext("CAL-05","C","CAL-06");
    $setNext("CAL-05","D","CAL-06");

    $setNext("CAL-06","A","CAL-09");
    $setNext("CAL-06","B","CAL-09");
    $setNext("CAL-06","C","CAL-07");
    $setNext("CAL-06","D","CAL-07");

    $setNext("CAL-07","A","CAL-09");
    $setNext("CAL-07","B","CAL-08");
    $setNext("CAL-07","C","CAL-08");
    $setNext("CAL-07","D","CAL-08");

    $setNext("CAL-08","A","CAL-10");
    $setNext("CAL-08","B","CAL-10");
    $setNext("CAL-08","C","CAL-09");
    $setNext("CAL-08","D","CAL-09");

    $setNext("CAL-09","A","CAL-10");
    $setNext("CAL-09","B","CAL-10");
    $setNext("CAL-09","C","CAL-10");
    $setNext("CAL-09","D","CAL-10");

    $setNext("CAL-10","A","CAL-13");
    $setNext("CAL-10","B","CAL-12");
    $setNext("CAL-10","C","CAL-11");
    $setNext("CAL-10","D","CAL-11");

    $setNext("CAL-11","A","CAL-13");
    $setNext("CAL-11","B","CAL-12");
    $setNext("CAL-11","C","CAL-12");
    $setNext("CAL-11","D","CAL-12");

    $setNext("CAL-12","A","CAL-14");
    $setNext("CAL-12","B","CAL-13");
    $setNext("CAL-12","C","CAL-13");
    $setNext("CAL-12","D","CAL-13");

    $setNext("CAL-13","A","CAL-14");
    $setNext("CAL-13","B","CAL-14");
    $setNext("CAL-13","C","CAL-14");
    $setNext("CAL-13","D","CAL-14");

    // CAL-14 → CIE-01 (Cierre)
    foreach (["A","B","C","D"] as $k) $setNext("CAL-14",$k,"CIE-01");

    // =========================
    // CIE (Cierre)
    // =========================
    $setNext("CIE-01","A","CIE-06");
    $setNext("CIE-01","B","CIE-06");
    $setNext("CIE-01","C","CIE-02");
    $setNext("CIE-01","D","CIE-02");

    $setNext("CIE-02","A","CIE-06");
    $setNext("CIE-02","B","CIE-06");
    $setNext("CIE-02","C","CIE-03");
    $setNext("CIE-02","D","CIE-03");

    $setNext("CIE-03","A","CIE-04");
    $setNext("CIE-03","B","CIE-04");
    $setNext("CIE-03","C","CIE-04");
    $setNext("CIE-03","D","CIE-04");

    $setNext("CIE-04","A","CIE-07");
    $setNext("CIE-04","B","CIE-07");
    $setNext("CIE-04","C","CIE-05");
    $setNext("CIE-04","D","CIE-05");

    $setNext("CIE-05","A","CIE-09");
    $setNext("CIE-05","B","CIE-09");
    $setNext("CIE-05","C","CIE-06");
    $setNext("CIE-05","D","CIE-06");

    $setNext("CIE-06","A","CIE-11");
    $setNext("CIE-06","B","CIE-09");
    $setNext("CIE-06","C","CIE-07");
    $setNext("CIE-06","D","CIE-07");

    $setNext("CIE-07","A","CIE-10");
    $setNext("CIE-07","B","CIE-10");
    $setNext("CIE-07","C","CIE-08");
    $setNext("CIE-07","D","CIE-08");

    $setNext("CIE-08","A","CIE-10");
    $setNext("CIE-08","B","CIE-10");
    $setNext("CIE-08","C","CIE-09");
    $setNext("CIE-08","D","CIE-09");

    $setNext("CIE-09","A","CIE-10");
    $setNext("CIE-09","B","CIE-10");
    $setNext("CIE-09","C","CIE-10");
    $setNext("CIE-09","D","CIE-10");

    $setNext("CIE-10","A","CIE-14");
    $setNext("CIE-10","B","CIE-14");
    $setNext("CIE-10","C","CIE-11");
    $setNext("CIE-10","D","CIE-11");

    $setNext("CIE-11","A","CIE-15");
    $setNext("CIE-11","B","CIE-15");
    $setNext("CIE-11","C","CIE-12");
    $setNext("CIE-11","D","CIE-12");

    $setNext("CIE-12","A","CIE-13");
    $setNext("CIE-12","B","CIE-13");
    $setNext("CIE-12","C","CIE-13");
    $setNext("CIE-12","D","CIE-13");

    $setNext("CIE-13","A","CIE-14");
    $setNext("CIE-13","B","CIE-14");
    $setNext("CIE-13","C","CIE-14");
    $setNext("CIE-13","D","CIE-14");

    $setNext("CIE-14","A","CIE-17");
    $setNext("CIE-14","B","CIE-17");
    $setNext("CIE-14","C","CIE-15");
    $setNext("CIE-14","D","CIE-15");

    $setNext("CIE-15","A","CIE-18");
    $setNext("CIE-15","B","CIE-18");
    $setNext("CIE-15","C","CIE-16");
    $setNext("CIE-15","D","CIE-16");

    $setNext("CIE-16","A","CIE-17");
    $setNext("CIE-16","B","CIE-17");
    $setNext("CIE-16","C","CIE-17");
    $setNext("CIE-16","D","CIE-18");

    $setNext("CIE-17","A","CIE-18");
    $setNext("CIE-17","B","CIE-18");
    $setNext("CIE-17","C","CIE-18");
    $setNext("CIE-17","D","CIE-18");

    $setNext("CIE-18","A","CIE-19");
    $setNext("CIE-18","B","CIE-19");
    $setNext("CIE-18","C","CIE-19");
    $setNext("CIE-18","D","CIE-19");

    // CIE-19 → REV-01
    foreach (["A","B","C","D"] as $k) $setNext("CIE-19",$k,"REV-01");

    // =========================
    // REV (Revisión y Mejora Continua)
    // =========================
    $setNext("REV-01","A","REV-04");
    $setNext("REV-01","B","REV-04");
    $setNext("REV-01","C","REV-02");
    $setNext("REV-01","D","REV-02");

    $setNext("REV-02","A","REV-07");
    $setNext("REV-02","B","REV-06");
    $setNext("REV-02","C","REV-03");
    $setNext("REV-02","D","REV-03");

    $setNext("REV-03","A","REV-07");
    $setNext("REV-03","B","REV-06");
    $setNext("REV-03","C","REV-04");
    $setNext("REV-03","D","REV-04");

    $setNext("REV-04","A","REV-07");
    $setNext("REV-04","B","REV-07");
    $setNext("REV-04","C","REV-05");
    $setNext("REV-04","D","REV-05");

    $setNext("REV-05","A","REV-09");
    $setNext("REV-05","B","REV-09");
    $setNext("REV-05","C","REV-06");
    $setNext("REV-05","D","REV-06");

    $setNext("REV-06","A","REV-11");
    $setNext("REV-06","B","REV-09");
    $setNext("REV-06","C","REV-07");
    $setNext("REV-06","D","REV-07");

    $setNext("REV-07","A","REV-10");
    $setNext("REV-07","B","REV-10");
    $setNext("REV-07","C","REV-08");
    $setNext("REV-07","D","REV-08");

    $setNext("REV-08","A","REV-10");
    $setNext("REV-08","B","REV-10");
    $setNext("REV-08","C","REV-09");
    $setNext("REV-08","D","REV-09");

    $setNext("REV-09","A","REV-10");
    $setNext("REV-09","B","REV-10");
    $setNext("REV-09","C","REV-10");
    $setNext("REV-09","D","REV-10");

    $setNext("REV-10","A","REV-14");
    $setNext("REV-10","B","REV-14");
    $setNext("REV-10","C","REV-11");
    $setNext("REV-10","D","REV-11");

    $setNext("REV-11","A","REV-15");
    $setNext("REV-11","B","REV-15");
    $setNext("REV-11","C","REV-12");
    $setNext("REV-11","D","REV-12");

    $setNext("REV-12","A","REV-13");
    $setNext("REV-12","B","REV-13");
    $setNext("REV-12","C","REV-13");
    $setNext("REV-12","D","REV-13");

    $setNext("REV-13","A","REV-14");
    $setNext("REV-13","B","REV-14");
    $setNext("REV-13","C","REV-14");
    $setNext("REV-13","D","REV-14");

    $setNext("REV-14","A","REV-17");
    $setNext("REV-14","B","REV-17");
    $setNext("REV-14","C","REV-15");
    $setNext("REV-14","D","REV-15");

    $setNext("REV-15","A","REV-19");
    $setNext("REV-15","B","REV-19");
    $setNext("REV-15","C","REV-16");
    $setNext("REV-15","D","REV-16");

    $setNext("REV-16","A","REV-19");
    $setNext("REV-16","B","REV-19");
    $setNext("REV-16","C","REV-17");
    $setNext("REV-16","D","REV-18");

    $setNext("REV-17","A","REV-18");
    $setNext("REV-17","B","REV-18");
    $setNext("REV-17","C","REV-18");
    $setNext("REV-17","D","REV-18");

    $setNext("REV-18","A","REV-19");
    $setNext("REV-18","B","REV-19");
    $setNext("REV-18","C","REV-19");
    $setNext("REV-18","D","REV-19");

    // REV-19: fin de flujo (sin next) -> dejamos null
}
}
