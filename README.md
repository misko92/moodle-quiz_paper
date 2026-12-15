# Paper quiz (quiz_paper)

A quiz report for Moodle 5.3 that lets you give a quiz on paper and still have it graded in Moodle.

1. **Print versions.** Make up to 10 versions (A, B, C…). Each version fixes which question every
   random slot drew, the random numbers in calculated/Formulas questions, and the order of choices.
   Print the sheets (Print → Save as PDF) and the answer key. Printed papers have:
   - a header with the course, quiz name, a large version letter and Name / Date / Period lines,
     and a footer with the quiz, version and page number on every page;
   - a compact layout: numbered questions, short choices side by side, drop-down menus printed as
     a blank with their choices listed, and fill-in blanks labelled a, b, c… when there is more than one;
   - optional work space under calculation questions (or under every question), sized by the mark;
   - an optional answer sheet per version: bubbles for multiple choice and boxes for written answers,
     in the same order as the answer entry form.
2. **Enter the answers.** A teacher picks a student and their version and types the answers in: a
   letter (or number) per multiple-choice question, the question's own answer boxes for everything
   else, and a mark for hand-marked questions (essay, drawing). Saving creates a real quiz attempt
   with the same questions and numbers as the paper, graded by the quiz as usual. It shows up in the
   gradebook, the quiz reports and the statistics.
3. **Or let students enter their own answers**, once each, during an entry window, optionally with
   an entry code and only in Safe Exam Browser (using the quiz's own SEB settings). A button appears
   on the quiz page while entry is open. Teachers can compare entries against the papers on the
   report page and delete an entry to re-enter it.

Find it under the quiz's **Results → Paper quiz**.

## Notes

- Make new versions after changing the quiz's questions (the report warns when the quiz has changed).
- To stop students starting an online attempt, close the quiz itself; the paper entry window is separate.
- If the quiz uses an uploaded SEB config with a URL filter, allow `/mod/quiz/report/paper/enter.php`.
- Versions are not included in course backups.
- In the browser's print dialog, turn off "Headers and footers"; the pages have their own.

## Licence

GNU GPL v3 or later.
