# Sumacot Comment 1 — Evidence and Compliance Report

**Comment:** Validate that automated procurement document status changes comply with the applicable Philippine procurement law and COA audit requirements.

**Instructor’s specific comment:** “Chapter 4 does not validate whether automated document status transitions strictly comply with statutory Philippine Government Procurement Reform Act (RA 9184) and COA audit rules.”

**Current assessment: PARTIALLY COMPLIED.** The SVP posting step has specific safeguards and the local test suite passed for those checks. The recommendation, however, asks whether automated status transitions comply with procurement and audit rules. The evidence covers one SVP transition; it does not cover every stage or establish which legal rules apply to every transaction in Tomas Oppus. The project team can show and test what the software does, but it cannot make the municipality’s official interpretation of eligibility, exceptions, required records, or approval controls. This is why the tested SVP portion is supported while the broader recommendation remains partial.

## What the system now checks

For the configured SVP posting task, PaperTrail checks the assigned task and linked Purchase Request, confirms that the amount has not changed, and requires posting details, dates and supporting proof before releasing the workflow. A denied attempt is recorded. A successful posting records the user and status movement. The system also provides a workflow history view and a rule comparison for review.

These checks verify information recorded in PaperTrail. An uploaded file and its saved hash do not prove that an external PhilGEPS posting really occurred or remained available for the required period.

## Verification completed

The local automated suite `tests/Feature/SvpTransitionEvidenceTest.php` passed **8 tests with 43 assertions** in the recorded run. It covers missing posting evidence, successful posting, repeated or stale attempts, proof integrity, workflow history, and selected threshold comparisons. The tests use isolated in-memory fixtures and simulated files. They do not certify legal compliance or replace acceptance testing by the LGU.

A local mock record, `PT-PR-2026-0002`, was used for demonstration. The user provided screenshots showing its **SVP Posting Completed** and **Posting Completion Denied** audit events in Profile → My Activity. The user also provided a Status Tracking hierarchy screenshot showing the test record at **Ready for RFQ** with an **SVP Posting Completed** movement. These are mock-workflow screenshots, not proof of a real PhilGEPS publication or legal approval.

## Evidence files

Save the original screenshots in this folder with these names:

- `01_Pending_Posting.png` — pending mock task before validation.
- `02_Validation_Rejected.png` — rejected completion when posting proof was missing.
- `03_Posting_Evidence.png` — posted mock record and its uploaded test proof.
- `04_Ready_for_RFQ.png` — current status showing Ready for RFQ.
- `05_Workflow_Evidence.png` — hierarchy history showing SVP Posting Completed and movement to Ready for RFQ.
- `06_Audit_Trail_Completed.png` — Profile → My Activity entry for SVP Posting Completed.
- `06_Audit_Trail_Rejected.png` — Profile → My Activity entry for Posting Completion Denied.
- `07_Automated_Test_Results.png` — fresh terminal output of the automated suite.

The screenshots listed above are now present in this folder. They show the mock task before validation, a denied attempt without proof, a completed mock posting, the Ready for RFQ status, workflow history, both completed and denied audit events, and a terminal test result. These are local mock/test evidence, not proof of real PhilGEPS publication. A separate screenshot of the statutory rule comparison is not present, so do not claim that view is evidenced by the workflow hierarchy screenshot.

## Remaining work before full compliance can be claimed

1. Have the Tomas Oppus BAC and Accounting personnel confirm which procurement rules apply to the project, the transition date, method, ABC, thresholds, required posting channels, waiting period and required records.
2. Compare those approved rules with each automated status transition from PR through RFQ, award, PO, inspection and accounting. Correct and retest any gap.
3. Run route and workflow acceptance tests on a dedicated MySQL test database, including permitted and denied roles and repeat requests.
4. Capture and place the evidence images listed above in this folder. Redact personal information where appropriate.
5. Record the reviewer, review date, test environment, observed result and any exceptions in the manuscript and Appendix P.

## Suggested Appendix P compliance remark

“Partially complied. PaperTrail’s SVP posting safeguards passed the listed local tests and were demonstrated with a clearly identified test record. The evidence covers that posting transition only. Tomas Oppus procurement and accounting personnel have not yet confirmed the rule set for the other procurement stages, methods, thresholds, and exceptions, so the project cannot responsibly report system-wide statutory conformity.”

## Scope note

This evidence covers the tested SVP posting transition and its mock demonstration. It does not cover every procurement method or workflow stage, and the uploaded posting proof is not an independent check of the live PhilGEPS portal. Those are the specific reasons this report records partial compliance.
