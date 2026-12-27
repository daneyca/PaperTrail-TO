# Chapter IV — OCR Accuracy Evaluation (Draft for review)

## Evaluation procedure

A pilot OCR run used 50 fabricated Purchase Request forms (PR001–PR050). The forms were digitally rendered as PNG images and contained office-specific purposes, nine related items, quantities, unit costs, and calculated totals. The local OCR engine was Tesseract v5.5.6.20261219 using English and page segmentation mode 4. PaperTrail compared the original, uncorrected OCR output with a text reference using character error rate (CER) and word error rate (WER).

The pooled synthetic-image pilot result was CER 9.99% (4,979 character edits among 49,855 reference characters), WER 25.51% (2,547 word edits among 9,985 reference words), and derived character accuracy 90.01%. Field extraction accuracy was not measured.

## Limitation and interpretation

The 50 forms were fabricated and digitally rendered; they were not physical PRs scanned from paper. Their reference text was generated from the same source as the forms and has not been independently verified. The results therefore describe a clean synthetic-image pilot and must not be generalized to actual municipal PR scans. They do not measure performance under print/scan blur, skew, handwriting, stamps, or other paper artifacts. The 25.51% WER also indicates that recognized words still require human review. Further evaluation using printed-and-scanned forms or authorized scanned PRs, independently checked references, and field-level comparisons is needed before making a claim about real PR accuracy.

**Use note:** This is draft text for the manuscript. Keep the recommendation marked partially addressed until the instructor accepts the sample method and scan-based evidence is collected.
