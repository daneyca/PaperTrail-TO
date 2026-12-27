# OCR Pilot Run Summary — Comment 03

**Run:** 50 fabricated digital PR sample pages (PR001–PR050)

**OCR engine:** Tesseract v5.5.6.20261219, English, PSM 4

**Pooled measures:**

- CER: 9.99% (4,979 edits / 49,855 reference characters)
- WER: 25.51% (2,547 edits / 9,985 reference words)
- Derived character accuracy: 90.01%
- Field extraction accuracy: Not measured

These are actual OCR and scorer results for the 50 generated PNG pages. The forms are fabricated and were digitally rendered. They were not physically printed and scanned. Their text references were generated from the same source and have not been independently verified. Treat this as a synthetic-image pilot only, not proof of performance on municipal scanned PRs.

Raw output for each page is in the archive’s `outputs/` folder. The full result JSON is `pilot-results.json`; it contains per-document counts and pooled results.
