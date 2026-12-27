# Sumacot compliance report

## Chapter IV comment 3 — Unmeasured OCR accuracy

“(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

**PARTIALLY ADDRESSED.** Four software tests passed with 23 assertions. The pilot dataset contains 50 distinct fabricated Purchase Request forms rendered as PNG images. Each has a draft transcription and expected field values generated from the same source. File checks confirmed 50 unique images and consistent item and document totals. Independent verification remains pending. The images have not been physically scanned or processed by an OCR engine. No CER, WER or field accuracy result is available. See the [Comment 03 report](SUMACOT_APPENDIX_P_EVIDENCE/Comment_03/COMMENT_03_COMPLIANCE_REPORT.md).

## Chapter IV comment 1 — Statutory procurement compliance

> Chapter 4 does not validate whether automated document status transitions strictly comply with statutory Philippine Government Procurement Reform Act (RA 9184) and COA audit rules.

**PARTIALLY COMPLIED.** The local implementation and verification below cover selected Small Value Procurement (SVP) controls. Full compliance across methods and time periods remains unverified. This entry covers item 1 only.

### What changed

Previously a BACSEC-003 operator could mark a posting complete with blank dates or no evidence. The monitoring action checked for a record but did not verify its proof. Existing RFQ, PO, budget and inspection controls operate independently.

Both completion paths now lock and recheck the task and PR, require matching amounts and source records, check dates in Philippine time, and require the platform, a reference for PhilGEPS and an active proof whose stored bytes match the saved SHA-256 hash. A general upload cannot silently count as proof. A failed completion rolls back the form transaction and cleans up new uploads. The operator can save a pending draft. Successful release records the actor, time and status change. An audit entry records evidence denials without supplier prices. An upload hash cannot authenticate the contents of the posting or confirm external publication.

The BAC Secretariat tracking page reviews available evidence, including number and date, posting release history and document links. It compares the two SVP posting rules using the chain amount as a provisional ABC. BAC staff must verify the actual approved budget for the contract (ABC), project eligibility and rule applicability. The comparison does not select a law, close a quotation period or approve a purchase.

### Source and control matrix

| Decision | Official basis and applicability | System evidence and limits |
|---|---|---|
| Choose governing rules | [GPPB Circular 01-2025, sections 2 and 5.1](https://www.gppb.gov.ph/wp-content/uploads/2026/02/GPPB-Resolution-No.-05-2025_circ.pdf) covers transition. Check whether the project was published before 25 February 2025. Verify the original RFQ or invitation and special circumstances. | Do not infer the regime from PR creation, a test date or a tracking number. Obtain the BAC decision for unpublished and unclear cases. |
| Legacy SVP | [RA 9184 revised IRR, Annex H IV(E) and V, SVP](https://www.gppb.gov.ph/wp-content/uploads/2024/07/Updated-2016-Revised-IRR-of-RA-No.-9184-as-of-19-July-2024.pdf) covers posting above PHP 50,000 for at least three calendar days, subject to eligibility. | Review PhilGEPS, agency website where available, and physical posting proof. The local assignment band excludes exactly PHP 200,000. Confirm the applicable municipal classification and ceiling. |
| Current SVP | [RA 12009 IRR 34.2–34.3](https://www.gppb.gov.ph/wp-content/uploads/2025/02/IRR-of-RA-No-12009-as-of-11022025.pdf) exempts ABCs at or below PHP 200,000 from this posting requirement. Above that threshold, check three calendar days and applicable channels. [GPPB Advisory 09-2026](https://www.gppb.gov.ph/public-advisory-no-09-2026/) identifies the approved IRR. | The configured task applies only above PHP 50,000 and below PHP 200,000. Confirm any stricter internal policy and treatment of higher amounts. Routing is unchanged. A short date range raises a warning. Dates alone do not prove continuous publication. |
| RFQ to abstract | Both SVP procedures address solicitation, receipt and preparation after the quotation deadline. | Review the invitation list, responses, deadline, extensions and abstract timestamp. The application checks document links. Recording a posting does not establish that evaluation can begin. |
| PO and inspection | [COA Circular 2012-001](https://coa.gov.ph/wp-content/uploads/wpfd/preview_files/COA-CIRCULAR-NO.-2012-001-June-14-2012%288a5d3252ac7f91b6710d72d2042a0dbf%29.pdf) contains mode-specific documentary evidence. [COA Circular 2024-004](https://www.coa.gov.ph/wpfd_file/coa-circular-no-2024-004-march-14-2024/) suspended the 2023-004 update. | Have Accounting reconcile applicable issuances and any older documentary timing provisions. Review the invitation, award, signed order, delivery and acceptance evidence. Linked IDs alone cannot prove approval or completeness. |

### Files and database

Paths start at the Laravel project directory.

- `app/Http/Controllers/BacSecretariat/SvpMonitoringController.php`
- `app/Http/Controllers/BacSecretariat/SvpPostingController.php`
- `app/Services/ProcurementReadinessService.php`
- `app/Services/SvpChainService.php`
- `resources/views/bac-secretariat/svp-posting/create.blade.php`
- `resources/views/bac-secretariat/svp-posting/show.blade.php`
- `resources/views/svp-tracking/show.blade.php`
- `tests/Feature/SvpTransitionEvidenceTest.php`
- `docs/SUMACOT_COMPLIANCE_REPORT.md` contains this assessment and test record.

No schema migration. Existing tables include svp_procurement_chains, svp_posting_records, procurement_documents, document_attachments, svp_chain_events, document_routing_histories and audit_logs. See the existing migrations dated 2026_07_17_000002 and 2026_09_11_000002. The existing routes in `routes/web.php` require the BAC Secretariat role plus document view, tracking and history permissions. The dedicated posting workflow uses BACSEC-003. The separate PhilGEPS register does not automatically supply proof for this posting task.

### Functional verification

Run in the Laravel directory with PHP 8.1, PDO SQLite and the project dependencies. The test creates isolated in-memory fixtures with simulated files. It does not refresh the application database.

```powershell
& 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe' -d extension=pdo_sqlite vendor/bin/phpunit --do-not-cache-result --testdox tests/Feature/SvpTransitionEvidenceTest.php
```

Recorded console result

```text
PHPUnit 10.5.64 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.1.10

........                                                            8 / 8 (100%)

Time: 00:01.368, Memory: 44.00 MB

Svp Transition Evidence (Tests\Feature\SvpTransitionEvidence)
 ✔ Incomplete posting does not advance from either entry point
 ✔ Valid posting advances once and records history
 ✔ Comparison uses separate thresholds and flags uncertain or short periods
 ✔ Stale task cannot overwrite a returned pr
 ✔ Chain review flags unrelated records and accepts matching links
 ✔ Related forms compile and review shows findings
 ✔ Missing budget approval blocks finalization
 ✔ Wrong actor or changed proof cannot release draft

OK (8 tests, 43 assertions)
```

The controller and service tests checked rollback, active proof, file integrity, a saved draft, changed PR status, denied access by another actor, status and audit history, a repeat call, mismatched downstream links, missing Budget approval and amounts at and one cent above both thresholds. Blade templates were compiled and parsed. PHP syntax and git whitespace checks passed. The initial fixture used text for amounts, which prevented numeric range selection in SQLite. Correcting those test columns to decimal resolved that setup error.

The run did not exercise browser interaction, full route middleware, production, MySQL row locking under concurrency or every signature path. Relevant existing suites include `tests/Feature/ProcurementReadinessTest.php`, `tests/Feature/BudgetObligationTest.php` and `tests/Feature/PurchaseOrderSignatureWorkflowTest.php`. They were not rerun here. Review existing transactions separately. No historical record was reclassified.

### Demonstration and screenshots

Use an authorized local test account and fabricated data. Use one pending task throughout. Do not submit anything to the external portal.

1. As BACSEC-003, open Pending Posting and select a pending SVP task, for example PHP 75,000. Capture the task ID, PR status and assigned office.
2. Enter the dates and a mock PhilGEPS reference. Choose Mark as Posted without proof. Capture the rejection and the same pending task. Save as Pending Posting if more information is needed.
3. On the posting form, attach a mock PDF using Proof of posting, verify the dates and reference and mark it posted. Capture the resulting status and record reference.
4. Open View Timeline or the matching SVP Monitoring record. Capture Workflow evidence, the two conditional posting comparisons and the routing entry to Ready for RFQ. Include the matching audit actions with private data obscured.
5. Capture the local test summary. Identify simulations in the captions. During MySQL acceptance testing, also record parallel attempts, reviewer, method, ABC, legal basis, publication evidence, expected and observed results and exceptions.

### Manuscript and Appendix P

Chapter IV, Development and Testing, should report the sample, environment, observed checks and remaining exceptions. Attach the redacted evidence to the test appendix. In Chapter V retain the open statutory review and MySQL verification. Keep later developer tests separate from participant ratings.

**Suggested Appendix P remarks**

PaperTrail now checks posting evidence before releasing an assigned SVP task for RFQ preparation. BAC personnel can review linked records and compare posting requirements. Eight isolated tests passed with 43 assertions. Validation of all applicable transitions and documentary requirements remains pending with the municipal BAC and Accounting Office.

**Before closing this item** obtain a dated review of the applicable methods, LGU classification, thresholds, transition dates, posting channels, deadlines, required records, authorized signers and exceptions. Reconcile the local routing band with that review. Trace representative cases from PR through inspection and accounting on a dedicated MySQL test environment, including cases outside the local posting band. Record corrective work, retest outcomes and reviewer acceptance. This report does not establish COA certification.
