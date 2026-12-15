@mod @mod_quiz @quiz @quiz_paper
Feature: Paper quiz versions and answer entry
  In order to give a quiz on paper and still have it graded in Moodle
  As a teacher
  I need to print versions and type in the answers, or let students type them in

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher  | Terry     | Teacher  |
      | student  | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
      | student | C1     | student        |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "activities" exist:
      | activity | name   | course | shuffleanswers | preferredbehaviour |
      | quiz     | Quiz 1 | C1     | 0              | deferredfeedback   |
    And the following "questions" exist:
      | questioncategory | qtype       | name | template    |
      | Test questions   | truefalse   | TF1  | true        |
      | Test questions   | multichoice | MC1  | one_of_four |
      | Test questions   | numerical   | NQ   | pi          |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | TF1      | 1    |
      | MC1      | 1    |
      | NQ       | 1    |

  Scenario: Teacher makes versions, prints them and enters a student's paper
    Given I am on the "Quiz 1" "quiz_paper > Report" page logged in as "teacher"
    And I should see "No paper versions have been made yet."
    When I set the field "Number of versions" to "2 (A–B)"
    And I press "Make versions"
    Then I should see "Versions made."
    And I should see "Print version A"
    And I should see "Print version B"
    When I click on "Answer key" "link"
    Then I should see "Version A"
    And I should see "Version B"
    And I should see "Correct answer"
    When I am on the "Quiz 1" "quiz_paper > Report" page
    And I click on "Print version A" "link"
    Then I should see "Period"
    And I should see "Version A. You may write on the question pages, but put your final answers on the answer sheet."
    And I should see "Course 1" in the ".quiz-paper-context" "css_element"
    And I should see "Written answers"
    And I should see "3" in the ".quiz-paper-written" "css_element"
    When I set the field "Answer sheet" to "No"
    And I press "Update"
    Then I should see "Version A. Write your answers clearly on this paper."
    And I should not see "Written answers"
    And I set the field "Answer sheet" to "Yes"
    And I press "Update"
    When I am on the "Quiz 1" "quiz_paper > Enter" page
    And I set the field "Student" to "Sam Student"
    And I set the field "Version (the letter on the paper)" to "Version A"
    And I press "Continue"
    Then I should see "Entering answers for Sam Student, version A"
    When I set the field "paper_1" to "Q"
    And I press "Submit answers"
    Then I should see "These answers could not be read: question 1."
    When I set the field "paper_1" to "t"
    And I set the field "paper_2" to "1"
    And I set the field "Answer:" to "3.14"
    And I press "Submit answers"
    Then I should see "Answers saved and graded for Sam Student."
    When I am on the "Quiz 1" "quiz_paper > Report" page
    Then I should see "Sam Student" in the ".quiz-paper-entries" "css_element"
    And I should see "100.00 / 100.00" in the ".quiz-paper-entries" "css_element"

  Scenario: Students enter their own answers with an entry code
    Given I am on the "Quiz 1" "quiz_paper > Report" page logged in as "teacher"
    And I set the field "Number of versions" to "1 (A–A)"
    And I press "Make versions"
    And I set the field "Student answer entry" to "1"
    And I set the field "Entry code" to "Lab7"
    And I press "Save changes"
    And I log out
    When I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    Then I should see "Answer entry for the paper quiz is open."
    When I click on "Enter your paper answers" "link"
    And I set the field "Version (the letter on the paper)" to "Version A"
    And I set the field "Entry code" to "nope"
    And I press "Continue"
    Then I should see "That code is not right."
    When I set the field "Version (the letter on the paper)" to "Version A"
    And I set the field "Entry code" to "lab7"
    And I press "Continue"
    Then I should see "Check that this matches the letter at the top of your paper"
    When I set the field "paper_1" to "F"
    And I set the field "paper_2" to "1"
    And I press "Submit answers"
    Then I should see "Your answers have been submitted."
    And I should see "Your paper answers for this quiz have been entered."
    And I should not see "Enter your paper answers"
    And I log out
    And I am on the "Quiz 1" "quiz_paper > Report" page logged in as "teacher"
    And I should see "Sam Student" in the ".quiz-paper-entries" "css_element"

  Scenario: Student entry can require Safe Exam Browser
    Given I am on the "Quiz 1" "quiz_paper > Report" page logged in as "teacher"
    And I set the field "Number of versions" to "1 (A–A)"
    And I press "Make versions"
    And I set the field "Student answer entry" to "1"
    And I set the field "Safe Exam Browser" to "1"
    When I press "Save changes"
    Then I should see "This quiz does not use Safe Exam Browser. Turn it on in the quiz settings first."
    And I am on the "Quiz 1" "quiz activity editing" page
    And I expand all fieldsets
    And I set the following fields to these values:
      | seb_requiresafeexambrowser | 1 |
    And I press "Save and return to course"
    And I am on the "Quiz 1" "quiz_paper > Report" page
    And I set the field "Student answer entry" to "1"
    And I set the field "Safe Exam Browser" to "1"
    And I press "Save changes"
    And I should see "Changes saved"
    And I log out
    When I am on the "Quiz 1" "quiz_paper > Enter" page logged in as "student"
    Then I should see "Launch Safe Exam Browser"
    And I should not see "Version (the letter on the paper)"
