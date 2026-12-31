<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Exhibit, a Moodle question type. A case folder with the tabs patient chart, vital signs, laboratory and imaging. The low sodium value is highlighted, a note asks about a new tablet, and the imaging tab opens after question 2."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_exhibit/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="https://github.com/Fliega/moodle-quizaccess_case"><img src="docs/images/button-case.svg" width="212" alt="Case Study Workspace"></a>
</p>

Put the chart, the contract or the balance sheet into the quiz, and ask about it with the questions you already have. An
exhibit holds texts, tables, PDF files, pictures, sound and film in tabs. It has no marks of its own.

![A quiz with the patient chart on the left and the questions on the right](docs/screenshots/attempt.png)

> [!NOTE]
> The view above, side by side, needs a second plugin, [Case Study Workspace](https://github.com/Fliega/moodle-quizaccess_case).
> With Exhibit alone, the material stands above the questions.

**You make one** by choosing a template or dropping files on the page. A PDF file, a picture or a CSV file becomes a tab, and
a table copied from a spreadsheet can be pasted. **Learners work on it** with three highlighter colours, strike-out and a note
pad, saved with the attempt. You decide whether they also get a calculator, reference ranges and reading aloud.

<details>
<summary><b>Can they peek into a tab that is still closed?</b> Not with the default setting.</summary>

<br>

A tab can open after some minutes, or once a question is answered. Until then its content and its files stay on the server.
The other setting sends everything with the page, for rooms where the connection may fail. A learner who reads the page source
can then find it.

The titles of closed tabs are always visible, so choose titles that give nothing away. "Answered" means any saved answer,
which can still be changed. If it must not, let the page close with Case Study Workspace.

</details>

<details>
<summary><b>Does the watermark stop a photo of the screen?</b> No. It shows whose screen it was.</summary>

<br>

It carries name, attempt, network address and time, and you can switch it off. Somebody with technical knowledge can remove it
in their own browser, and a PDF file opened by its address has none. Copying can be limited to the note pad, with the same
restriction: it makes leaks harder, not impossible.

</details>

<details>
<summary><b>Different numbers for each learner</b>, also together with STACK</summary>

<br>

Values in an exhibit can come from a range, a list, or the wildcards of a calculated question. STACK questions with the same
seed group get the same variant number.

</details>

<details>
<summary><b>Where it ends</b>: 12 tabs, no marks inside of pictures</summary>

<br>

Text, tables and PDF files that contain text can be highlighted, pictures cannot. Each learner has up to 500 marks and 20,000
characters of notes. Reading aloud uses the voice of the device, and some browsers, among them Safe Exam Browser, may have none.

</details>

## Quality

<details>
<summary>74 unit tests, and a trial course with 60 learners. Not tried on real phones or on Safari.</summary>

<br>

| What | How much (version 1.0.2; the rows marked * were measured with 1.0.1) |
|---|---|
| Unit tests | 74 tests with 286 checks: Moodle 4.5 and 5.3, each with PostgreSQL and MariaDB |
| Browser tests | 11 scenarios with 177 steps in Chrome, on 4.5 and 5.3 |
| JavaScript tests | 145 tests, also with a server that refuses, hangs or has ended the login |
| Accessibility | automatic WCAG 2.2 AA checks of the exhibit and the editor |
| Trial course * | 60 learners, 55 finished attempts, every standard question type, together with Case Study Workspace |
| Closed tabs * | looked for in page source, web service and file addresses |
| Other plugins * | STACK with JSXGraph, LTI, Sketch and Multistage next to an exhibit on 5.3 |
| Failures * | server refusing, silent or answering 503; a late tab without a connection |

Not tested: this version in Firefox (1.0.1 was), real phones and tablets, a screen reader used by a person, Safari. Try it on your own site; the
[test plan](docs/TEST_PLAN.md) has the cases and the data.

</details>

**Install** on Moodle 4.5 to 5.3: upload the ZIP under *Site administration > Plugins > Install plugins*, then do the same with
Case Study Workspace. Or copy it to `question/type/exhibit`, from Moodle 5.1 `public/question/type/exhibit`.

---

[Reference](docs/reference.md) | [Upgrades](UPGRADING.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | [GPL v3 or later](LICENSE), by [Fliega](http://fliega.com), no warranty
