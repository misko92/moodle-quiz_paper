# Paper quiz (quiz_paper)

A quiz report for Moodle 5.3 that lets you give a quiz on paper and still have it graded in Moodle.

1. **Print versions.** Make up to 10 versions (A, B, C…). Each version fixes which question every
   random slot drew, the random numbers in calculated/Formulas questions, and the order of choices.
   Print the sheets (Print → Save as PDF) and the answer key.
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

## Licence

GNU GPL v3 or later.
