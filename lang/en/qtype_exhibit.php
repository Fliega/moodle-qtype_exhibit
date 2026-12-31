<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English texts.
 *
 * @package    qtype_exhibit
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addcolumn'] = 'Add column';
$string['addedtonotes'] = 'Added to your notes.';
$string['addrow'] = 'Add row';
$string['addtab'] = 'Add tab';
$string['allfiles'] = 'Files';
$string['builderfailed'] = 'The editor could not start. Reload the page. Nothing has been changed.';
$string['calcclear'] = 'Clear';
$string['calcequals'] = 'Equals';
$string['calcinput'] = 'Term to calculate';
$string['calculator'] = 'Calculator';
$string['calcwrong'] = 'This cannot be calculated.';
$string['caption'] = 'Text below the files. It is also read to people who cannot see the picture.';
$string['cell'] = 'Row {$a->row}, column {$a->column}';
$string['checktandem'] = 'Exhibits and Case rule';
$string['checktandem_details'] = 'The Exhibit question type shows the material. The Case quiz rule puts it next to the questions, adds time limits per page and locks pages. Both belong together and need the same major version.';
$string['checktandem_disabled'] = 'The Case quiz rule is switched off. Learners see exhibits above the questions, not next to them, and time limits of pages do not work.';
$string['checktandem_missing'] = 'The Case quiz rule (quizaccess_case) is not installed. Learners will see exhibits above the questions, not next to them, and there are no time limits for pages.';
$string['checktandem_ok'] = 'The question type and the quiz rule fit together.';
$string['checktandem_version'] = 'The Exhibit question type and the Case quiz rule have different major versions. Update both, otherwise the layout may break in a quiz.';
$string['choosefile'] = 'Choose files';
$string['clipboardfence'] = 'Copying';
$string['clipboardfence_label'] = 'Copied passages go only into the notes, not to the clipboard';
$string['close'] = 'Close';
$string['copyoff'] = 'Copying is switched off for this material.';
$string['degrees'] = 'Degrees';
$string['deletecolumn'] = 'Delete column {$a->column}';
$string['deleted'] = 'Deleted:';
$string['deleterow'] = 'Delete row {$a->row}';
$string['deletetab'] = 'Delete tab';
$string['delivery'] = 'Late tabs';
$string['delivery_desc'] = 'Used for new exhibits.';
$string['delivery_help'] = 'Secure: the content of a tab that is not open yet stays on the server. Learners need a connection at the moment it opens.

With the page: the content is sent at the start and only hidden. It opens during an outage too, but a learner with technical knowledge can read it early. Do not use this for content that must stay secret until then.';
$string['delivery_offline'] = 'Send with the page, less secure';
$string['delivery_secure'] = 'Keep on the server until they open';
$string['drophere'] = 'Drop PDF files, pictures, sound, film or CSV files here. A table copied from a spreadsheet can be pasted.';
$string['duplicatetab'] = 'Copy tab';
$string['editview'] = 'Back to editing';
$string['error_noattempt'] = 'This attempt is not open.';
$string['error_notab'] = 'This tab does not exist.';
$string['error_notabs'] = 'The exhibit is still empty. Choose a template or drop a file below.';
$string['error_variants'] = 'Use a number between 1 and 1000.';
$string['error_varlist'] = 'The list of "{$a}" needs values separated by semicolons. Letters, numbers, spaces and simple signs are allowed.';
$string['error_varname'] = '"{$a}" cannot be used as a name. Use small letters, numbers and underscores, beginning with a letter.';
$string['error_varquestion'] = '"{$a}" needs the distance to the question and the name of its wildcard, for example: +1 mass';
$string['error_varrange'] = 'The range of "{$a}" needs two numbers, for example 40..80, and a step that gives at most 10000 values.';
$string['error_vartwice'] = 'The name "{$a}" is used twice.';
$string['exhibit:exportheatmaps'] = 'Export heatmaps of the marked passages';
$string['exhibit:viewwatermark'] = 'See own name and attempt as a watermark on exhibits';
$string['gridhint'] = 'The first row is the head. Paste from a spreadsheet into any cell. Return goes to the next row.';
$string['headcell'] = 'Head of column {$a->column}';
$string['high'] = 'High';
$string['highlight'] = 'Highlight';
$string['highlighter'] = 'Highlighter';
$string['highlighter_label'] = 'Learners can mark and strike out text';
$string['insertvariable'] = 'Insert:';
$string['labranges'] = 'Reference ranges';
$string['labranges_desc'] = 'Table of the "Reference ranges" tool. One line per value, columns separated by a bar. Check the ranges with your laboratory before you use them in an exam.';
$string['learnerview'] = 'Learner view';
$string['loadingpdf'] = 'Opening the file';
$string['locked'] = 'Not open yet';
$string['lockedanswer'] = 'Opens once question {$a} is answered';
$string['lockedtimer'] = 'Opens later';
$string['low'] = 'Low';
$string['mark_g'] = 'Mark green';
$string['mark_r'] = 'Mark red';
$string['mark_x'] = 'Strike out';
$string['mark_y'] = 'Mark yellow';
$string['markhigh'] = 'High';
$string['marklow'] = 'Low';
$string['material'] = 'Material';
$string['minutes'] = 'minutes';
$string['moreoptions'] = 'More options';
$string['moveleft'] = 'Move tab to the front';
$string['moveright'] = 'Move tab to the back';
$string['mynotes'] = 'My notes';
$string['nofile'] = 'There is no file in this tab.';
$string['nomedia'] = 'No files yet. Choose pictures, sound or film, or drop them here.';
$string['nopdf'] = 'No file yet. Choose a PDF file or drop it here.';
$string['notabs'] = 'This exhibit is empty.';
$string['notes'] = 'Notes';
$string['notesfull'] = 'Your notes are full. The passage was not added.';
$string['nouploads'] = 'Uploading files is switched off on this site. Ask the administrator to enable the "Upload a file" repository.';
$string['novoice'] = 'This device has no voice of its own to read the text.';
$string['openfailed'] = 'The tab could not be opened. Check the connection.';
$string['pageof'] = 'Page {$a->page} of {$a->pages}';
$string['pdffailed'] = 'The file could not be shown. Reload the page.';
$string['pluginname'] = 'Exhibit';
$string['pluginname_help'] = 'An exhibit shows learners the material of a case in tabs: texts, tables, PDF files, pictures, sound and film. It has no marks. The questions of the case follow it in the quiz.';
$string['pluginname_link'] = 'question/type/exhibit';
$string['pluginnameadding'] = 'Adding an exhibit';
$string['pluginnameediting'] = 'Editing an exhibit';
$string['pluginnamesummary'] = 'Material for a case or a set of questions, in tabs: texts, tables, PDF files, pictures, sound and film. Without marks. With the Case quiz rule it stays next to the questions.';
$string['previewfailed'] = 'The learner view could not be loaded. Check the connection and try again. Your changes are still here.';
$string['privacy:metadata:core_question'] = 'Marks, notes, the last tab and reading times are saved with the answers of a quiz attempt.';
$string['privacy:metadata:preference'] = 'Last choice in the form for new exhibits.';
$string['questionsafter'] = 'question after this exhibit (1 is the next one)';
$string['radians'] = 'Radians';
$string['ranges'] = 'Reference ranges';
$string['readaloud'] = 'Read aloud';
$string['removefile'] = 'Remove';
$string['removemark'] = 'Remove mark';
$string['replacefile'] = 'Replace file';
$string['saveandopen'] = 'Save my answer and open';
$string['scratchpad'] = 'Notes';
$string['scratchpad_label'] = 'Learners can write notes next to the material';
$string['seen'] = 'Seen';
$string['selectfirst'] = 'Select some text first. With the keyboard, F7 switches a text cursor on in most browsers.';
$string['sessionended'] = 'You are logged out. Copy what you have written since the last save, then reload the page and log in again.';
$string['starter_blank'] = 'Empty';
$string['starter_blank_about'] = 'One text tab to begin with';
$string['starter_clinical'] = 'Patient case';
$string['starter_clinical_about'] = 'Chart, vital signs, laboratory, imaging';
$string['starter_data'] = 'Data report';
$string['starter_data_about'] = 'Report and table of figures';
$string['starter_document'] = 'Contract or long text';
$string['starter_document_about'] = 'PDF file and background';
$string['starter_grid_figures'] = 'Year | Revenue | Costs | Result
2024
2025
2026';
$string['starter_grid_lab'] = 'Test | Result | Unit | Reference range
Sodium | | mmol/L | 135-145
Potassium | | mmol/L | 3.5-5.0
Creatinine | | mg/dL | 0.6-1.2';
$string['starter_grid_materials'] = 'Part | Material | Quantity | Note
1
2';
$string['starter_grid_vitals'] = 'Time | Heart rate | Blood pressure | Temperature | Oxygen saturation
08:00
12:00';
$string['starter_h_complaint'] = 'Chief complaint';
$string['starter_h_conditions'] = 'Conditions';
$string['starter_h_examination'] = 'Examination';
$string['starter_h_facts'] = 'Facts';
$string['starter_h_history'] = 'History';
$string['starter_h_medication'] = 'Medication';
$string['starter_h_method'] = 'Method';
$string['starter_h_question'] = 'Matter to decide';
$string['starter_h_requirements'] = 'Requirements';
$string['starter_h_summary'] = 'Summary';
$string['starter_t_background'] = 'Background';
$string['starter_t_chart'] = 'Patient chart';
$string['starter_t_document'] = 'Document';
$string['starter_t_drawing'] = 'Drawing';
$string['starter_t_figures'] = 'Figures';
$string['starter_t_firsttab'] = 'Text';
$string['starter_t_imaging'] = 'Imaging';
$string['starter_t_lab'] = 'Laboratory';
$string['starter_t_materials'] = 'Materials';
$string['starter_t_report'] = 'Report';
$string['starter_t_specification'] = 'Specification';
$string['starter_t_vitals'] = 'Vital signs';
$string['starter_technical'] = 'Technical case';
$string['starter_technical_about'] = 'Drawing, materials, specification';
$string['starttitle'] = 'What do you want to show?';
$string['summarynotes'] = 'Notes: {$a}';
$string['tabname'] = 'Name of the tab';
$string['tabnumber'] = 'Tab {$a}';
$string['tabopen'] = '"{$a}" is open now.';
$string['tabopens'] = 'This tab opens';
$string['tabs'] = 'Tabs of the exhibit';
$string['tabtext'] = 'Text of the tab';
$string['tonotes'] = 'Copy to notes';
$string['tool_calculator'] = 'Calculator';
$string['tool_ranges'] = 'Reference ranges';
$string['tool_tts'] = 'Read aloud';
$string['toolarge'] = 'The file is too large. The limit is {$a} MB.';
$string['tools'] = 'Tools';
$string['toomanymarks'] = 'There are too many marks. Remove some first.';
$string['toomanytabs'] = 'No more tabs can be added.';
$string['tryagain'] = 'Try again';
$string['type_datagrid'] = 'Table';
$string['type_html'] = 'Text';
$string['type_media'] = 'Pictures, sound, film';
$string['type_pdf'] = 'PDF file';
$string['undo'] = 'Undo';
$string['unlock_answered'] = 'once a question is answered:';
$string['unlock_immediate'] = 'at once';
$string['unlock_timer'] = 'after a time:';
$string['unlockanswerhint'] = 'Any saved answer opens the tab, and learners can still change that answer. If they must not, put the question on a page that closes when they leave it.';
$string['unlockhint'] = 'Tell learners what opens it';
$string['unlockvalue'] = 'How many';
$string['untitled'] = 'No name yet';
$string['uploadfailed'] = 'The upload failed. Check the connection and try again.';
$string['uploading'] = 'Uploading';
$string['varadd'] = 'Add variable';
$string['varhint_list'] = '62 years; 71 years; 54 years';
$string['varhint_question'] = '+1 mass';
$string['varhint_range'] = '40..80';
$string['variables'] = 'Variables';
$string['variables_help'] = 'Write a name in double braces, for example {{age}}, into a text, a table or a formula. Each learner gets own values.

Range: 40..80 and a step.

List: 62 years; 71 years; 54 years.

From a question: takes the value of a wildcard of a calculated question. +1 mass is the wildcard "mass" of the next question.';
$string['variables_intro'] = 'Values that differ from learner to learner.';
$string['variantgroup'] = 'Group for the same values';
$string['variantgroup_help'] = 'Exhibits and questions with the same group get the same number of a variant within one attempt. For STACK, enter the same text as the seed group of the question.';
$string['variants'] = 'Number of variants';
$string['variants_help'] = 'How many different sets of values there are. The setting has no effect without variables.';
$string['varkind'] = 'Kind';
$string['varkind_list'] = 'List';
$string['varkind_question'] = 'From a question';
$string['varkind_range'] = 'Range';
$string['varname'] = 'Name';
$string['varremove'] = 'Remove variable';
$string['varstep'] = 'Step';
$string['varvalue'] = 'Values';
$string['watermark'] = 'Watermark';
$string['watermark_desc'] = 'Show the name of the learner, the attempt, the network address and the time across exhibits. Teachers can still turn it off for a quiz or a single exhibit. If you turn it off here, no exhibit on this site shows it. It makes a photo of the screen traceable, but it is not part of the files: somebody who opens the address of a PDF file or picture gets it without the watermark.';
$string['watermark_label'] = 'Show name, attempt, address and time across the material';
$string['watermark_off'] = 'Show name, attempt, address and time across the material (turned off for the whole site at the moment)';
$string['wmattempt'] = 'Attempt {$a}';
$string['wrongfile'] = 'This kind of file cannot be shown. Use PDF, pictures, sound, film or CSV.';
$string['zoomin'] = 'Larger';
$string['zoomout'] = 'Smaller';
