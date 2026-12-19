# PaperTrail manuscript handoff report

Use this report when updating the PaperTrail manuscript or when giving the work to ChatGPT. It describes which manuscript sections need attention, what the system currently does, what test evidence is available, and what must remain pending until real evidence is collected.

PaperTrail is a procurement records and workflow system for LGU Tomas Oppus, Southern Leyte. The system title is **Enterprise Public Procurement Governance and Compliance Management System**. That title describes the project’s intended role. It does not prove that every workflow complies with every procurement, COA, or records-retention rule.

## Main rule for the manuscript

Keep these statements separate.

- **Implemented feature** means the code contains the feature.
- **Test result** means a described test was run in the named environment and had the recorded result.
- **Official confirmation** means a municipal office, adviser, authorized tester, or other responsible person provided an actual record or decision.

Do not use a system feature or a local automated test as proof of an official approval, legal compliance, live message delivery, or independent security assessment.

## Updates to make for Sir Sumacot’s recommendations

| No. | Where to update the manuscript | What the manuscript can say now | Evidence still needed |
| --- | --- | --- | --- |
| 1 | Chapter 1 system background and objectives. Chapter 3 system description. | Describe PaperTrail as supporting public procurement document preparation, routing, approvals, tracking, and review. The system title was updated to **Enterprise Public Procurement Governance and Compliance Management System**. | Make sure the abstract, objectives, screenshots, and description use accurate wording. Do not say the title alone proves statutory compliance. |
| 2 | Chapter 3 participants, permissions, and research setting. Chapter 4 evaluation results. | Describe only the actual consultation or evaluation that took place. An official MOU or municipal evaluation certification is not created by code. | Attach the actual MOU/certification if obtained. Record whether it was requested, signed, or not obtained. Do not state that Tomas Oppus officially certified the system without the record. |
| 3 | Chapter 3 system design and document numbering. Chapter 4 functional test results. | The current system automatically assigns PR, RFQ, PO, APP, and Supplemental APP numbers. PR numbering uses the fund code, year, month, and sequence. RFQs use `RFQ-YYYY-###`. The PO system uses a PR-style fund format but has its own sequence. A number and its document date are stored together when issued. | Get written confirmation of the official numbering and date rules from LGU procurement/accounting staff and the adviser. The user said the PO should be “the same as the PR.” Confirm whether that means the same format or the exact same number. Do not claim COA conformity without reviewed rules and matching test evidence. |
| 4 | Chapter 3 signature design and security. Chapter 4 signature test results and limits. | PaperTrail has electronic signature routing. It routes a signature request to an assigned account and records the signer and signature event. Printed names now come from the assigned signer’s account. | Official certificate validation such as PNPKI has not been integrated. Explain this limit. Do not call the current PaperTrail signature a PNPKI-validated government digital signature. |
| 5 | Chapter 1 AI feature name. Chapter 3 system features and limitations. | The system label is **Automated Document Validation**. Describe the actual automated checks, OCR, and document information handling that the implemented screens provide. | Use the same name throughout the manuscript. Describe each feature accurately and avoid claiming that the system or AI guarantees legal correctness. Do not claim measured OCR quality until CER/WER is calculated. |
| 6 | Chapter 3 security-test method. Chapter 4 security findings and limitations. | A local automated run checked supplier quotation access and SQL-like input. The run had 13 tests and 338 assertions, all passing. Tested scenarios included quotation/RFQ mismatches, private supplier details, and expired or cancelled invitations. | An authorized tester’s assessment is still pending. The local tests do not establish that bids are sealed from every internal user before formal opening. The tested workflow was digital RFQ invitations, receipts, and staff review. The assigned preparer could view a submitted quotation while its invitation remained valid. The deployed server and uploaded quotation files were outside the recorded test. Obtain the authorized report before claiming that the panel’s penetration-testing recommendation is complete. |
| 7 | Chapter 3 records-management design. Chapter 4 records-retention test results. | No approved LGU/National Archives retention schedule has been implemented for this recommendation. | Ask the LGU records officer which schedule applies and get it approved. Implement and test archiving, retention, and disposal against that schedule. Do not invent a retention period or claim archival compliance before approval and testing. |
| 8 | Chapter 3 bidder-notification workflow. Chapter 4 notification test results. | PaperTrail can queue an email and SMS notice when BACSEC-001 records a new **Qualified** or **Disqualified** post-qualification decision. Local tests used a test inbox and simulated SMS responses. The run had 18 tests and 183 assertions, all passing. | Run an approved live delivery check using a test email and mobile number, configured mail service, queue worker, and SMS provider. Record actual receipt. A provider accepting a request is not proof the bidder received it. |
| 9 | Chapter 3 budget-obligation workflow. Chapter 4 approval test results. | Budget and Accounting approvals are separate steps. The system checks that the Budget approval covers the current amount and funding details and that a different person provides the Accounting approval before the obligation is finalized. | Confirm the workflow against the LGU’s approved budget/accounting process. Describe the actual test cases and results. Do not say the workflow is officially approved without confirmation from the responsible office. |

## Earlier Chapter 4 panel comments

These four comments need their own results in the evaluation and manuscript.

### Statutory procurement steps

The system now has readiness checks for RFQ, PO, and Inspection and Acceptance workflows. Automated feature tests check missing dates, signatures, accounts, and attempts to skip workflow steps. This is evidence about the implemented checks. It is not a legal opinion. Before claiming statutory compliance, LGU procurement/accounting personnel and the adviser must confirm the exact processes and applicable rules. Keep a reviewed table with each step, official source, required document, authorized role, and PaperTrail check.

### Respondent mix

The panel noted that only a small part of the sample were actual procurement officers. In the manuscript, report the actual sample size and role of each respondent group. Do not count general users as BAC members, the Municipal Treasurer, or Budget Officers. Add more relevant respondents only if they actually participate in the evaluation, then report the revised method and results.

### OCR accuracy

No CER or WER measurement has been recorded for scanned Purchase Requests. To address this comment, use scanned PRs and verified reference text. Report the number and type of pages/documents, OCR method, character/word error calculation, and the measured results. Do not estimate or make up accuracy figures.

### Supplier quotation confidentiality

Use the security-test description under recommendation 6. Make clear that the passing local automated tests are preliminary technical evidence. Add the authorized tester’s actual report and any retest results before saying the security recommendation is achieved.

## Sir Fhel’s numbering and signer-name comments

The current system assigns document numbers automatically. The formats currently implemented from the information provided are:

- PR examples use `101-2026-12-001`, `401-2026-12-001`, or `221-2026-12-001` for General, Trust, or Special Fund.
- RFQ examples use `RFQ-2026-001`.
- PO numbers use the PR-style fund format but have a separate PO sequence. Confirm whether the PO should reuse the exact PR number.
- APP and Supplemental APP examples use `APP-2026-0001` and `SAPP-2026-001`.
- BAC Resolution, Abstract, and Inspection and Acceptance documents have no separate official number under the instructions given.
- PaperTrail tracking numbers start with `PT`, followed by a document code and year, such as `PT-PR-2026-0001`, `PT-RFQ-2026-0001`, or `PT-PO-2026-0001`. Explain that a tracking number is a system reference, separate from an official document number.

Printed names now come from the assigned person’s account. The Mayor’s document name is set to **Rod Ivan Cuares Pano**. Generic office/role accounts need a person’s name entered once under **Admin → Users → Edit → Name printed on documents**. Where a form offers several people for a role, staff choose the correct account and the printed name follows that choice. The assigned person still performs the signature. A signed record keeps the signer name captured at signing time.

In the manuscript, describe this as automatic assignment and display of signer names. Do not imply that PaperTrail signs on behalf of those people.

## Other prior system changes

These can be included in the system-description or usability sections if relevant to the study.

- Search filters were moved beside the top search field on pages that previously had a separate filter row. A redundant document-type dropdown was removed.
- PPMP status cards were made more compact and given square corners to match other panels.
- A PaperTrail tracking-number scheme using `PT` was added to make system tracking numbers easier to distinguish from official PR/RFQ/PO numbers.

An official-template editor with a Word-style ribbon, movable logos, editable margins, and paper size was discussed but should not be described as implemented unless later code work confirms it. An exact RFQ printout redesign against the LGU’s sample template is a separate task. Multi-role linked-workspace changes were discussed and left unchanged.

## Manuscript-ready wording, subject to evidence

### System scope

“PaperTrail is a procurement records and workflow system for LGU Tomas Oppus. It supports the preparation, routing, tracking, and review of procurement documents and records approval actions. Automated checks help users identify required information and workflow steps. The system supports staff decision-making and does not by itself certify that a procurement action complies with every applicable law or rule.”

### Automatic numbers

“PaperTrail assigns configured document numbers during the applicable workflow. Purchase Requests use a fund code, year, month, and running sequence. RFQs use the format RFQ-year-sequence. Purchase Orders use a fund-based format. The system also assigns PaperTrail tracking references so users can find records. The final formats must be confirmed against the Municipality’s approved numbering rules.”

Before using the PO sentence, confirm whether a PO should share its PR’s exact number or receive a separate PO number.

### Signer names

“PaperTrail fills the printed signer name from the account assigned to the role. Staff maintain the name on the account when it represents an office or role. The assigned user must still complete the signature. The system stores the name associated with the signed record.”

### Results and limitations

Report each test with its date, environment, sample, method, and observed result. State which tests were automated and which were completed by a human tester. Do not merge the 13-test security run, 18-test bidder-notice run, and broader functional test runs into one result.

The available local security report records 13 tests and 338 assertions. The available bidder-notice report records 18 tests and 183 assertions. A targeted local set of 128 automated tests with 1,696 assertions also passed, followed by three signature workflow tests with 106 assertions. The 128 tests were selected tests related to changes, not the entire project test suite. Use the test-specific reports when writing results about an individual recommendation.

## Items to collect before claiming full completion

- Written confirmation of the numbering and date rules, including whether PO numbers reuse PR numbers.
- The MOU or municipal evaluation certificate, if one is obtained.
- The final participant counts and roles used in the system evaluation.
- CER/WER results using scanned PRs and verified reference text.
- An authorized tester’s dated security report and any retest results.
- An approved records-retention schedule and evidence that the implemented controls match it.
- Actual email and SMS delivery receipts from an approved live test.
- LGU confirmation of budget-obligation steps and digital-signature requirements.
