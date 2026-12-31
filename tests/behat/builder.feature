@qtype @qtype_exhibit
Feature: Build an exhibit
  In order to show learners a case
  As a teacher
  I need to make an exhibit without filling in a long form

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

  @javascript
  Scenario: A teacher starts from a template, changes it and saves it
    Given I am on the "Case exam" "quiz activity" page logged in as teacher1
    And I navigate to "Question bank" in current page administration
    And I press "Create a new question ..."
    And I click on "item_qtype_exhibit" "radio"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    When I set the field "Question name" to "Mrs Adeyemi & family"
    And I click on "Patient case" "button"
    Then I should see "Vital signs"
    And I should see "Laboratory"
    When I click on "//*[@role='tab'][contains(., 'Vital signs')]" "xpath_element"
    And I set the field "Name of the tab" to "Vitals < 24 h"
    And I set the field "This tab opens" to "after a time:"
    And I set the field with xpath "//input[@data-region='unlockvalue']" to "5"
    And I press "id_submitbutton"
    Then I should see "Mrs Adeyemi & family"
    When I choose "Edit question" action for "Mrs Adeyemi & family" in the question bank
    And I click on "//*[@role='tab'][contains(., 'Vitals < 24 h')]" "xpath_element"
    Then the field "Name of the tab" matches value "Vitals < 24 h"
    And the field with xpath "//input[@data-region='unlockvalue']" matches value "5"

  @javascript
  Scenario: A teacher deletes a tab by mistake and brings it back
    Given the following "questions" exist:
      | questioncategory | qtype   | name       | template |
      | Cases            | exhibit | Case A & B | case     |
    And I am on the "Case A & B" "core_question > edit" page logged in as teacher1
    When I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    And I press "Delete tab"
    Then "//*[@role='tab'][contains(., 'Labs')]" "xpath_element" should not exist
    When I press "Undo"
    Then "//*[@role='tab'][contains(., 'Labs')]" "xpath_element" should exist

  @javascript
  Scenario: The focus stays on the arrows when a tab reaches the end of the row
    Given the following "questions" exist:
      | questioncategory | qtype   | name       | template |
      | Cases            | exhibit | Case A & B | case     |
    And I am on the "Case A & B" "core_question > edit" page logged in as teacher1
    And I click on "//*[@role='tab'][contains(., 'Labs')]" "xpath_element"
    When I press "Move tab to the front"
    Then the focused element is "Move tab to the back" "button"

  @javascript @accessibility
  Scenario: The builder can be used by everybody
    Given the following "questions" exist:
      | questioncategory | qtype   | name       | template |
      | Cases            | exhibit | Case A & B | case     |
    When I am on the "Case A & B" "core_question > edit" page logged in as teacher1
    And I should see "Labs"
    Then the "[data-region=qexh-builder]" "css_element" should meet accessibility standards

  @javascript
  Scenario: A title with a comparison sign reaches the learner as it was typed
    Given the following "questions" exist:
      | questioncategory | qtype     | name       | template |
      | Cases            | exhibit   | Case A & B | case     |
      | Cases            | truefalse | Fluids     | true     |
    And quiz "Case exam" contains the following questions:
      | question   | page | maxmark |
      | Case A & B | 1    | 0       |
      | Fluids     | 1    | 1       |
    And I am on the "Case A & B" "core_question > edit" page logged in as teacher1
    When I set the field "Name of the tab" to "Na<135 & p<0.05"
    And I press "id_submitbutton"
    And I am on the "Case exam" "quiz activity" page logged in as student1
    And I press "Attempt quiz"
    Then I should see "Na<135 & p<0.05" in the "[role=tablist]" "css_element"
