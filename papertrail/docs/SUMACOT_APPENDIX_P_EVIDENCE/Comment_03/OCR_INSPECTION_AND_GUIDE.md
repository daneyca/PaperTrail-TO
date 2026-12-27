# PaperTrail OCR inspection and demonstration guide

## What is implemented locally

- The admin-only OCR Evaluation page accepts PNG/JPEG files for local recognition and PDF files for comparison with supplied OCR text.
- PNG/JPEG recognition uses the locally installed Tesseract engine, English language, and PSM 4.
- The original OCR output is retained without manual correction and can be compared with a UTF-8 text reference.
- The comparison calculates character error rate (CER) and word error rate (WER). It does not automatically extract or validate every PR field.
- Scans, reference text, and outputs are stored in the private per-admin OCR evaluation workspace. The pilot archive contains separately generated sample pages and their pilot run outputs.

## Relevant implementation files

| File | Role |
|---|---|
| `app/Services/Research/LocalTesseract.php` | Checks local Tesseract and runs PNG/JPEG recognition |
| `app/Services/Research/OcrMetrics.php` | Normalizes and calculates CER/WER |
| `app/Http/Controllers/Admin/OcrEvaluationController.php` | Saves and authorizes scans and comparison records |
| `resources/views/admin/ocr/index.blade.php` | Admin OCR upload, recognition, and comparison form |
| `routes/web.php` | Admin-protected OCR Evaluation route |

## Demonstrate one sample in the app

1. Start PaperTrail locally and sign in as System Administrator.
2. Open **AI Center → OCR Evaluation** (`http://127.0.0.1:8000/admin/ocr-evaluation`).
3. From `storage/app/private/ocr-evaluation/pilot-fabricated-50/scans`, upload a sample not already in that account’s workspace, for example `PR002.png`. Use ID `PR002`, select **Clear**, and check the permission confirmation.
4. Save the scan and click **Run local OCR**.
5. Compare against the matching file in `references/PR002.txt`.
6. Capture the engine version, original output, reference, CER and WER. Do not correct the OCR output before comparison.

Each account’s UI workspace is separate. If an ID was already saved in that account, use another unused sample ID.

## 50-page pilot files

`storage/app/private/ocr-evaluation/pilot-fabricated-50/` contains 50 digitally rendered pilot pages, generated references, expected field values, uncorrected OCR outputs, inventory, and results. The shareable archive is `docs/SUMACOT_APPENDIX_P_EVIDENCE/Comment_03/Pilot_PR_50.zip`.

The 50-page pilot result is CER 9.99%, WER 25.51%, and derived character accuracy 90.01% using Tesseract v5.5.6.20261219 (English, PSM 4). These generated images are not physically scanned paper forms. Their reference text was generated from the same source and has not been independently checked. Field extraction accuracy was not measured. See `COMMENT_03_COMPLIANCE_REPORT.md` before presenting or interpreting these numbers.

## Evidence capture

- Sample page with the “PILOT TEST ONLY / FABRICATED DATA / NO OFFICIAL USE” banner.
- OCR Evaluation page showing the saved sample and engine version.
- Comparison view showing the original OCR output, reference, CER, and WER.
- `PILOT_RUN_SUMMARY.md` and `Pilot_PR_50.zip` for the full 50-page pilot.

Do not describe the synthetic-image result as accuracy on scanned municipal PRs. Ask the instructor whether fabricated pages satisfy the pilot method. If physical scans are required, print and scan the pages or use authorized PR scans, independently verify references, and run a new evaluation.
