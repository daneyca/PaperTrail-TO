# Sir Fhel manuscript handoff

This note covers only Sir Fhel’s two recommendations. Use it when updating the manuscript or when giving this part of the project to ChatGPT. It does not include Sir Sumacot’s recommendations.

## Sir Fhel’s comments

1. **Some procurement document numbers should be assigned automatically.** Sir Fhel meant the PR, RFQ, PO, and other documents that need official numbers. Staff should not type the next number by hand.
2. **Names should already appear on papers that need signatures.** PaperTrail should use the name of the person assigned to the signing role, including the Mayor, so staff do not have to type signer names on each document.

## What changed in PaperTrail

### Automatic document numbers

The system now assigns numbers automatically for PRs, RFQs, POs, APPs, and Supplemental APPs. The number is reserved as part of saving or issuing the document, so staff cannot choose the next number by typing it into the form.

- PR numbers use the fund code, year, month, and a running number. Examples are `101-2026-12-001` for General Fund, `401-2026-12-001` for Trust Fund, and `221-2026-12-001` for Special Fund.
- RFQ numbers use `RFQ-YYYY-###`, for example `RFQ-2026-001`.
- PO numbers use the same fund-based format style as PR numbers. The current system assigns a separate PO sequence.
- APP and Supplemental APP examples are `APP-2026-0001` and `SAPP-2026-001`.
- BAC Resolutions, Abstracts, and Inspection and Acceptance reports do not receive a separate official number under the instructions given. They use their PaperTrail tracking number.
- PaperTrail tracking numbers start with `PT`, identify the document type, and include the year. Examples are `PT-PR-2026-0001`, `PT-RFQ-2026-0001`, and `PT-PO-2026-0001`. A tracking number is a system reference. It is different from an official procurement document number.

**One point needs confirmation before the manuscript describes the PO rule as final.** Sir Fhel said the PO should be “the same as the PR.” PaperTrail currently uses the PR-style fund format but gives POs their own sequence. Confirm whether he meant the same format or the exact same number as the PR.

### Signer names

PaperTrail now fills the printed signer name from the account assigned to the signing role. The Mayor’s printed name is set to **Rod Ivan Cuares Pano**. For other accounts that show only an office or role, the LGU must enter the person’s full name once under **Admin → Users → Edit → Name printed on documents**. Where staff choose from several eligible people, they choose the signer’s account and the printed name follows that choice.

The assigned person still has to sign the document. PaperTrail does not sign for the person. Signed records keep the name stored with the signature at the time of signing.

## Suggested manuscript wording

Use this draft after confirming the PO number rule with the LGU:

> “PaperTrail automatically assigns procurement document numbers when the applicable document is issued or saved. Purchase Request numbers use the fund code, year, month, and a running sequence. RFQ numbers follow the format RFQ-year-sequence. Purchase Orders use a fund-based number format. The system also assigns a PaperTrail tracking number to help users find each record. The formats for Purchase Requests, RFQs, and Purchase Orders were configured from the numbering rules provided for the project. The LGU should confirm that these formats match its official numbering procedure.”

> “For documents that need signatures, PaperTrail fills the printed name from the account assigned to the signer’s role. The Mayor’s name is stored in the assigned account. Other office or role accounts need the signer’s name entered once in the account settings. The signer then completes the signature in PaperTrail.”

If the LGU confirms that the PO reuses the exact PR number, change the PO sentence to say that the PO carries the same number as its PR. If the LGU confirms that POs have their own series, state that instead.

## Where to update the manuscript

- **Chapter 3, system design or features** should explain how numbers are assigned and how signer names are filled from role accounts.
- **Chapter 4, testing or results** should report tests showing that users cannot replace automatically assigned numbers and that the selected signer’s saved name appears on the document.
- **Limitations or recommendations** should mention the final PO numbering interpretation if it is still awaiting LGU confirmation, and the one-time name setup required for generic office accounts.

Do not claim that the number formats have official LGU or COA approval unless that confirmation is documented. Do not claim that every signer profile is already complete until the LGU has filled in and reviewed the remaining office-account names.
