# Listing for the Moodle plugins directory

## Name

Exhibit

## Short summary

Case study question type for Moodle quizzes: show patient charts, lab tables, PDF files, images and film in tabs, with highlighter, notes, calculator, timed reveals and watermark. Any question type can follow.

## Description

Exhibit is a question type for case studies and source-based exams in the Moodle quiz. It holds the material of a case in tabs, and the questions follow it. It has no marks of its own, so it works with multiple choice, essay, calculated, drag and drop, and every other question type.

### What you can show

- Texts written in the Moodle editor, with formulas
- Tables such as laboratory values or a balance sheet, with marks for high and low values
- PDF files, shown inside of the page
- Pictures with zoom, sound and film

### Making an exhibit takes a few clicks

Choose a template (patient case, contract, data report, technical case) or drop your files on the page: each PDF file, picture or CSV file becomes a tab. A table copied from a spreadsheet can be pasted. You type straight into the exhibit and can look at it as a learner at any time.

### What learners can do

- Highlight in three colours and strike out text, also in PDF files with text
- Take notes next to the material
- Use a calculator, reference ranges and reading aloud, if you offer them

Highlights and notes are saved with the attempt, also by the autosave of the quiz.

### For exams

- Tabs that open after some minutes, or once a question is answered. Until then their content stays on the server
- Watermark with name, attempt, network address and time. It can be switched off for the site, a quiz or one exhibit
- Copying can be limited to the notes
- Different values for each learner

### Examples

- Nursing and medicine: chart, vital signs, laboratory and imaging, with results that appear after the first decision
- Law: a contract of several pages with questions about its clauses
- Engineering: drawing, materials and loads that differ for each learner
- History and languages: several sources side by side

### Suite

- Exhibit (qtype_exhibit): the material. This plugin.
- Case Study Workspace (quizaccess_case): shows exhibits next to the questions, with time limits and locks for pages, evidence in the review, a reading report and QTI import. Optional, recommended. https://github.com/Fliega/moodle-quizaccess_case

Without the second plugin, exhibits appear above the questions.

### Quick start

1. Install Exhibit, then Case Study Workspace.
2. In a quiz, add a new question of the type Exhibit and choose a template.
3. Add the questions of the case on the same page.

### Permissions

Whoever may add questions can make exhibits. Two capabilities decide who gets a watermark and who may export what was marked.

### Privacy and GDPR

Highlights, notes and reading times are stored with the answers of the quiz attempt, and are exported and deleted with them through the Moodle Privacy API. The plugin loads nothing from other servers.

### Accessibility

All functions can be used with the keyboard, except that selecting text for a highlight needs the text cursor of the browser (F7). The pages pass the automatic checks for WCAG 2.2 AA. An audit by a person has not been done yet.

### Limits

- A watermark deters from taking photos of the screen, it cannot prevent them.
- Up to 12 tabs for each exhibit.
- The titles of tabs that open later are visible.

## Tags

case study, question type, exhibit, quiz, split screen, nursing, exam, PDF

## Links

- Source code: https://github.com/Fliega/moodle-qtype_exhibit
- Documentation: https://github.com/Fliega/moodle-qtype_exhibit#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_exhibit/issues
