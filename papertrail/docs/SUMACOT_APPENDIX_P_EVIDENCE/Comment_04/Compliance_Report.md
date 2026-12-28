# Sumacot — Comment 04

“(Ch. 4 - Unverified Bid Confidentiality) No security penetration testing is reported to prove that sealed supplier bids cannot be viewed by unauthorized internal staff prior to official bid opening.”

**PARTIALLY ADDRESSED**

## Why the assessment is partial

The project team confirmed that suppliers personally deliver sealed quotations or bids to the BAC, and staff enter prices or upload documents after authorized BAC personnel open the envelopes. That explains how the physical process is intended to protect bids before opening. It does not answer the panel’s technical question by itself: PaperTrail cannot enforce or prove the timing of a staff upload when the opening event is not recorded as a required system gate.

The reviewed code supports staff uploads and a separate electronic RFQ process. The project has not documented an authorized penetration test showing that all unauthorized internal accounts are prevented from viewing supplier prices before the official opening. Therefore the physical-envelope explanation and selected access checks support the described procedure, but they do not satisfy the requested security proof. The report remains partial for that specific missing test and for the lack of an enforced opening-time gate on the reviewed staff-upload path.

## Source review

Paths are relative to the Laravel project. Line numbers refer to the reviewed local copy.

| Area | Findings | Source |
|---|---|---|
| Competitive bidding | The reviewed routes provide BAC Secretariat functions for recording suppliers and supporting documents. No direct supplier submission route for sealed competitive bids was identified. The document checklist includes financial bid forms and price schedules. | routes/web.php 258, 301–318 and app/Services/CompetitiveBiddingSupportingDocumentService.php 43–44 |
| Timing | The opening date is optional. The reviewed attachment upload and storage methods do not require a past opening date or confirmation that envelopes were opened. | CompetitiveBiddingSupportingDocumentController.php 64–77, 267–302 and CompetitiveBiddingDocumentHandoffService.php 32–80 |
| Stored files | The service stores files on the local disk and records the uploader. The view and download methods check account access, record and item association, and active attachment status. BACSEC-001 has access through these methods. BACSEC-003 is limited to designated project items without a supplier association. | CompetitiveBiddingDocumentHandoffService.php 41–72 and CompetitiveBiddingSupportingDocumentController.php 26–27, 305–335, 520–542 |
| Audit coverage | The controller calls the audit logger for opening the record page, attaching files and removing attachments. The record page event alone does not prove that an individual file was read. Logging of every file view, download or denial was not verified. | CompetitiveBiddingSupportingDocumentController.php 94–116, 291–300, 371–376 and app/Services/AuditLogger.php 149–187 |
| Electronic RFQ | A private invitation allows a supplier to submit signed prices. The code checks invitation validity, RFQ status and officer signature. It does not require an official BAC opening event in this path. | routes/web.php 140–143 and PublicRfqResponseController.php 18–23, 36–50, 79–120 |
| RFQ staff access | Staff review checks active account, assignment, permission and quotation ownership. The controller calls the audit logger for invitations and review decisions. | RfqSupplierWorkflowService.php 14–21 and RfqSupplierResponseController.php 19–22, 61–91 |

## Existing evidence

The [19 December 2026 report](../../security/2026-12-19-rfq-quotations/README.md) and [archived PHPUnit results](RFQ_PHPUnit_2026-12-19.xml) record 13 passing local RFQ tests with 338 assertions. An assigned preparer could read a submitted quotation. Another employee in the same office received a Forbidden response without the tested prices or remarks. The suite did not verify opening-time restrictions or competitive bidding attachment access. This review examined source code and existing records only.

## Review still needed

The [printable scope review](Scope_Review.html) is blank. It lets the BAC document actual use of physical envelopes and electronic invitations during the study. The panel can then decide whether pre-opening electronic access applies. Record any accepted exclusion as a scope decision. If testing remains required, attach the authorized assessor’s findings before revising the assessment.

## Suggested Chapter IV justification

According to the project team, suppliers in the Tomas Oppus workflow under study personally deliver sealed quotations or bids to the Bids and Awards Committee (BAC). Authorized BAC personnel open the envelopes before staff enter prices or upload quotation documents into PaperTrail. The BAC therefore manages the confidentiality of the physical envelopes until opening. PaperTrail’s responsibility for these records begins when staff enter them into the system.

The source review identified account restrictions on competitive bidding attachments and audit logging for selected actions, including attachment uploads and removals. The reviewed upload process did not require confirmation of official opening. The timing of entry therefore depends on staff following the reported procedure. PaperTrail also supports a separate electronic Request for Quotation (RFQ) response process. The review did not establish its use in the physical workflow.

In earlier local RFQ tests, the application denied an unassigned employee access to a submitted quotation. Those tests assessed access to existing electronic records. They did not evaluate physical custody or establish confidentiality before official opening through penetration testing.

## Suggested Appendix P remarks

Partially addressed. In the workflow described by the project team, the BAC receives sealed envelopes in person and staff enter prices and documents only after official opening. Physical custody falls outside PaperTrail. The source review confirmed access checks and selected audit events for stored records. The separate electronic RFQ feature accepts prices. No penetration test established confidentiality before opening.
