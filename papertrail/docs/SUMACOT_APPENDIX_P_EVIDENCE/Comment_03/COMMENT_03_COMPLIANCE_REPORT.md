# Sumacot — Comment 3 evidence and Appendix P remarks

**Instructor’s specific comment:** “(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

**Assessment: COMPLIED for the two-sample OCR measurement.** The missing item named by this comment was empirical CER and WER. The team scanned two pilot PR samples, compared the OCR text with reference transcriptions, and saved the system’s CER/WER results for both. Because this comment sets no minimum sample size, those measured results address the specific request. The separate Suggestion 6 explicitly asks for at least 50 scans and is assessed separately.

## Two-sample OCR results

PaperTrail’s OCR Evaluation summary displayed 2 of 2 samples compared, pooled CER of **15.40%**, pooled WER of **28.37%**, and derived character accuracy of **84.60%**.

| Sample ID | CER | WER |
|---|---:|---:|
| PR001 | 25.19% | 36.36% |
| PR002 | 10.10% | 24.88% |
| **Pooled two-sample result shown by the system** | **15.40%** | **28.37%** |

The system compared the unedited OCR output with the verified text entered for each sample. These figures describe the two scanned pilot samples in the table; the report keeps its conclusion at the same scope as the evidence.

## Why Comment 3 is complied

The comment identified the absence of empirical OCR metrics. CER and WER are now measured, displayed and documented for both sample PR images. This supplies the requested metric evidence because the comment sets no sample-size threshold. The 50-document requirement belongs to Suggestion 6 and is not used to determine this comment’s status.

The images are marked as pilot samples in the evidence screenshots. Their sample status is disclosed. The project team reports that the forms were scanned before upload. The measurements support OCR metrics for those samples; they do not establish performance across a representative population or all scanner conditions.

## Evidence on file

- [OCR Evaluation summary](Screenshots/05_CER_WER_Results.jpg) shows 2/2 compared, pooled CER, WER and derived character accuracy.
- [PR002 comparison](Screenshots/04_Text_Comparison.jpg) shows its individual CER/WER and compared text.
- The [50-image pilot archive](Pilot_PR_50.zip) and [pilot summary](PILOT_RUN_SUMMARY.md) are additional evidence for the separate Suggestion 6. They are not the source of the two-sample values above.
- [Chapter IV draft](CHAPTER_IV_OCR_EVALUATION.md) contains wording to update. Confirm that the final manuscript reports the two-sample results and scope.

## Suggested Appendix P compliance/remarks

“Complied for the requested OCR measurement. Two scanned pilot PR samples were compared in PaperTrail. The system displayed pooled CER of 15.40% and WER of 28.37%, with derived character accuracy of 84.60%. These rates describe the two evaluated samples only. The separate 50-document pilot recommendation is tracked independently.”
