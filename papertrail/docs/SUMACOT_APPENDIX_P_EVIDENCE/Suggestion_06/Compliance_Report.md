# Sumacot Suggestion 6 — OCR measurement

**Instructor’s specific suggestion**  
“Quantify OCR performance by testing at least 50 scanned procurement documents to report exact character accuracy and field extraction rates.”

**Assessment — Partially complied.**

## Why this status is supported

**What is complied:** The team processed 50 distinct fabricated PR image files through the OCR pilot and calculated a character-level result plus field-extraction agreement. The report contains exact counts and formulas, so the measurement portion is documented rather than described only as a feature.

**Why the overall status is partial:** The 50-image exercise shows that the team can run OCR and calculate character and selected-field agreement on its fabricated pilot forms. It does not show how PaperTrail performs on 50 physical scans: the images were digitally rendered, and the reference text was generated with the pilot data rather than independently checked by a procurement reviewer. That distinction matters because paper condition, skew, stamps, handwriting, and scan quality can change OCR results. The measured pilot figures are valid for this dataset, but presenting them as performance on real scanned PRs would mislead the instructor. A physical-scan set with independently verified reference text is the remaining evidence.

**Evidence supporting the measured portion:** [Field_results.csv](Field_results.csv) lists per-image values for all six selected fields. The [pilot summary](../Comment_03/PILOT_RUN_SUMMARY.md) documents the 50-image set and OCR comparison. The recorded values in this report are reproducible with `node tools/score-pilot-fields.mjs`.

The team rescored existing Tesseract outputs for 50 distinct fabricated PR images. After trimming and collapsing whitespace, 4,979 edits across 49,855 reference characters gave 90.0130% derived character accuracy. Six fixed-label fields each matched 50/50 references. These were PR number, date, office, fiscal year, total amount and purpose. Overall field agreement was 300/300 (100%). The field checks exclude line items. [Per-page results](Field_results.csv) use 1 for a match and 0 for a mismatch. Reproduce with node tools/score-pilot-fields.mjs. The [original pilot](../Comment_03/PILOT_RUN_SUMMARY.md) used digitally rendered PNGs with generated references. Testing physical scans with independently checked references remains outstanding.

For a future physical-scan pilot, use the blank [50-sample intake pack](../Comment_03/Physical_Scan_Pilot_50/README.md) and [sample register](../Comment_03/Physical_Scan_Pilot_50/Sample_Register.csv). These are preparation files only and do not add to the current sample count.

## Suggested Appendix P remarks

“Partially complied. The 50 digitally rendered fabricated PR images yielded 90.01% derived character accuracy and 100% exact agreement on six selected fields. Physical scans and independent review of the reference text remain outstanding, so these results do not establish performance on real scanned forms.”
