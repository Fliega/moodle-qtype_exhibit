@qtype @qtype_exhibit
Feature: Read an exhibit in a quiz
  In order to answer questions about a case
  As a student
  I need to open its tabs, mark passages and take notes

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tara      | Berg     | teacher1@example.com |
      | student1 | Ann       | Lee      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Nursing  | NUR301    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | NUR301 | editingteacher |
      | student1 | NUR301 | student        |
    And the following "activities" exist:
      | activity | name      | course | idnumber |
      | quiz     | Case exam | NUR301 | quiz1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name  |
      | Activity module | quiz1     | Cases |
    And the following "questions" exist:
      | questioncategory | qtype     | name       | template | questiontext       |
      | Cases            | exhibit   | Case A & B | case     |                    |
      | Cases            | truefalse | Fluids     | true     | Restrict fluids?   |
      | Cases            | truefalse | Drug       | true     | Stop the thiazide? |
    And quiz "Case exam" contains the following questions:
      | question   | page | maxmark |
      | Case A & B | 1    | 0       |
      | Fluids     | 1    | 1       |
      | Drug       | 2    | 1       |

  @javascript
  Scenario: Locked tabs open in time and after an answer, and notes are kept
    Given I am on the "Case exam" "quiz activity" page logged in as student1
    When I press "Attempt quiz"
    Then I should see "years old"
    And I should see "Restrict fluids?"
    When I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    Then I should see "Opens later"
    And I should not see "Sodium" in the "[data-panel=labs]" "css_element"
    When I click on "//*[@role='tab'][contains(., 'Outcome')]" "xpath_element"
    Then I should see "Opens once question 1 is answered"
    And I should not see "Hyponatraemia confirmed"
    When I click on "Notes" "button"
    And I set the field "My notes" to "Ask about <salt> & water"
    And I click on "True" "radio" in the "Restrict fluids?" "question"
    And I press "Save my answer and open"
    Then I should see "Hyponatraemia confirmed"
    When I press "Next page"
    And I press "Previous page"
    And I click on "Notes" "button"
    Then the field "My notes" matches value "Ask about <salt> & water"

  @javascript
  Scenario: The watermark can be turned off for the whole site
    Given I am on the "Case exam" "quiz activity" page logged in as student1
    When I press "Attempt quiz"
    Then ".qexh-watermark" "css_element" should exist
    When the following config values are set as admin:
      | watermark | 0 | qtype_exhibit |
    And I reload the page
    Then I should see "years old"
    And ".qexh-watermark" "css_element" should not exist

  @javascript
  Scenario: A finished exhibit shows everything in the review and gives no mark
    Given user "student1" has attempted "Case exam" with responses:
      | slot | response |
      | 2    | True     |
      | 3    | True     |
    When I am on the "Case exam > student1 > Attempt 1" "mod_quiz > Attempt review" page logged in as student1
    And I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    Then I should see "Sodium"
    When I click on "//*[@role='tab'][contains(., 'Outcome')]" "xpath_element"
    Then I should see "Hyponatraemia confirmed"

  @javascript @accessibility
  Scenario: The exhibit can be used by everybody
    Given I am on the "Case exam" "quiz activity" page logged in as student1
    When I press "Attempt quiz"
    And I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    Then the ".qexh" "css_element" should meet accessibility standards

  @javascript
  Scenario: A learner marks a passage, goes on, comes back, and sees the mark in the review
    Given I am on the "Case exam" "quiz activity" page logged in as student1
    And I press "Attempt quiz"
    When I select the passage "years old" in the exhibit
    And I click on "Highlight" "button"
    And I click on "Mark yellow" "button"
    And I press "Next page"
    And I press "Previous page"
    Then "//mark[.='years old']" "xpath_element" should be visible
    When I select the passage "years old" in the exhibit
    And I click on "Highlight" "button"
    And I click on "Remove mark" "button"
    And I select the passage "0.05" in the exhibit
    And I click on "Highlight" "button"
    And I click on "Mark green" "button"
    And I press "Next page"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then "//mark[.='0.05']" "xpath_element" should be visible
    And "//mark[.='years old']" "xpath_element" should not exist

  @javascript
  Scenario: A learner whose login has ended keeps the page with the answers
    Given I am on the "Case exam" "quiz activity" page logged in as student1
    And I press "Attempt quiz"
    And I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    And I should see "Opens later"
    And I click on "Notes" "button"
    And I set the field "My notes" to "Written before the break"
    And the login of "student1" has ended
    When I wait "62" seconds
    Then I should see "You are logged out."
    And the field "My notes" matches value "Written before the break"
    And I should see "Restrict fluids?"
