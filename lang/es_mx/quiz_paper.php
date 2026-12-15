<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish (Mexico) strings for the Paper quiz report.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alreadyentered'] = 'Ya se ingresaron tus respuestas en papel para este cuestionario.';
$string['answerkey'] = 'Clave de respuestas';
$string['answersentered'] = 'Respuestas ingresadas';
$string['backtoreport'] = 'Volver a Cuestionario en papel';
$string['cannotread'] = 'No se pudieron leer estas respuestas: pregunta {$a}. Usa las letras indicadas para cada pregunta (por ejemplo B, o AC si es más de una) y calificaciones entre 0 y el máximo.';
$string['classfield'] = 'Clase: ____________';
$string['confirmdeleteentry'] = '¿Eliminar esta entrada en papel y el intento de cuestionario que creó? Se quitará la calificación del estudiante. Después podrás volver a ingresar sus respuestas.';
$string['confirmremake'] = '¿Crear versiones nuevas? Las hojas ya impresas con las versiones anteriores dejarán de coincidir. Las respuestas ya ingresadas se conservan.';
$string['confirmsubmitself'] = '¿Enviar tus respuestas? No podrás cambiarlas después.';
$string['confirmsubmitteacher'] = '¿Guardar estas respuestas y calificar el intento?';
$string['correctanswer'] = 'Respuesta correcta';
$string['datefield'] = 'Fecha: ____________';
$string['enteranswers'] = 'Ingresar respuestas en papel';
$string['enteredalready'] = 'ya ingresado (versión {$a})';
$string['enteredby'] = 'Ingresado por';
$string['enterforstudent'] = 'Ingresar las respuestas de un estudiante';
$string['enteringfor'] = 'Ingresando respuestas de <strong>{$a->name}</strong>, versión <strong>{$a->version}</strong>. Verifica que la letra de versión en la hoja coincida.';
$string['enteringself'] = 'Versión <strong>{$a->version}</strong>. Verifica que coincida con la letra en la parte de arriba de tu hoja y copia tus respuestas exactamente como están en el papel.';
$string['enteryouranswers'] = 'Ingresa tus respuestas en papel';
$string['entries'] = 'Hojas ingresadas';
$string['entryclosed'] = 'El ingreso de respuestas de este cuestionario en papel no está abierto.';
$string['entrycode'] = 'Código de ingreso';
$string['entrycode_help'] = 'Si se define, los estudiantes deben escribir este código antes de ingresar sus respuestas. Escríbelo en el pizarrón durante la clase para que no se puedan ingresar respuestas desde casa.';
$string['entrydeleted'] = 'Entrada en papel eliminada.';
$string['entryend'] = 'El ingreso cierra';
$string['entryendbeforestart'] = 'El ingreso debe cerrar después de abrir.';
$string['entryopen'] = 'El ingreso de respuestas del cuestionario en papel está abierto.';
$string['entrysaved'] = 'Respuestas guardadas y calificadas para {$a}.';
$string['entrysavedself'] = 'Tus respuestas se enviaron.';
$string['entrystart'] = 'El ingreso abre';
$string['intro'] = 'Imprime este cuestionario en papel y luego escribe las respuestas en Moodle (tú o los estudiantes) para crear intentos de cuestionario reales y calificados.';
$string['lettersheading'] = 'Opción múltiple';
$string['lettershelp'] = 'Escribe la letra o el número de la respuesta elegida, como aparece impreso (A, B, C… o 1, 2, 3…). Para "elige todas las que apliquen", escribe cada una, por ejemplo AC o 1,3. Verdadero/falso: T (verdadero) o F (falso). Déjalo en blanco si no se contestó.';
$string['makeversions'] = 'Crear versiones';
$string['makeversionsfirst'] = 'Primero crea las versiones.';
$string['manualheading'] = 'Preguntas calificadas a mano';
$string['manualhelp'] = 'Califícalas en la hoja y escribe aquí la calificación. Déjalas en blanco para calificarlas después (aparecen sin contestar hasta que les des una calificación desde la revisión del intento).';
$string['manualnote'] = 'Pregunta {$a}: tu profesor la califica en tu hoja.';
$string['markedbyhand'] = 'Calificada a mano';
$string['markedfrompaper'] = 'Calificada en la hoja.';
$string['multihint'] = '{$a}, todas las elegidas';
$string['namefield'] = 'Nombre: ______________________________';
$string['noentries'] = 'Todavía no se han ingresado respuestas en papel.';
$string['noversions'] = 'Todavía no se han creado versiones en papel.';
$string['numberofversions'] = 'Número de versiones';
$string['otherheading'] = 'Otras preguntas';
$string['paper'] = 'Cuestionario en papel';
$string['paperinstructions'] = 'Versión {$a}. Escribe tus respuestas claramente en esta hoja.';
$string['pluginname'] = 'Cuestionario en papel';
$string['print'] = 'Imprimir';
$string['printall'] = 'Imprimir todas las versiones';
$string['printtip'] = 'Usa Imprimir → Guardar como PDF para obtener un archivo. Cada versión empieza en una página nueva.';
$string['printversion'] = 'Imprimir versión {$a}';
$string['privacy:metadata:quiz_paper_entry'] = 'Respuestas de cuestionarios en papel ingresadas en Moodle, una fila por intento creado.';
$string['privacy:metadata:quiz_paper_entry:attemptid'] = 'El intento de cuestionario creado a partir de la hoja.';
$string['privacy:metadata:quiz_paper_entry:enteredby'] = 'El usuario que escribió las respuestas.';
$string['privacy:metadata:quiz_paper_entry:timecreated'] = 'Cuándo se ingresaron las respuestas.';
$string['privacy:metadata:quiz_paper_entry:userid'] = 'El estudiante que hizo el cuestionario en papel.';
$string['privacy:metadata:quiz_paper_entry:versioncode'] = 'La versión de la hoja que tenía el estudiante.';
$string['quizchangedsinceversions'] = 'El cuestionario cambió después de crear estas versiones. Si se agregaron, quitaron o editaron preguntas, crea versiones nuevas antes de imprimir.';
$string['remakeversions'] = 'Crear versiones nuevas';
$string['requireseb'] = 'Safe Exam Browser';
$string['requireseb_help'] = 'Los estudiantes solo pueden ingresar sus respuestas en Safe Exam Browser, con la configuración de Safe Exam Browser de este cuestionario (Configuración del cuestionario → Safe Exam Browser). Los estudiantes abren Safe Exam Browser para el cuestionario como siempre y pulsan "Ingresa tus respuestas en papel" en la página del cuestionario.';
$string['requireseb_label'] = 'Requerir Safe Exam Browser para ingresar respuestas';
$string['requireseb_missing'] = 'Este cuestionario no usa Safe Exam Browser. Actívalo primero en la configuración del cuestionario.';
$string['retypeother'] = 'Vuelve a escribir las respuestas de abajo.';
$string['self'] = 'Estudiante';
$string['showanswers'] = 'Mostrar {$a} respuestas';
$string['student'] = 'Estudiante';
$string['studentalreadyentered'] = 'Ya se ingresaron respuestas en papel para {$a}. Elimina esa entrada en la página Cuestionario en papel para volver a ingresarlas.';
$string['studententry'] = 'Ingreso de respuestas por estudiantes';
$string['studententry_help'] = 'Los estudiantes escriben en Moodle sus propias respuestas de la hoja, una sola vez. Mientras el ingreso esté abierto aparece un botón en la página del cuestionario. Los resultados siguen las opciones de revisión del cuestionario.';
$string['studententry_label'] = 'Permitir que los estudiantes ingresen sus propias respuestas';
$string['submitanswers'] = 'Enviar respuestas';
$string['version'] = 'Versión';
$string['versionlabel'] = 'Versión {$a}';
$string['versions'] = 'Versiones impresas';
$string['versionscount'] = '{$a->count} (A–{$a->last})';
$string['versionscreated'] = 'Versiones creadas.';
$string['versionsmade'] = '{$a->count} versión(es), creadas el {$a->time}. Cada versión fija las preguntas, sus números aleatorios y el orden de las opciones.';
$string['whichversion'] = 'Versión (la letra en la hoja)';
$string['wrongcode'] = 'Ese código no es correcto.';
