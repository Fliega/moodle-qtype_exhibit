# Exhibit: reference

## Features

**Making an exhibit**

- Choose a template or drop files on the page. A PDF file, pictures or a CSV file become tabs by themselves
- Type straight into the text or the table. A table copied from a spreadsheet can be pasted
- See each tab as learners see it with one click, and take back a deletion
- Only the name of the question and the tabs are on the page. Everything else has a default and is under *More options*

![Table of laboratory values in the editor](screenshots/table.png)

**For learners**

- Highlighter in three colours, striking out, and a note pad. Both are saved with the attempt, also by autosave
- Calculator, reference ranges and reading aloud, if the teacher offers them
- PDF files open inside of the page, with selectable text and without a viewer of the browser
- On a phone, exhibit and questions take turns

**For exams**

- Tabs that open after a time, or once a question is answered. Until then their content stays on the server
- Watermark with name, attempt, network address and time. It can be switched off for the site, for a quiz and for one exhibit
- Copying can be limited to the note pad
- Values that differ between learners, from a range, a list, or the wildcards of a calculated question. STACK questions with
  the same seed group get the same variant number

## Compatibility

| | |
| --- | --- |
| Component | `qtype_exhibit` |
| Install path | `question/type/exhibit` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL, MariaDB and MySQL 8.4 (tested) |
| Release | 1.0.1 (stable) |
| Dependencies | None. The quiz rule `quizaccess_case` is recommended |

## Usage

1. In a quiz, choose *Add > a new question > Exhibit*.
2. Choose a template, or drop your files on the page. Fill the tabs and save.
3. Add the questions of the case on the same page of the quiz.
4. Open the preview of the quiz to see it as a learner.

To link from a question into the exhibit, write a link to `#exhibit-3` for the third tab, or `#exhibit-3-sodium` for the table
row that begins with "Sodium".

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `qtype/exhibit:viewwatermark` | Student, teacher, editing teacher, manager | Exhibits carry a watermark with the name of this person |
| `qtype/exhibit:exportheatmaps` | Teacher, editing teacher, manager | Export what learners have marked |

Who may create exhibits is decided by the capabilities of the question bank.

## Security and privacy

- With *Keep on the server until they open*, the default, a locked tab is not in the page. Its files cannot be opened either.
  With *Send with the page*, a learner who reads the page source can find it. Use this only where the connection may fail.
- The titles of locked tabs are visible. Choose titles that give nothing away.
- "Once a question is answered" means any saved answer, and learners can still change it. If they must not, let the page close
  with the quiz rule.
- The watermark and the limit on copying make leaks harder and easier to trace. They do not prevent them: nobody can stop a
  photo of the screen, and somebody with technical knowledge can remove a watermark in their own browser. A PDF file opened by
  its address has no watermark.
- Highlights, notes and reading times are saved with the answers of the attempt and are exported and deleted with them by the
  Privacy API. Reading times never change a grade.
- Nothing is loaded from other servers. PDF.js is part of the plugin.

## Known limitations

- Up to 12 tabs for each exhibit, 500 marks and 20000 characters of notes for each learner.
- Without the quiz rule, waiting times begin with the attempt on Moodle 4.5, not when the exhibit is first seen.
- Marks in pictures are not possible, only in text, tables and PDF files that contain text.
- Reading aloud uses the voice of the device. Some browsers, among them Safe Exam Browser, may have none.
