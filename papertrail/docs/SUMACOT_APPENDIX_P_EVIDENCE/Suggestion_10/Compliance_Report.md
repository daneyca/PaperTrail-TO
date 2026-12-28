# Sumacot Suggestion 10 — Maintainability measurements

**Instructor’s specific suggestion**  
“Report cyclomatic complexity and unit test coverage percentages to support maintainability claims.”

**Assessment — Partially complied for application-wide coverage.**

## Why this status is supported

**What is complied:** The team measured method-level cyclomatic complexity across 3,006 concrete methods under `app` and measured executable-line coverage for the two focused services used for the new paper controls. The report includes the method, scope, summary values and raw CSV outputs. The two selected services each had 100% executable-line coverage in the recorded run.

**Why the overall status is partial:** The report has measured complexity across the reviewed application methods, and the focused test run measured all executable lines in `PoChecklist` and `PaperSerial`. That 100% figure is real for those two services, but it does not describe the rest of PaperTrail. No project-wide unit-test coverage or branch-coverage run is present, so using the two-service result as an application-wide percentage would mislead readers. The complexity figures also come from the named custom parser and should be attributed to that method. The team can support the scoped measurements; a project-wide coverage claim needs a broader recorded run.

**Evidence supporting the measured portion:** [Complexity.csv](Complexity.csv) contains the 3,006 per-method results. [Coverage.csv](Coverage.csv) contains the two class-scoped PHPDBG results. [Tests.xml](Tests.xml) records 2 passing tests and 18 assertions. Reproduction commands are listed below; the resulting scope must remain attached to any percentage reported in the manuscript.

[Complexity results](Complexity.csv) cover 3,006 concrete method declarations under app. Mean complexity was 4.15 and maximum 80. The PHP parser counts one per method plus branching statements, loops, catches, conditional expressions, non-default switch cases and match arms, logical operators and null coalescing, including nested callbacks. [PHPDBG coverage](Coverage.csv) for [two focused tests](Tests.xml) was 22/22 executable lines in PoChecklist and 17/17 in PaperSerial. The tests passed 18 assertions. These percentages describe those services only. Application-wide unit coverage and branch coverage remain unmeasured. Reproduce with php tools/papertrail-complexity.php and phpdbg -qrr tools/papertrail-coverage.php tests/Unit/PaperControlsTest.php with SQLite enabled.

## Suggested Appendix P remarks

“Partially complied. Method complexity was measured across 3,006 application methods, and the two focused services each recorded 100% executable-line coverage. Those two service results do not describe the rest of PaperTrail. A project-wide unit-test and branch-coverage run is still needed before reporting an application-wide coverage percentage.”
