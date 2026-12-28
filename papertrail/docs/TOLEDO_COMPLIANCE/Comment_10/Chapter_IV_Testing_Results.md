# Chapter IV — Supplementary testing for Objective 6

On December 28, 2026, the researchers evaluated a local development copy of PaperTrail separately from the November pilot. The questionnaire ratings describe the evaluators’ experience. The measurements below come from automated tests under the [recorded local conditions](Testing_Environment.md).

## Functional and security results

| Run | Cases | Passed | Failed | Errors | Skipped | Assertions |
|---|---:|---:|---:|---:|---:|---:|
| Initial feature suite |305|266|6|25|8|3,210|
| Selected cases repeated with SQLite enabled |17|17|0|0|0|99|

The [case table](Functional_Test_Results.csv) retains the first outcome for every test. The second run repeated seven passes and resolved the two missing-driver errors (F006 and F291) and eight skips (F294–F301). Using the latest outcome for each of the 305 cases gives 276 passes, six failed expectations and 23 validation errors. The two runs are separate observations of overlapping cases.

The failed expectations involved Abstract routing (F008), account retirement (F033), MPDO submission (F038), document numbering and PO submission (F212 and F215), and RFQ invitations (F220). Diagnostics include a quotation deadline and a sealed-opening prerequisite. The remaining errors occurred during validation, including missing PO attachments. Review the test inputs against current workflow rules before attributing these outcomes to defects. Role checks, signatures, supplier access, audit activity and notifications were exercised through feature tests. Security evidence covers the tested permission and workflow scenarios. Independent penetration testing remains outside this run.

## Response times

| Operation | Successful / attempted | Min ms | Max ms | Mean ms | Median ms |
|---|---:|---:|---:|---:|---:|
| Login |10/10|14.50|299.23|49.91|22.52|
| Dashboard |10/10|108.35|476.14|194.17|162.31|
| PR model insertion |10/10|2.58|7.91|4.18|3.63|
| Tracking list |10/10|130.51|319.87|226.37|246.37|
| PR movement detail |10/10|79.49|904.96|213.63|111.63|
| Users report |0/10|—|—|—|—|
| Abstract submission with routing |0/10|—|—|—|—|

[Individual trials](Response_Time_Results.csv) include failed durations. Report requests returned redirects instead of the requested page. Abstract redirects did not meet the combined submission and five-signature check. Each grouped trial therefore failed two checks. Only successful calls contribute to timing statistics. PR insertion measures database persistence through the model. Retrieval covers movement details. The test excludes full PR form submission, file download, browser rendering and a separate routing duration.

## Concurrent access to the login page

| Clients | Successes / attempts | Mean ms | Successful requests/s | Host CPU % | Host RAM start → end (GB) | HTTP bytes sent / received |
|---:|---:|---:|---:|---:|---:|---:|
|1|10/10|422.79|2.36|98.96|7.73 → 7.94|590 / 122260|
|5|50/50|1271.47|3.78|60.54|7.94 → 7.43|2950 / 611300|
|10|100/100|2566.92|3.76|68.77|7.43 → 7.25|5900 / 1222600|
|20|200/200|4211.33|4.53|38.73|7.25 → 7.41|11800 / 2445200|

All 360 local login-page requests succeeded. Average waiting time increased as more clients shared the single PHP development server. The workload covered page retrieval only. Host utilization includes background processes. These observations do not establish a production user limit. See [requests](Requests.csv), [capacity](Capacity_Test_Results.csv) and [resources](Resource_Utilization_Results.csv).

## OCR and assisted review

The [archived two-form comparison](../../SUMACOT_APPENDIX_P_EVIDENCE/Comment_03/COMMENT_03_COMPLIANCE_REPORT.md) recorded pooled character and word error rates of 15.40% and 28.37%. Derived character accuracy was 84.60%. Error rates divide edit distance by reference length in characters or words. They do not count correctly classified documents.

A [separate pilot](../../SUMACOT_APPENDIX_P_EVIDENCE/Suggestion_06/Compliance_Report.md) used 50 digitally rendered PRs and generated references. It recorded 4,979 edits across 49,855 reference characters and 300 matches with zero mismatches across six fields per form. The 90.0130% derived character accuracy and 100% field agreement apply to that controlled dataset. Independent reference review was not documented. Neither dataset supplies independently verified classification, metadata, completeness or routing accuracy. Those measures remain pending.
