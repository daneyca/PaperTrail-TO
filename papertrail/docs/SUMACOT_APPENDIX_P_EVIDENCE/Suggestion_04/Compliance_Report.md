# Sumacot Suggestion 4 — COA documentary checklist

**Instructor’s specific suggestion**  
“Non-AI COA Documentary Compliance Checklist Validator: Program deterministic validation rules requiring specific mandatory attachments (PhilGEPS Certificate, Omnibus Sworn Statement, Tax Clearance) before a Purchase Order can advance.”

**Assessment — Complied for the requested three-file check.**

## Why this status is supported

The requested rule is implemented at the server-side Purchase Order status transition: all three named document categories must have qualifying attachments before a PO can advance. The readiness display also reports the checklist, so users can see which item is missing. This is why the requested three-attachment validation is marked complied.

The implemented rule checks that each named category has a distinct active attachment whose saved file matches its recorded hash. It does not examine the document to decide whether a certificate is genuine, an Omnibus Sworn Statement is valid, or a tax clearance is current. Staff still need to check the content, supplier identity, dates, and legal applicability. The recommendation’s three-file presence check is implemented; document authenticity review remains a staff responsibility.

**Evidence supporting the complied portion:** [Focused unit tests](../Suggestion_10/Tests.xml) record 2 passing tests and 18 assertions, including missing, duplicate and changed evidence blocking advancement. [Workflow_Tests.xml](../Suggestion_09/Workflow_Tests.xml) records a passing PO workflow using three test uploads. The evidence is local and uses test records.

Staff save a draft, open Supporting Documents, and select a separate category for each file. The PO model checks forward status changes. The signature readiness panel also checks active, distinct, readable local files against their recorded SHA-256 hashes. Missing, duplicate and altered evidence failed the [focused checks](../Suggestion_10/Tests.xml). A PO with three test uploads advanced in the [MySQL workflow suite](../Suggestion_09/Workflow_Tests.xml). The validator checks file presence and integrity. Staff must still verify the document contents, supplier, validity and applicable requirements. This is a panel-requested rule, not a COA certification.

## Suggested Appendix P remarks

“Complied for the requested three-category checklist. PaperTrail blocks PO advancement when a qualifying PhilGEPS Certificate, Omnibus Sworn Statement or Tax Clearance attachment is missing. Local tests covered missing, duplicate, changed and complete attachment sets. Staff must still inspect the documents for authenticity, content and validity.”
