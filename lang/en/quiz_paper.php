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
 * English strings for the Paper quiz report.
 *
 * @package    quiz_paper
 * @copyright  2026 misko92
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allthatapply'] = 'all that apply';
$string['alreadyentered'] = 'Your paper answers for this quiz have been entered.';
$string['answerkey'] = 'Answer key';
$string['answeronpage'] = 'Answer on the question pages.';
$string['answersentered'] = 'Answers entered';
$string['answersheet'] = 'Answer sheet';
$string['answersheetinstructions'] = 'Fill in the circle for each multiple-choice answer. Write your other answers in the boxes; a, b, c… match the labelled blanks on the question pages.';
$string['backtoreport'] = 'Back to Paper quiz';
$string['cannotread'] = 'These answers could not be read: question {$a}. Use the letters shown for each question (for example B, or AC for more than one), and marks between 0 and the maximum.';
$string['confirmdeleteentry'] = 'Delete this paper entry and the quiz attempt it created? The student\'s grade for it is removed. You can then enter their answers again.';
$string['confirmremake'] = 'Make new versions? Papers already printed from the old versions will no longer match. Answers already entered are kept.';
$string['confirmsubmitself'] = 'Submit your answers? You can\'t change them afterwards.';
$string['confirmsubmitteacher'] = 'Save these answers and grade the attempt?';
$string['correctanswer'] = 'Correct answer';
$string['datefield'] = 'Date';
$string['enteranswers'] = 'Enter paper answers';
$string['enteredalready'] = 'already entered (version {$a})';
$string['enteredby'] = 'Entered by';
$string['enterforstudent'] = 'Enter a student\'s answers';
$string['enteringfor'] = 'Entering answers for <strong>{$a->name}</strong>, version <strong>{$a->version}</strong>. Check that the version letter on the paper matches.';
$string['enteringself'] = 'Version <strong>{$a->version}</strong>. Check that this matches the letter at the top of your paper, then copy your answers exactly as they are on the paper.';
$string['enteryouranswers'] = 'Enter your paper answers';
$string['entries'] = 'Entered papers';
$string['entryclosed'] = 'Answer entry for this paper quiz is not open.';
$string['entrycode'] = 'Entry code';
$string['entrycode_help'] = 'If set, students must type this code before entering their answers. Write it on the board during class so answers can\'t be entered from home.';
$string['entrydeleted'] = 'Paper entry deleted.';
$string['entryend'] = 'Entry closes';
$string['entryendbeforestart'] = 'Entry must close after it opens.';
$string['entryopen'] = 'Answer entry for the paper quiz is open.';
$string['entrysaved'] = 'Answers saved and graded for {$a}.';
$string['entrysavedself'] = 'Your answers have been submitted.';
$string['entrystart'] = 'Entry opens';
$string['intro'] = 'Print this quiz on paper, then type the answers in (yourself, or the students do) to make real graded quiz attempts.';
$string['lettersheading'] = 'Multiple choice';
$string['lettershelp'] = 'Type the letter or number of the answer chosen, as printed (A, B, C… or 1, 2, 3…). For "choose all that apply", type each one, for example AC or 1,3. True/false: T or F. Leave blank if not answered.';
$string['makeversions'] = 'Make versions';
$string['makeversionsfirst'] = 'Make versions first.';
$string['manualheading'] = 'Hand-marked questions';
$string['manualhelp'] = 'Mark these on the paper, then type the mark here. Leave blank to mark later (they show as not answered until you give a mark from the attempt review).';
$string['manualnote'] = 'Question {$a}: your teacher marks this from your paper.';
$string['markedbyhand'] = 'Marked by hand';
$string['markedfrompaper'] = 'Marked from the paper.';
$string['multihint'] = '{$a}, every one chosen';
$string['namefield'] = 'Name';
$string['noentries'] = 'No paper answers have been entered yet.';
$string['noversions'] = 'No paper versions have been made yet.';
$string['numberofversions'] = 'Number of versions';
$string['otherheading'] = 'Other questions';
$string['pagefooter'] = 'Page';
$string['pagefooterof'] = 'of';
$string['paper'] = 'Paper quiz';
$string['paperinstructions'] = 'Version {$a}. Write your answers clearly on this paper.';
$string['paperinstructionssheet'] = 'Version {$a}. You may write on the question pages, but put your final answers on the answer sheet.';
$string['periodfield'] = 'Period';
$string['pluginname'] = 'Paper quiz';
$string['pointone'] = '{$a} point';
$string['points'] = '{$a} points';
$string['print'] = 'Print';
$string['printall'] = 'Print all versions';
$string['printtip'] = 'Use Print → Save as PDF for a file. In the print dialog, turn off "Headers and footers" (each page already shows the quiz, version and page number). Each version starts on a new page.';
$string['printversion'] = 'Print version {$a}';
$string['privacy:metadata:preference:sheet'] = 'Whether printed papers include an answer sheet.';
$string['privacy:metadata:preference:work'] = 'Where printed papers leave work space.';
$string['privacy:metadata:quiz_paper_entry'] = 'Paper quiz answers entered into Moodle, one row per quiz attempt created.';
$string['privacy:metadata:quiz_paper_entry:attemptid'] = 'The quiz attempt created from the paper.';
$string['privacy:metadata:quiz_paper_entry:enteredby'] = 'The user who typed the answers in.';
$string['privacy:metadata:quiz_paper_entry:timecreated'] = 'When the answers were entered.';
$string['privacy:metadata:quiz_paper_entry:userid'] = 'The student who took the paper quiz.';
$string['privacy:metadata:quiz_paper_entry:versioncode'] = 'The version of the paper the student had.';
$string['quizchangedsinceversions'] = 'The quiz has been changed since these versions were made. If questions were added, removed or edited, make new versions before printing.';
$string['remakeversions'] = 'Make new versions';
$string['requireseb'] = 'Safe Exam Browser';
$string['requireseb_help'] = 'Students can only enter their answers in Safe Exam Browser, using this quiz\'s own Safe Exam Browser settings (Quiz settings → Safe Exam Browser). Students start Safe Exam Browser for the quiz as usual and press "Enter your paper answers" on the quiz page.';
$string['requireseb_label'] = 'Require Safe Exam Browser for answer entry';
$string['requireseb_missing'] = 'This quiz does not use Safe Exam Browser. Turn it on in the quiz settings first.';
$string['retypeother'] = 'Please type the answers below again.';
$string['self'] = 'Student';
$string['showanswers'] = 'Show {$a} answers';
$string['student'] = 'Student';
$string['studentalreadyentered'] = 'Paper answers have already been entered for {$a}. Delete that entry on the Paper quiz page first to enter them again.';
$string['studententry'] = 'Student answer entry';
$string['studententry_help'] = 'Students type their own answers from their paper into Moodle, once. A button appears on the quiz page while entry is open. Results follow the quiz\'s review options.';
$string['studententry_label'] = 'Let students enter their own answers';
$string['submitanswers'] = 'Submit answers';
$string['unit'] = 'unit';
$string['version'] = 'Version';
$string['versionlabel'] = 'Version {$a}';
$string['versions'] = 'Printed versions';
$string['versionscount'] = '{$a->count} (A–{$a->last})';
$string['versionscreated'] = 'Versions made.';
$string['versionsmade'] = '{$a->count} version(s), made {$a->time}. Each version fixes the questions, their random numbers and the order of choices.';
$string['whichversion'] = 'Version (the letter on the paper)';
$string['workspace'] = 'Work space';
$string['workspace_all'] = 'Under every question';
$string['workspace_calc'] = 'Under calculations';
$string['workspace_none'] = 'None';
$string['writtenheading'] = 'Written answers';
$string['wrongcode'] = 'That code is not right.';
