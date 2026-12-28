# Sumacot Comment 3 — OCR accuracy evidence and compliance

**Instructor’s specific comment:** “(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

**Assessment: COMPLIED for the two-sample OCR measurement.** The missing item named by this comment was empirical CER and WER. The team scanned two pilot PR samples, compared the OCR text with reference transcriptions, and saved the system’s CER/WER results for both. Because this comment sets no minimum sample size, those measured results address the specific request. The separate Suggestion 6 explicitly asks for at least 50 scans and is assessed separately.

## Results from the two sample images

The saved OCR Evaluation summary showed 2 of 2 samples compared, pooled CER of **15.40%**, pooled WER of **28.37%**, and derived character accuracy of **84.60%**. The individual displayed results were:

| Sample ID | CER | WER |
|---|---:|---:|
| PR001 | 25.19% | 36.36% |
| PR002 | 10.10% | 24.88% |
| **Two-sample summary** | **15.40%** | **28.37%** |

These figures describe the two scanned pilot samples in the table. They are not a population-wide accuracy estimate; the report keeps the conclusion at the same scope as the evidence.

## Why this comment is marked complied

Before this evaluation, the manuscript had no empirical CER or WER results. Both pilot samples now have OCR/reference comparisons and displayed error rates, which supplies the exact evidence this comment identified as missing. The 50-sample requirement belongs to Suggestion 6, not this comment, and remains separately assessed as partially complied.

The screenshots identify the documents as pilot-test samples. Their pilot status does not invalidate the calculation. The project team reports that the two sample forms were scanned before upload. The results are reported as sample measurements, not as a representative accuracy claim for all municipal PRs or scan conditions.

## Evidence supporting this assessment

- [OCR Evaluation summary screenshot](Screenshots/05_CER_WER_Results.jpg) shows 2/2 compared, pooled CER, pooled WER and derived character accuracy.
- [PR002 comparison screenshot](Screenshots/04_Text_Comparison.jpg) shows the individual CER/WER and comparison text.
- [Pilot summary](PILOT_RUN_SUMMARY.md) and [50-image archive](Pilot_PR_50.zip) document the separate larger synthetic pilot; they are not the basis for the two-sample result above.
- The [Chapter IV OCR draft](CHAPTER_IV_OCR_EVALUATION.md) should report the two-sample metrics and clearly identify the sample size and scope. Confirm that this wording has been incorporated into the final manuscript.

## Suggested Appendix P compliance/remarks

"Complied for the requested OCR measurement. Two scanned pilot PR samples were compared in PaperTrail, producing a pooled CER of 15.40% and WER of 28.37% (derived character accuracy 84.60%). The rates describe these two samples only. A separate 50-document pilot recommendation is tracked independently."
