# Sumacot Suggestion 5 — Printed document tracking

**Instructor’s specific suggestion**  
“Non-AI Procurement Tracking Barcode & QR Serialization: Generate unique, verifiable QR codes and anti-counterfeiting serial numbers on generated Purchase Requests and BAC resolutions for physical paper tracking.”

**Assessment — Partially complied.** PaperTrail generates a record-bound serial, barcode and QR lookup for saved Purchase Requests and BAC Resolutions. Local automated tests support generation and lookup. Physical print/scan verification remains outstanding, and the code detects altered values but cannot prevent an exact copy of a genuine printed code.

## Why this status is supported

**What is complied:** Generated PRs and BAC Resolutions include unique record-specific serials and QR links. The signed serial is checked against the current record, so a changed or stale code fails verification. This provides verifiable paper tracking and tamper detection for the generated code.

**Why the overall status is partial:** The code and tests support unique record-linked identifiers and detection when the identifier no longer matches the record. They cannot tell whether someone copied a valid printed QR code onto a second sheet; both copies would point to the same valid record. PaperTrail has no physical feature such as controlled secure stock that would prevent that copy, and a real print-and-phone-scan check is not documented yet. The project can support digital verification of a code, but it cannot honestly say the present feature prevents physical counterfeiting in every case.

**Evidence supporting the implemented portion:** [Focused unit tests](../Suggestion_10/Tests.xml) record checks for distinct code types, lookup, invalid numbers and stale-code rejection. The QR JavaScript was syntax checked and produced a matrix in a Node local check. No screenshot of an actual printed page scanned by a phone is in this evidence folder.

The PR and BAC Resolution templates display a Code 39 barcode, a 20-character keyed serial and a QR verification URL. The serial binds the record type, ID, display number and update timestamp to the application key. The public lookup returns a matching record number and serial without supplier details. Updates or key rotation can invalidate old codes. Copying a genuine code remains possible, so staff must compare the paper with the authorized original. [Tests](../Suggestion_10/Tests.xml) verified distinct codes, rendering, lookup and outdated-code rejection. The QR library generated a matrix in Node. A physical scan and print layout check remain pending. Use a reachable host for phone testing. A localhost URL on a phone points to that phone.

## Suggested Appendix P remarks

“Partially complied. PaperTrail generates record-specific barcodes, QR links and serial numbers for saved PRs and BAC Resolutions, and local tests confirmed matching and outdated-code lookup. Physical print/phone-scan verification is pending, and an exact copy of a genuine printed code cannot be prevented by the current software alone.”
