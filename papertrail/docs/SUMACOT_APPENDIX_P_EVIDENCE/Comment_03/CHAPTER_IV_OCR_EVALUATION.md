# Chapter IV — OCR Accuracy Evaluation (Draft for review)

## Evaluation procedure

The project team scanned two pilot Purchase Request sample forms, PR001 and PR002, and uploaded the resulting images to PaperTrail’s OCR Evaluation module. The module compared the OCR output with the reference transcription for each sample and reported character error rate (CER) and word error rate (WER). The OCR engine shown in the saved PR002 comparison was Tesseract v5.5.6.20261219, English, page segmentation mode 4.

The system summary showed two of two samples compared. PR001 had CER 25.19% and WER 36.36%. PR002 had CER 10.10% and WER 24.88%. The pooled two-sample summary displayed CER 15.40%, WER 28.37%, and derived character accuracy 84.60%.

## Interpretation and limitation

These are measured results for the two scanned pilot samples only. They show that the OCR evaluation function was used to calculate character- and word-level errors, addressing the absence of empirical OCR metrics noted by the panel. They do not establish expected accuracy for every Purchase Request or every scan condition. The sample images are marked for pilot use and should not be presented as official procurement records.

The separate Sumacot Suggestion 6 requests a 50-document evaluation. That recommendation is tracked independently. Do not use the two-sample rates as results for the 50-image pilot, and do not combine rates from different sample sets.

## Suggested Chapter IV wording

“The OCR Evaluation module was used to compare two pilot Purchase Request sample images with their reference transcriptions. The system displayed a pooled character error rate (CER) of 15.40% and word error rate (WER) of 28.37%, with derived character accuracy of 84.60%. PR001 produced CER 25.19% and WER 36.36%, while PR002 produced CER 10.10% and WER 24.88%. These results describe the two evaluated pilot samples and are not a general accuracy guarantee for all municipal Purchase Requests.”

Before final submission, verify that the screenshot values and sample IDs match the saved OCR Evaluation records, and use the proper description of how the image files were produced.
