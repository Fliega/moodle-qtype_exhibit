# Exhibit question type for Moodle

A question type that shows the material of a case in tabs: texts, tables, PDF files, pictures, sound and film. Learners highlight
passages and take notes, and the questions of the case follow in the quiz.

[![CI](https://github.com/Fliega/moodle-qtype_exhibit/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-qtype_exhibit/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-qtype_exhibit?include_prereleases&label=release)](https://github.com/Fliega/moodle-qtype_exhibit/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [The suite](#the-suite) · [Compatibility](#compatibility) · [Quality](#quality) ·
[Installation](#installation) · [Usage](#usage) · [Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Patient chart on the left, questions about it on the right](docs/screenshots/attempt.png)

## Overview

Case studies need material: a patient chart with laboratory values, a contract of twelve pages, a balance sheet, a drawing. An
exhibit holds it in one place in the question bank. It has no marks of its own. You put it in front of the questions in a quiz,
and any question type can follow it.

Together with the quiz rule [Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case), the exhibit stays on the
left while learners answer on the right. Without the rule, it appears above the questions.

## The suite

| Plugin | What it adds | With this plugin |
| --- | --- | --- |
| **Exhibit** (`qtype_exhibit`) | The material: tabs, highlighter, notes, tools, watermark, tabs that open later | This plugin |
| [Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case) (`quizaccess_case`) | Two panes in the quiz, time limits and locks for pages, evidence in the review, reading report, QTI import | Recommended. It needs this plugin. |

## Features

**Making an exhibit**

- Choose a template or drop files on the page. A PDF file, pictures or a CSV file become tabs by themselves
- Type straight into the text or the table. A table copied from a spreadsheet can be pasted
- See each tab as learners see it with one click, and take back a deletion
- Only the name of the question and the tabs are on the page. Everything else has a default and is under *More options*

![Table of laboratory values in the editor](docs/screenshots/table.png)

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

## Quality

| What | How much (version 1.0.1) |
| --- | --- |
| Unit tests | 46 tests with 212 checks, on Moodle 4.5, 5.0 and 5.3 with PostgreSQL, on 4.5 with MariaDB and on 5.3 with MySQL 8.4 |
| Browser tests | 8 scenarios with 119 steps, on Moodle 4.5 in Chrome and on 5.3 in Firefox |
| Accessibility | Automatic WCAG 2.2 AA checks of the exhibit and of the editor, within the browser tests |
| Security | Content of locked tabs looked for in page source, web service and file addresses; attempts of others; planted scripts; oversized data |
| Trial with a full course | 60 learners and 55 finished attempts with every standard question type, together with the quiz rule |
| Other question types | STACK with JSXGraph, LTI, Sketch and Multistage used next to an exhibit on Moodle 5.3 |
| Failures | Server refuses, does not answer or answers with error 503; a late tab without a connection |
| Appearance | Looked at from 390 to 1920 pixels wide, in light and dark mode and in a language written from right to left |

Not tested: real phones and tablets, a screen reader used by a person, Safari. The figures come from test sites and do not
replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) describes the cases and the test data.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-qtype_exhibit/releases) and upload it under
   *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `question/type/exhibit`
   (`public/question/type/exhibit` in Moodle 5.1 and later).
2. Open *Site administration > Notifications* and complete the installation.
3. Install the [Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case) in the same way.

Three site settings are under *Plugins > Activity modules > Quiz > Case Study & Exhibit Suite*: the watermark, how late tabs are
delivered, and the table of reference ranges. The page *System status* tells you if the quiz rule is missing or switched off.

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

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md), [test plan](docs/TEST_PLAN.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)
- Notes on upgrades: [UPGRADING.md](UPGRADING.md)

## License

Copyright 2026 [Fliega](http://fliega.com). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
