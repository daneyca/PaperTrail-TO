# Sumacot Suggestion 9 — Role-based supplier price audit

**Instructor’s specific suggestion**  
“Include formal role-based access audit logs demonstrating cryptographic protection of sensitive supplier pricing.”

**Assessment — Complied for role-based audit evidence and encryption in the locally tested electronic RFQ workflow.**

## Why this status is supported

The implemented workflow creates audit events for sealed receipt and Chair opening attempts, and the extract identifies the event, time, action, severity and staff role where a staff actor is involved. Related tests verify that price and response fields stay empty while a quotation is sealed, an unauthorized staff member cannot read it, and an incorrect key or premature opening does not release the response. Successful authorized release is also recorded. Together, these artifacts support the requested role-based access evidence and cryptographic protection of supplier prices for this tested path.

The evidence directly supports the implemented and tested local electronic RFQ path. It does not include an independent penetration assessment, production monitoring records, or a cryptographic integrity check for the audit log itself. The supplier’s public submission event also has no internal staff role to record. These are separate controls, so the report marks the requested role-based event evidence and quotation encryption as complied only for the tested RFQ path.

**Evidence supporting the complied portion:** [Audit.json](Audit.json) contains the nine extracted test events. [Workflow_Tests.xml](Workflow_Tests.xml) records 14 passing tests and 454 assertions, including sealed receipt confidentiality, role restrictions, wrong-key denial, authorized opening and downstream verification. [Suggestion 3](../Suggestion_03/Compliance_Report.md) describes the encryption and key-release behavior.

The [audit extract](Audit.json) contains nine events from an isolated MySQL test. It records event IDs, test timestamps, role, action, severity and description. The public supplier submission has no staff role. Chair events include blocked, requested, denied and successful opening. The test clock advanced to simulate deadlines. [Workflow results](Workflow_Tests.xml) show 14 tests and 454 assertions, including sealing, pre-opening restrictions, wrong-key rejection and authorized release. See [Suggestion 3](../Suggestion_03/Compliance_Report.md) for the encryption design. Logs document events. The automated tests check that price and response columns stay empty until release. No production supplier data was used.

## Suggested Appendix P remarks

“Complied for the locally tested electronic RFQ workflow. The test audit extract and automated tests document encrypted receipt, denied opening attempts, and authorized Chair release of supplier pricing. The evidence is from local test data; production monitoring and cryptographic tamper protection of the audit log are separate items not covered by this result.”
