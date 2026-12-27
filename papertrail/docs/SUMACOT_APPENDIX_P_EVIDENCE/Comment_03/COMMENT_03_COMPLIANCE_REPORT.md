# Sumacot Recommendation 3 — OCR Accuracy Evidence and Compliance Report

## Instructor’s specific comment

“(Ch. 4 - Unmeasured OCR Accuracy) Chapter 4 contains no empirical Character Error Rate (CER) or Word Error Rate (WER) metrics for text extracted from scanned Purchase Requests.”

## Assessment: PARTIALLY ADDRESSED

PaperTrail’s local evaluation path now performs OCR on PNG/JPEG files and compares the uncorrected OCR output with a text reference. The team ran it against 50 fabricated, digitally rendered PR sample pages. This confirms that the local OCR and scoring functions can run and provides a measured clean-image pilot baseline.

It is not full compliance yet. The 50 inputs were generated digital images, not paper PRs that were printed and scanned. The reference text was generated from the same source as the sample forms and has not been independently reviewed. This can make the comparison easier than real scan testing. The pilot also does not establish performance on actual Tomas Oppus PR layouts, scanner quality, handwritten marks, stamps, skew, or field extraction. No field accuracy result is claimed.

## Pilot method and measured result

- Inputs: 50 distinct fabricated, one-page PR forms, IDs PR001–PR050.
- Form content: each page has one office-specific purpose, nine related supply or equipment lines, quantities, unit costs, computed line totals, computed grand total, and unsigned requester/approver areas.
- OCR: local Tesseract `v5.5.6.20261219`, English language, page segmentation mode 4 (PSM 4).
- Comparison: PaperTrail `OcrMetrics` Unicode-normalizes whitespace and calculates minimum edit distance against the saved reference text.
- The OCR output was not manually corrected before scoring.
- Pooled counts: 4,979 character edits / 49,855 reference characters; 2,547 word edits / 9,985 reference words.

| Measure | Pilot result | Meaning |
|---|---:|---|
| Documents processed | 50 / 50 | All generated sample pages were run |
| CER | 9.99% | Character substitutions, deletions, and insertions per reference character |
| Derived character accuracy | 90.01% | 100% minus CER; applies only to this pilot set |
| WER | 25.51% | Word substitutions, deletions, and insertions per reference word |
| Field extraction accuracy | Not measured | No verified field-level extraction comparison was run |

The generated files and original uncorrected outputs are in `Pilot_PR_50.zip`. `pilot-results.json` records the engine, pooled counts, and per-document values. The zipped `inventory.csv` identifies each sample. All are marked fabricated/pilot-only and not for official procurement use.

## Where to find and view the sample files

Project folder: `storage/app/private/ocr-evaluation/pilot-fabricated-50/`

- `scans/PR001.png` through `scans/PR050.png` — openable sample page images.
- `references/PR001.txt` through `references/PR050.txt` — generated comparison text.
- `expected/PR001.json` through `expected/PR050.json` — expected key field values; not a field-accuracy result.
- `outputs/PR001.txt` through `outputs/PR050.txt` — uncorrected Tesseract output.
- `inventory.csv` — file and sample inventory.
- `pilot-results.json` — pooled and per-document measured rates.

The shareable evidence archive is `docs/SUMACOT_APPENDIX_P_EVIDENCE/Comment_03/Pilot_PR_50.zip`. To view a PNG, open File Explorer and paste the project folder path, then open `scans` and choose a file. The first line on every sample says “PILOT TEST ONLY / FABRICATED DATA / NO OFFICIAL USE.”

## Instructor review: local demonstration

1. Start PaperTrail locally and sign in with a System Administrator account that can open **AI Center → OCR Evaluation**.
2. Open `http://127.0.0.1:8000/admin/ocr-evaluation`.
3. Select a fresh sample such as `PR002.png` from the private `scans` folder. Enter ID `PR002`, select **Clear**, check the permission box, and save the sample.
4. Click **Run local OCR**. Confirm the screen shows the Tesseract engine version, PSM 4, and uncorrected recognized text.
5. Select `references/PR002.txt`, confirm it belongs to the sample, and click **Compare text**. Show the resulting CER and WER with the original output and reference visible.
6. Show the 50-document pooled result in `PILOT_RUN_SUMMARY.md` and provide the archive. The UI demonstration is one document at a time; archived pilot results cover all 50.

## Screenshots to capture

- **E.3.1 — Fabricated PR Sample:** show one complete page and its pilot-only banner.
- **E.3.2 — PaperTrail OCR Run:** show PR002 selected, OCR engine/version, and raw OCR result.
- **E.3.3 — OCR Comparison:** show the reference, uncorrected OCR text, CER and WER.
- **E.3.4 — Fifty-Page Pilot Summary:** show the 50 processed count, pooled CER/WER, and synthetic-image limitation in `PILOT_RUN_SUMMARY.md`.

Do not use screenshots containing real personal or confidential procurement information.

## Suggested Appendix P Compliance/Remarks

“Partially addressed. PaperTrail’s local OCR evaluator was tested on 50 fabricated, digitally rendered PR sample forms. Using Tesseract v5.5.6.20261219 (English, PSM 4), the pooled pilot results were CER 9.99%, WER 25.51%, and derived character accuracy 90.01%. These results apply only to the generated pilot images. They do not establish accuracy on physically scanned or actual municipal Purchase Requests. The reference transcriptions were generated from the same source as the sample forms and require independent review. Field extraction accuracy was not measured.”

## Next step before claiming full compliance

Ask the instructor whether the fabricated pilot set is acceptable for this recommendation. If scanned documents are required, print and scan the samples or use authorized PRs, preserve scan settings and originals, have reviewers independently verify references, then rerun and report the results. Do not describe the current PNGs as scanned documents or the current references as independently verified.
