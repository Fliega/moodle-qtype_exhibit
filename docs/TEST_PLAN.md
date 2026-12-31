# Test plan

Tester: ______  Date: ______  Plugin version: ______  Moodle: ______  PHP: ______  Database: ______  Browser: ______

Copy this file before you tick anything. The numbers of the cases stay the same; new cases get new numbers.

## Setup

- A test site with Moodle 4.5 to 5.3 on PostgreSQL, MariaDB or MySQL. Never use a production site: the script below creates accounts.
- Both plugins of the suite: [Exhibit](https://github.com/Fliega/moodle-qtype_exhibit) and
  [Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case).
- *Site administration > Development > Debugging*: level DEVELOPER, messages displayed.
- Two browsers or a private window, to be teacher and learner at the same time.

The Case Study Workspace has a script that creates a course with learners, quizzes and finished attempts:

```bash
php mod/quiz/accessrule/case/tests/fixtures/real_course.php --learners=60 --password='choose one'
```

In Moodle 5.1 and later the path starts with `public/`. The script is only in the repository, not in the ZIP file of a release. It
prints the addresses. Each run creates another course: CASE1, CASE2 and so on.

## Test data

`N` stands for the number of the course, for example `case1teacher` in the course CASE1.

| What | Details |
| --- | --- |
| "Case exam" | 17 questions on three pages: exhibit "Mrs Adeyemi, 71" with 4 questions, exhibit "Lease agreement" with 2, and 9 questions of other types. Separate groups, 55 finished attempts |
| "Timed case exam" | The same questions. Page 1 has 2 minutes, page 2 closes when it is left, page 3 keeps the lease agreement |
| "Case exam <page by page>" | The same questions, sequential navigation |
| `caseNteacher`, `caseNtutor` | Teacher who edits; teacher who does not edit and is member of one group |
| `caseNlearner1` to `caseNlearner60` | Learners. 56 to 60 have no attempt yet |

Names and titles contain `<b>`, `&`, an apostrophe, Chinese and Arabic letters on purpose. They have to appear as written.

In "Mrs Adeyemi, 71" the laboratory opens after some time and the imaging once question 1 is answered.

## Automatic tests

| Kind | Command | Covers |
| --- | --- | --- |
| Unit | `vendor/bin/phpunit --testsuite qtype_exhibit_testsuite` | saving, late tabs, files, rights, backup, import and export, personal data |
| Browser | `php admin/tool/behat/cli/run.php --tags=@qtype_exhibit` | journeys of teachers and learners, accessibility |
| JavaScript | `node --test 'tests/js/*.test.mjs'` | builder, tables, tabs that open later, marks, notes, calculator, reading times, each with a server that fails |

The first two run from the Moodle root, the third in the folder of the plugin. It needs Node 22.15 or newer and no Moodle site. One
test alone:

```bash
vendor/bin/phpunit --testsuite qtype_exhibit_testsuite --filter test_locked
node --test tests/js/late_tabs.test.mjs
```

All tests pass without skipped tests. On Moodle 5.x, PHPUnit reports deprecations about annotations in comments. Moodle 4.5
still needs these annotations. Style checks run with `moodle-plugin-ci`, as in `.github/workflows/ci.yml`.

## Short round (about 15 minutes)

- [ ] TP-01 Question bank, *Create a new question > Exhibit*. Only the name, the templates and the field for files are to see.
- [ ] TP-02 Choose *Patient case*, enter a name, write a sentence into *Patient chart*, save. *Automatic: builder.feature*
- [ ] TP-03 Open it again. The sentence, the tabs and their order are the same.
- [ ] TP-04 Drop a PDF file and two pictures on the page. Two new tabs appear, one for the PDF and one for the pictures.
- [ ] TP-05 Copy a table of three columns from a spreadsheet and paste it into the first cell of a table tab.
- [ ] TP-06 *Learner view* shows the tab as in a quiz, *Back to editing* returns.
- [ ] TP-07 Delete a tab, choose *Undo*. The tab is back with its content. *Automatic: builder.feature*
- [ ] TP-08 As a learner in "Case exam", mark "two days of confusion" yellow, write a note, reload. Both are still there.
- [ ] TP-09 The tab *Imaging* is locked and says which question opens it. Answer question 1 and choose *Save my answer and open*.
- [ ] TP-10 Calculator: `2*119+94/18` gives 243.22 and some more digits; `2+` gives a message.
- [ ] TP-11 The watermark shows name, attempt, address and time.
- [ ] TP-12 Finish the attempt. The review shows all tabs, marks and notes, and no mark for the exhibit.

## Editor

- [ ] TP-20 Save without a tab: a message at the tabs, nothing is lost.
- [ ] TP-21 Mark a value as *High*, and look at the learner view: the word "High" stands beside the value, not only a colour.
- [ ] TP-22 Drop a `.exe` or `.docx` file: refused with the list of kinds that work.
- [ ] TP-23 Drop a file larger than the limit of the site: message with the limit.
- [ ] TP-24 Move a tab with the arrows and only with the keyboard. The focus stays on the button.
- [ ] TP-25 *More options > Variables*: add `age` with the range `60..80` and write `{{age}}` into a text. Two learners get different
      numbers, and the same learner keeps the number after a reload. *Automatic: variables_test*
- [ ] TP-26 Variable *From a question* with `+1 mass` in front of a calculated question with the wildcard `mass`: both show the same
      value.
- [ ] TP-27 Edit an exhibit that is used in a quiz, on a phone or 390 pixels wide. All buttons can be reached.
- [ ] TP-28 Export the category as Moodle XML and import it into another course. Files, tabs and settings are the same.
      *Automatic: questiontype_test*
- [ ] TP-29 Copy a tab, change the copy: the first tab does not change.
- [ ] TP-30 Name a tab `Na<135 & p<0.05`. Editor, quiz, review and reading report show all of it. *Automatic: questiontype_test,
      builder.feature*
- [ ] TP-31 Fill the last free tab, delete one tab, add another, choose *Undo*. The limit is named, and no tab is lost on saving.
      *Automatic: builder.test.mjs*
- [ ] TP-32 Drop a large picture on a tab with pictures and write the caption while it is sent. The caption stays.
      *Automatic: builder.test.mjs*
- [ ] TP-33 End the session in a second window, then choose *Learner view*. A message says so, the text in the editor stays, and
      nothing opens the login page. *Automatic: builder.test.mjs*

## Learners

- [ ] TP-40 Select text and choose *Copy to notes*. The passage is in the notes.
- [ ] TP-41 Strike out a passage, then remove the mark.
- [ ] TP-42 PDF file: pages, larger, smaller, marks in the text. Leave the page and come back: the marks are there.
- [ ] TP-43 Write a long note and go to the next page at once. The end of the note is saved.
- [ ] TP-44 *Read aloud* reads the tab and stops at the second click. Without a voice, a message appears.
- [ ] TP-45 Reference ranges opens in a window that can be moved and closed with Escape.
- [ ] TP-46 Only the keyboard: tabs with the arrow keys, tools with Tab and Return.
- [ ] TP-47 Limit copying to the notes. Ctrl+C in the exhibit shows a message, and the clipboard is unchanged.
- [ ] TP-48 Fill the notes up to their limit and copy a passage to them. A message says that it does not fit; nothing is cut.
      *Automatic: reading.test.mjs*
- [ ] TP-49 Open the attempt in two windows, write a note in one and mark a passage in the other. The window saved last counts for its
      own fields. *Automatic: attempt_test*

## Tabs that open later

- [ ] TP-60 Tab after 1 minute: it opens by itself, with a message for screen readers. A reload does not start the minute again.
- [ ] TP-61 Before it opens, look for a word of the tab in the page source: not there. *Automatic: attempt_test*
- [ ] TP-62 Copy the address of a file from an open attempt and open it in an attempt where the tab is locked: not found.
      *Automatic: attempt_test*
- [ ] TP-63 Call the web service `qtype_exhibit_open_tab` for a locked tab: only the seconds to wait. For the attempt of somebody
      else: refused. *Automatic: attempt_test*
- [ ] TP-64 *Tell learners what opens it* off: neither page nor service name the question or the exact time.
- [ ] TP-65 Disconnect the network when the tab opens. A message with *Try again* appears; after connecting, the button works.
- [ ] TP-66 *Send with the page*: the tab opens without a connection.
- [ ] TP-67 Preview in the question bank: a tab that waits for another question is open.
- [ ] TP-68 End the session in a second window and wait until a tab opens. The page stays with everything that was written, and a
      message says what to do. *Automatic: attempt.feature*
- [ ] TP-69 Block the network, wait for the tab, connect, click *Try again* twice quickly. The tab opens once, with its marks.
      *Automatic: late_tabs.test.mjs*

## Watermark

- [ ] TP-70 Off for the site: no watermark anywhere, and the settings of quiz and exhibit say so. *Automatic: attempt.feature*
- [ ] TP-71 Off for one quiz: other quizzes keep it.
- [ ] TP-72 Off for one exhibit: the other exhibit of the same quiz keeps it.
- [ ] TP-73 Review by a teacher: the watermark has the name of the teacher.
- [ ] TP-74 Remove the watermark with the developer tools: it comes back.

## Status and rights

- [ ] TP-80 Switch the quiz rule off. *Reports > System status* shows a warning, and the exhibit appears above the questions.
- [ ] TP-81 A teacher without the right to add questions cannot use the preview service of the editor.
- [ ] TP-82 Data request for a learner: notes and marks are in the attempt.
- [ ] TP-83 As teacher, open the running attempt of a learner. Pictures and PDF files of its tabs are to see.
      *Automatic: attempt_test*
- [ ] TP-84 Open the address of a picture without login, as a learner without an attempt, and with the number of another quiz: not
      found or login. *Automatic: attempt_test*
- [ ] TP-85 Take the learner out of the course during the attempt. A late tab does not open any more. *Automatic: attempt_test*

## Appearance

- [ ] TP-90 Editor and exhibit at 390, 768, 1366 and 1920 pixels: nothing cut off or overlapping.
- [ ] TP-91 The same in dark mode (Moodle 5.3).
- [ ] TP-92 The same in Arabic or Hebrew. The watermark is spread over the exhibit.

## Real test

The trial with a full course belongs to both plugins. It is described in the
[test plan of the Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case/blob/main/docs/TEST_PLAN.md#real-test).

## Tracing a bug

- Browser console and network tab first. The service `qtype_exhibit_open_tab` answers with a text even when it refuses.
- *Reports > System status*: "Exhibits and Case rule".
- Tables `qtype_exhibit_options` and `qtype_exhibit_tabs` hold the exhibit. What a learner did is in `question_attempt_step_data`
  under the names `highlights`, `scratchpad`, `activetab`, `unlocked` and `dwell`.
- Notes that disappear: look for a step with the state `todo` or `complete` and for autosave requests that failed.
- A tab that does not open: "once a question is answered" needs an answer that was saved, an autosave is not enough.
- A PDF file that stays empty: open its address in a new tab. A file without text cannot be marked.

A bug report needs the versions of both plugins, Moodle, PHP and database, the browser, the role, the steps, and what you expected.
