# OCR Performance Evaluation

## Evaluation objectives

The proposed evaluation measures character and word recognition errors and the proportion of eligible Purchase Request (PR) fields extracted correctly. These measures address recognition quality independently of questionnaire ratings.

## Dataset and sampling procedure

The pilot dataset contains 50 distinct fabricated Purchase Request forms rendered as PNG images. Each has a draft transcription and expected field values generated from the same source. File checks confirmed 50 unique images and consistent item and document totals. Independent verification remains pending. The images have not been physically scanned or processed by an OCR engine. No CER, WER or field accuracy result is available.

The target is at least 50 distinct authorized scanned PRs. Each PR will contribute one observation regardless of its page count. Reviewers will document the sampling period, selection method and exclusions, check for rescans, and classify the least legible page as Clear, Fair or Poor using the study guide. The sample distribution will follow the available records.

## Reference transcription procedure

Two reviewers will transcribe the same printed text independently before seeing recognition output. They will preserve spelling, punctuation and numeric formatting and reconcile discrepancies against the scan. They will verify expected fields separately. Unresolved documents will remain in the inventory with the reason for exclusion.

## OCR testing environment

Inspection and software checks used local PHP 8.1.10 and Laravel 10.50.2. The inspected version reads stored text and extracts some embedded PDF text. Its image handler returns an empty placeholder. An operational scan recognizer, its version and recognition settings could not be established. A private command was implemented to score archived outputs. A future evaluation must identify the recognition build, settings, hardware, run dates and measured processing times.

## Text normalization procedure

The scorer applies Unicode NFC, collapses runs of whitespace to one space and removes surrounding spaces on both sides. It preserves case, spelling, numbers, decimal points, currency symbols and punctuation. Characters are Unicode code points after normalization. Words are whitespace-separated tokens. The scorer uses minimum Levenshtein edit distance. Ties favor substitution, then deletion, then insertion.

## Character Error Rate

CER (%) = 100 × (character substitutions + deletions + insertions) / reference characters.

Derived character accuracy (%) = 100 − CER. Insertions can make CER exceed 100% and the derived score negative. This score is an edit-based measure and does not estimate the probability that an individual character is correct.

## Word Error Rate

WER (%) = 100 × (word substitutions + deletions + insertions) / reference words.

Overall rates use summed errors divided by summed reference counts. Each scan quality group uses the same pooling method. A documented failure or empty output counts as deletion of all reference units. Missing files and empty references are logged separately. Reports retain any text score when field data are incomplete.

## Field extraction accuracy

Field accuracy (%) = 100 × correct fields / eligible expected fields. The scorer compares normalized strings exactly. Wrong and missing values remain in the denominator. Unexpected values are reported separately. No rate is defined for zero eligible fields. The supported metadata keys cover document number, date, fiscal year, office, supplier, total amount, procurement mode, purpose or title and source document number. Only applicable values demonstrably extracted from the scan qualify. The inspected metadata schema provides no separate line-item description, quantity, unit or unit cost extraction. Reviewers must exclude context-derived results from accuracy claims.

## Actual results and tables

**Empirical results pending.** The inventory check found zero study documents. Four software tests passed with 23 assertions using artificial inputs. These tests checked the calculation and reporting software.

| Measure | Observed study result |
|---|---|
| Distinct PRs evaluated | 0 of at least 50 |
| CER, WER and derived character accuracy | Unavailable |
| Field accuracy and eligible counts | Unavailable |
| Scan quality distribution and extraction failures | No study runs |

## Interpretation of findings

The software checks support the calculation procedure. The available evidence cannot establish how accurately PaperTrail reads scanned PRs.

## Limitations

No authorized paired scans and verified references, traceable raw OCR outputs or independent field comparisons were available. A metadata confidence score or successful attachment upload cannot establish recognition accuracy.

## Implications for PaperTrail

The study requires a documented scan recognition workflow that preserves original output before metadata processing. The researchers should report the actual sample, configuration, per-document and pooled results, scan quality breakdown, field coverage and failures before drawing conclusions about recognition quality.
