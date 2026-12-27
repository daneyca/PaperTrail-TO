# Sumacot — Comment 03

**Instructor’s specific comment:** “(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

**Assessment: PARTIALLY ADDRESSED.**

PaperTrail’s local OCR evaluator was connected to Tesseract and run on 50 fabricated, digitally rendered Purchase Request sample pages. The pooled result was **CER 9.99%**, **WER 25.51%**, and **derived character accuracy 90.01%**. These are measured results for the pilot images only. They are not results from 50 physically scanned or authorized municipal PRs. The references were generated from the same source used to create the sample forms and have not yet been independently checked. Field extraction accuracy was not measured.

The comment remains partially addressed because it asks for OCR accuracy on scanned Purchase Requests. These results show that the feature and scoring path can run, but clean generated images do not represent scanner blur, skew, paper marks, or actual PR layouts. Before claiming full compliance, confirm with the instructor whether fabricated forms are acceptable; if scanned documents are required, print and scan the samples, independently verify each reference, and rerun the comparison.

See [detailed report, demonstration steps, and screenshot checklist](COMMENT_03_COMPLIANCE_REPORT.md), [50-page pilot summary](PILOT_RUN_SUMMARY.md), and [Chapter IV draft](CHAPTER_IV_OCR_EVALUATION.md).
