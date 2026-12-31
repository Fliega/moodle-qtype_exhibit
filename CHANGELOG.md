# Changelog

All changes that matter for users and developers. The format follows [Keep a Changelog](https://keepachangelog.com/).

## 1.0.2

### Changed

- Two unit tests no longer depend on the random numbers of the page

### Fixed

- Titles of tabs such as "Na<135" were cut at the sign
- A learner whose login had ended was sent to the login page when a tab opened, and lost what was not saved. The page now stays and
  says what to do
- "Try again" clicked twice opened a tab twice and could lose its marks
- A passage that did not fit into the notes was cut without a word
- Teachers did not see the pictures and files of an attempt that was still running
- Opening a tab with a wrong question number showed a message for programmers
- The button of the calculator moved the focus to its close button and not to the field
- Editor: *Undo* could bring back more tabs than allowed, and the last one was lost on saving
- Editor: a caption written during an upload was lost
- Editor: the learner view could show the tab that was open before, failed with
  technical messages, and waited for ever for a server that did not answer
- Editor: a table could appear in the tab that was opened after it

## 1.0.1

### Changed

- All templates name the copyright holder and the licence. Nothing changes for users

## 1.0.0

First release, for Moodle 4.5 to 5.3.

### Added

- Exhibits with tabs for texts, tables, PDF files, pictures, sound and film
- Editor with templates, dropped files, tables pasted from a spreadsheet, and a view as learners see it
- Highlighter, striking out and notes, saved with the attempt
- Calculator, reference ranges and reading aloud
- Tabs that open after a time or once a question is answered, kept on the server until then
- Watermark, with switches for the site, the quiz and the exhibit, and copying limited to the notes
- Values that differ between learners
- Status check for the quiz rule, backup and restore, import and export as Moodle XML, Privacy API
