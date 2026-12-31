# Listing for the Moodle Marketplace

## Name

Exhibit: case study question type

## Short summary

Case study question type for Moodle quizzes: show a patient chart, contract, lab table, PDF, picture or film in tabs, with highlighter, notes, timed tabs and watermark. The questions of any type follow it. For Moodle 4.5 to 5.3.

## Description

Question 4 of the exam says "see the table in question 1". The history of the patient, the laboratory values and the X-ray are all up there, in one long text. Moodle has a description for material that belongs to several questions, but that is one long text too, and everything in it is visible from the start.

Exhibit puts such material into tabs, and a tab can open later. It is a question type for the Moodle quiz without marks: it only shows things, and your normal questions come after it. Use multiple choice, essay, calculated, drag and drop, or whatever else you have.

**The patient, in four tabs**

Choose the template "Patient case". It has tabs for chart, vital signs, laboratory and imaging. Type the history, paste the laboratory values from a spreadsheet, and mark the sodium of 121 as low. Drop the X-ray on the last tab.

Set this last tab to open once question 2 is answered. So students first decide which examination they want, and then see the picture. Until then the picture stays on the server, and nobody finds it in the source of the page. The title of the tab is visible, though. Call it "Imaging", not "Fracture".

One more thing about this: a saved answer opens the tab, and the student can still change it. If that must not happen, the second plugin described below can close the page.

**Not only for medicine**

A law exam shows a contract as a PDF file. In accounting it is a balance sheet, in history two letters that contradict each other. For engineering, the load and the length can be different for each student. There are templates for contracts, data reports and technical cases as well.

**Pens, notes and a calculator**

They highlight in three colours, strike out what does not matter, and write notes. This works in texts, tables and PDF files, but not in pictures, and not in scanned pages. Everything is saved with the attempt. A calculator, a table of reference ranges and reading aloud are there if you allow them. Check the reference ranges against those of your own laboratory first.

**Does the watermark stop photos?**

No. It puts the name, the attempt, the network address and the time across the material, so you can see from whose screen a photo came. A student who knows browsers well can remove it. You can switch it off for one exhibit, a quiz or the whole site.

**Side by side needs a second plugin**

Exhibit works without any other plugin. The material then stands above the questions, and students scroll. If you want it beside them, also install the quiz rule quizaccess_case, Case Study Workspace. It adds time limits for single pages and shows afterwards what was read. It is optional but I recommend it for longer cases. Exhibit comes first, because the other one needs it.

**On your site**

Install the ZIP, open a quiz and add a new question of the type Exhibit. Put the questions of the case on the same page. An exhibit has up to 12 tabs. Whoever may write questions can make one. Under Site administration > Plugins > Question types > Exhibit there are three settings: watermark, late tabs and reference ranges.

I have tried it in a course with 60 students, in Chrome and Firefox. Safari, real phones and tablets, and a person using a screen reader are still missing.

**Where highlights and notes end up**

They are stored with the answers of the quiz attempt, together with reading times. Moodle exports and deletes them along with it. The plugin loads nothing from other servers; even the PDF viewer is included.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. Exhibit, a Moodle question type. A case folder with the tabs patient chart, vital signs, laboratory and imaging. The low sodium value is highlighted, a note asks about a new tablet, and the imaging tab opens after question 2.
2. A case in a Moodle quiz: the patient chart with tabs stays on the left while the questions are answered on the right.
3. The start of a new exhibit: a patient case, a contract, a data report, a technical case or an empty one, or simply drop files here.
4. The editor with a table of laboratory values. Each tab can be filled by typing or pasting, and a low value is marked.
5. The same case on a phone, with two buttons to change between the exhibit and the questions.

## Tags

case study, question type, exhibit, quiz, split screen, nursing, exam, PDF

## Links

- Source code: https://github.com/Fliega/moodle-qtype_exhibit
- Documentation: https://github.com/Fliega/moodle-qtype_exhibit#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_exhibit/issues
