# Sumacot — Comment 03

“(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

## Assessment

**PARTIALLY ADDRESSED.**

## Why the assessment is partial

The pilot dataset contains 50 distinct fabricated Purchase Request forms rendered as PNG images. Each has a draft transcription and expected field values generated from the same source. File checks confirmed 50 unique images and consistent item and document totals. Independent verification remains pending. The images have not been physically scanned or processed by an OCR engine. No CER, WER or field accuracy result is available.

The team prepared a private evaluation tool and verified its calculations with four software tests and 23 assertions. The inspected system accepts scans and can read previously stored text. Its image handler does not perform optical recognition. The available study records also lack the authorized PR scans and independently verified transcriptions needed for comparison.

The software checks establish that the team can calculate error rates once genuine outputs are available. No PR was scored. Reporting recognition accuracy now would overstate the evidence. The remaining work is to document the actual recognition workflow and evaluate at least 50 distinct authorized PRs, including eligible fields.

[Detailed report and Appendix P remarks](COMMENT_03_COMPLIANCE_REPORT.md)
