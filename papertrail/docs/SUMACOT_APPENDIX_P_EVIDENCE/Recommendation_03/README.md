# Sumacot Recommendation 10 (panel sheet item 3) — Document numbers and date stamps

**Instructor’s recommendation:** “Ensure automated procurement document numbers and date stamps conform strictly to Commission on Audit (COA) audit requirements.”

## Assessment: Partially complied

PaperTrail already generates official numbers for its PR, RFQ, PO, APP and supplemental APP workflows, and it keeps system tracking numbers separate from official document numbers. The reviewed services also apply configured checks to fund codes, dates and number assignment. This is evidence that numbering is automated in the application.

The remaining issue is that the project has not received the municipality’s approved numbering and date-control rules. The reviewed code shows the configured series and checks, but the repository has no written confirmation from the Municipal Accounting Office or assigned auditor covering the local series, sequence scope, official date source, or treatment of cancelled and reissued numbers. Those are the exact details needed to compare the implementation with the municipality’s audit controls. Until that comparison is made against an authorized rule, the evidence supports “automatic numbering exists,” not “the local numbering scheme has been confirmed as audit-conforming.”

## Why this is partial, in practical terms

As a project team member, I would mark the software portion as implemented, but I would leave the recommendation partial until the local controls are confirmed. A screenshot or passing software test can show what PaperTrail generates; neither can decide on behalf of Tomas Oppus Accounting or COA which series and date rules belong in the municipality’s official books. That decision needs the authorized office’s review, after which the code can be checked against the decision.

The specific missing evidence is the municipality’s approved rule and a comparison showing that PaperTrail matches it. Changing the numbering format or date behavior before that review would mean guessing at an official control and could produce inconsistent records. Once the authorized office confirms the rule in writing, the team can check the implementation, make any needed adjustment, and preserve the test results.

## What the code review found

- `app/Services/OfficialPrNumberService.php` generates fund-coded PR numbers in the form `101-YYYY-MM-###`, `401-YYYY-MM-###`, or `221-YYYY-MM-###`. The configured sequence is annual per fund, while the display includes the month. The service checks the number’s fund and year/month against the selected official PR date.
- `app/Services/OfficialDocumentNumberService.php` issues RFQ and PO numbers under separate counters and requires an official document date. A PO linked to a PR uses the source PR’s fund code.
- `app/Services/DocumentReferenceNumberService.php` issues separate `PT-<TYPE>-<YEAR>-####` system tracking numbers by document type.
- Laravel’s configured application timezone is UTC. A Philippine-time clock displayed in the interface does not, by itself, establish the official date and timestamp policy for stored records or printed forms. Accounting should confirm the intended timezone, date boundary, and which date is authoritative for each document.

The existing test files are [OfficialPrNumberAssignmentTest.php](../../../tests/Feature/OfficialPrNumberAssignmentTest.php) and [PaperTrailTrackingNumberTest.php](../../../tests/Feature/PaperTrailTrackingNumberTest.php). They were inspected but **not run for this report**. They test configured application behavior; they cannot certify that an external office accepts the configuration.

## Why the cited COA material does not settle the open question

The COA [Purchase Request instructions](https://www.coa.gov.ph/wp-content/uploads/abc-help/financial_management_brgy/Annex23.1.htm) and [Purchase Order instructions](https://www.coa.gov.ph/wp-content/uploads/ABC-Help/Financial_Management_Brgy/Annex24.1.htm) show number and date fields on those forms. COA’s [purchase-order submission FAQ](https://www.coa.gov.ph/FAQS/what-amount-of-purchase-orders-contracts-issued-by-the-agency-should-be-submitted-to-the-resident-auditor-when/) addresses submission of issued orders and supporting records. These references explain why identifiers and dates matter, but they do not specify whether Tomas Oppus accepts PaperTrail’s particular local series, annual sequence, date source, or void/reissue procedure. That local confirmation is still needed.

## What is needed to close the gap

1. Ask the Municipal Accountant or Accounting Office to complete [COA_Numbering_Date_Confirmation.md](COA_Numbering_Date_Confirmation.md), identifying the approved series and date rule for each numbered document.
2. Ask the assigned COA auditor to review the rule if the Accounting Office says auditor confirmation is required.
3. Compare the written rule to the implementation, including sequence resets, concurrent assignments, duplicate prevention, fund changes, corrections, cancellations, reissues, and retention of old numbers.
4. If a mismatch is found, update the system and run focused tests against the approved cases. Preserve the signed confirmation and actual test output in this folder.

## Suggested Appendix P remarks

“Partially complied. PaperTrail automatically assigns official PR, RFQ and PO numbers and separate system tracking numbers, with configured checks for fund and date information. The remaining step is a written comparison with the number series, official date rules, and void or reissue handling approved for Tomas Oppus. The Municipal Accounting Office and, where required, the assigned COA auditor must confirm those local controls; the project team can then compare the code, adjust it if needed, and retest.”
