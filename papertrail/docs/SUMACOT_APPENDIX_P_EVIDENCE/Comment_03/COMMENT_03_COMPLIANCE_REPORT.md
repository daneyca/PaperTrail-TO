# Mr. Junnie Ryh M. Sumacot — Comment 03

“(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

**Panel recommendation**  
Quantify OCR performance by testing at least 50 scanned procurement documents to report exact character accuracy and field extraction rates.

## Assessment

**PARTIALLY ADDRESSED.** The researchers prepared and checked the evaluation method. The requested empirical measurements remain outstanding. The local build accepts scans, reads stored text and supports some embedded PDF text. It has no identified operational image recognition step. Counting those other sources as OCR would misrepresent what the study measured.

## Actions and evidence

The project now includes private inventory, reference and field templates and an offline scoring command. It compares independently verified text with original recognition output, pools edit counts, and reports field matches, failures and scan quality separately. Local inspection found no authorized PR dataset. The empty inventory produced an incomplete result with zero documents scored. Four software tests passed with 23 assertions using artificial inputs. No empirical percentage is available.

| Evidence | Purpose |
|---|---|
| [Inspection and guide](OCR_INSPECTION_AND_GUIDE.md) | Code paths, limitations, data preparation and screenshot checklist |
| [Software verification](Software_Verification.txt) | Recorded PHPUnit output and empty inventory check |
| [Chapter IV draft](CHAPTER_IV_OCR_EVALUATION.md) | Proposed methodology, measures and pending results |

Created app/Console/Commands/EvaluateOcr.php, app/Services/Research/OcrMetrics.php, tests/Unit/OcrResearchTest.php, this report and the three evidence files listed above. Updated .gitignore, the folder’s Compliance_Report.md and docs/SUMACOT_COMPLIANCE_REPORT.md. The private templates and run files reside under storage/app/private/ocr-evaluation/. The manuscript itself has not been edited.

## Remaining requirements and Chapter IV revision

Confirm an operational PaperTrail scan recognizer and capture full, uncorrected outputs with documented settings. Obtain at least 50 distinct authorized scanned PRs, independently verified text and eligible field values. Run the comparison and review missing data and failure counts. Add the actual tables and redacted evidence to Chapter IV and the appendix. Until then, describe the study as pending.

## Appendix P action taken

Partially addressed. The researchers inspected PaperTrail’s document processing and verified a private tool for measuring character, word and field errors. The inspected build lacks an operational scan recognition step. Measurements on at least 50 authorized scanned Purchase Requests remain pending.
