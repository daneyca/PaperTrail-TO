# Sumacot Suggestion 1 — Procurement timelines

**Instructor’s specific suggestion**  
“Non-AI Deterministic RA 9184 Statutory Workflow Engine: Program hard-coded legal business rules enforcing mandatory minimum and maximum bidding timeline intervals (e.g., PhilGEPS posting period, Pre-bid conference timing, Bid evaluation window) with automatic statutory non-compliance warnings.”

**Assessment — Partially Complied.** PaperTrail applies fixed rules and automatic warnings to selected Small Value Procurement (SVP) transactions. All 11 local tests passed with 63 assertions.

## Why this status is supported

**What is complied:** The implemented SVP checks are deterministic application rules, not AI decisions. The system checks posting dates and selected RFQ-linked quotation deadlines, warns or blocks when required conditions fail, and preserves the review result. This directly supports the part of the suggestion that asks for programmed timeline rules and warnings in the tested SVP workflow.

**Why the overall status is partial:** The 11 passing tests establish the selected SVP checks only. The suggestion also asks for pre-bid conference and bid-evaluation timing rules, but PaperTrail has no active Competitive Bidding workflow in which those steps could be enforced or tested. Adding those timers to the current SVP path would not demonstrate the requested competitive-bidding control and could apply the wrong process. The team can report the tested SVP behavior now; it cannot show compliance for a workflow that has not been implemented and exercised.

**Evidence supporting the complied portion:** [Local PHPUnit results](../../SVP_TIMELINE_RESULTS.xml) record 11 passing tests and 63 assertions across `SvpTimelineReviewTest` and `SvpTransitionEvidenceTest`. The test suite exercises deadline checks, invalid entries, linked posting evidence and transition behavior. Screenshots listed below remain to be captured; the automated test result is the current verification evidence.

## Why the assessment is partial

PaperTrail currently focuses on SVP. The system checks posting dates when staff mark an RFQ notice as Posted and checks the quotation deadline when they submit an Abstract of Quotations linked to an RFQ. If a check fails, staff receive a warning and must correct the entry before proceeding.

Suggestion 1 also covers pre-bid conference timing and the bid evaluation window for Competitive Bidding. That workflow is inactive in PaperTrail. Applying its deadlines to SVP could block valid transactions. These two checks remain pending for future expansion, so the assessment covers only the SVP checks tested.

## Chapter IV justification

PaperTrail used predefined rules to evaluate selected SVP records. When staff marked a linked RFQ notice as Posted, the system checked the posting date and, where applicable, the minimum posting window. At Abstract submission, it checked the final quotation deadline in Philippine time, the Abstract date, the declared number of suppliers invited and quotations received, and the supporting record reference. Where posting was required, the system also checked the linked posting record, its reference, the integrity of the stored proof file and the staff confirmation of posting channels. Incomplete drafts could be saved for correction.

The local test run passed 11 tests with 63 assertions across the timeline and existing transition evidence suites. The tests establish the behavior of the checks exercised. Staff remain responsible for verifying actual publication, posting duration, supplier eligibility and supporting records. PaperTrail does not independently confirm publication with PhilGEPS.

## Rules and limits

- [RA 9184 revised IRR, Annex H, SVP](https://www.gppb.gov.ph/wp-content/uploads/2024/07/Updated-2016-Revised-IRR-of-RA-No.-9184-as-of-19-July-2024.pdf#page=156) and [RA 12009 IRR, section 34.3](https://www.gppb.gov.ph/wp-content/uploads/2025/02/IRR-of-RA-No-12009-as-of-11022025.pdf#page=54) inform the checks. The posting thresholds used are above PHP 50,000 and above PHP 200,000 respectively. The date check counts three calendar dates inclusive. A date span alone cannot prove continuous posting. The review requires at least three qualified recipients and one quotation received.
- The date check uses 25 February 2025 as the publication cutover under [GPPB Circular 01-2025, section 5.1](https://www.gppb.gov.ph/wp-content/uploads/2025/10/GPPB-Resolution-No.-05-2025.pdf#page=7). The BAC should verify the applicable rules, original publication date, extensions and any exceptions before relying on this check. Unpublished cases require staff selection of the legal basis.
- The controls cover directly linked RFQ notices and RFQ-linked Abstracts. The existing BACSEC-003 posting queue has separate routing criteria. Its Ready for RFQ status alone does not demonstrate these new checks. Unlinked Abstracts are outside this review.

## Verification evidence

[Local PHPUnit results](../../SVP_TIMELINE_RESULTS.xml) record 11 tests, 63 assertions, zero failures, errors or skips. The suites were SvpTimelineReviewTest and SvpTransitionEvidenceTest. No live portal, browser walkthrough or legal certification is included.

Suggested screenshots for the local test folder, still to be captured using test records only

1. In BAC Secretariat → Monitoring → PhilGEPS Monitoring, show the short-window warning on an RFQ above the applicable threshold. Use a past posting date and a closing date the next day.
2. In Small Value Procurement → Abstract, select an RFQ and show the submission warning for a future final deadline.
3. Show the saved review after a valid test submission with a past deadline and the required evidence. Keep the same test RFQ visible and redact sensitive information.

## Suggested Appendix P remarks

**Partially complied.** The 11 local tests verify PaperTrail’s selected PhilGEPS posting-period and quotation-deadline checks for SVP. The recommendation also names pre-bid and bid-evaluation deadlines, which belong to a Competitive Bidding workflow that is not implemented in this system. The evidence therefore supports the SVP controls only; it does not demonstrate enforcement of those competitive-bidding steps.
