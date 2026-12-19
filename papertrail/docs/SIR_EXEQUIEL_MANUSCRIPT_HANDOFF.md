# Sir Exequiel's Recommendations - Manuscript Handoff

**Prepared:** December 19, 2026  
**Scope:** System changes for automatic signatory selection, form guidance, and request rate limits. This report does not edit the manuscript.

## 1. Automatic signatory selection

PaperTrail already uses existing user accounts and role assignments to fill printed signatory names in supported forms. The actual signature remains a separate user action; this update does not sign on anyone's behalf.

The Purchase Request fallback lookup now uses a name only when it finds exactly one active eligible account for the relevant office or role. When it finds none or more than one, submission is blocked with a message to confirm the signer account. Explicitly configured account IDs still take priority. The BAC Secretariat PR signer fallback follows the same single-match rule.

This prevents the system from silently selecting the first of several people with the same eligible role. The exact configured signer still needs to be kept current in the user and role setup.

## 2. Input placeholders

Clear prompts were added to blank fields in the PR, PPMP, APP, RFQ, Abstract, PO, and Inspection and Acceptance forms, including their office and BAC Secretariat versions where applicable. Prompts describe the expected entry, for example: Enter item description, Enter quantity, Enter unit cost, and Enter procurement purpose. Automatically calculated fields are labeled accordingly.

The prompts do not replace field labels, validation, or existing values. They are guidance shown only when an editable field is blank. Dates retain their existing date controls.

## 3. Request rate limits

Laravel request limits now cover sensitive form submissions:

- Login and password recovery: 5 submissions per minute per IP and account identifier.
- Public supplier signing: 10 submissions per minute per IP and token.
- Authenticated write actions (POST, PUT, PATCH, DELETE): 60 per minute per user and route.
- Document autosave writes: 120 per minute per user and route, to allow normal repeated saves.

Existing RFQ response limits and stricter endpoint-specific limits remain in place. Exceeding a limit returns HTTP 429 and a `Retry-After` header. These are application-level protections; they are not a penetration test or proof of legal compliance.

## Files changed for these recommendations

- `app/Http/Kernel.php`
- `app/Http/Middleware/ThrottleSensitiveWrites.php`
- `app/Providers/RouteServiceProvider.php`
- `app/Services/Bacsec002PrSignatoryRoutingService.php`
- `app/Services/EndUserPrSignatoryRoutingService.php`
- `routes/web.php`
- `public/css/document-forms.css`
- `public/css/purchase-order.css`
- `resources/views/annual-procurement-plans/partials/form.blade.php`
- `resources/views/annual-procurement-plans/partials/item-row.blade.php`
- `resources/views/bac-secretariat/abstracts/partials/abstract-excel-form.blade.php`
- `resources/views/bac-secretariat/po/partials/purchase-order-form.blade.php`
- `resources/views/bac-secretariat/purchase-orders/partials/purchase-order-excel-form.blade.php`
- `resources/views/bac-secretariat/rfqs/partials/rfq-excel-form.blade.php`
- `resources/views/head-office/abstracts/partials/abstract-excel-form.blade.php`
- `resources/views/head-office/inspection/create.blade.php`
- `resources/views/head-office/inspection/partials/field.blade.php`
- `resources/views/head-office/inspection/show.blade.php`
- `resources/views/head-office/po/partials/purchase-order-form.blade.php`
- `resources/views/head-office/ppmp/_official-form.blade.php`
- `resources/views/head-office/pr/_form.blade.php`
- `resources/views/head-office/pr/_sheet.blade.php`
- `resources/views/head-office/purchase-orders/partials/purchase-order-excel-form.blade.php`
- `resources/views/head-office/rfqs/partials/rfq-excel-form.blade.php`
- `resources/views/ppmps/partials/official-form.blade.php`
- `tests/Feature/OfficeDocumentPreparerTest.php`
- `tests/Feature/ProcurementFormPlaceholderTest.php`
- `tests/Feature/SensitiveWriteRateLimitTest.php`

## Tests actually run

| Test file | Result |
| --- | --- |
| `tests/Feature/OfficeDocumentPreparerTest.php` | Passed: 11 tests, 27 assertions |
| `tests/Feature/ProcurementFormPlaceholderTest.php` | Passed: 4 tests, 31 assertions |
| `tests/Feature/SensitiveWriteRateLimitTest.php` | Passed: 5 tests, 161 assertions |
| `tests/Feature/AppSignatoryNamesTest.php` | Passed: 3 tests, 10 assertions |
| `tests/Feature/PurchaseOrderSignatureWorkflowTest.php` | Passed: 1 test, 8 assertions |
| `tests/Unit/ManualDocumentNameFieldsTest.php` | Not fully passing: 5 tests, 27 assertions, 2 failures (details below) |

The older manual-name test still fails in two places: it expects editable name inputs in the Inspection report even though the current report uses the existing signer display/workflow, and it expects an Abstract draft to retain a manually entered chair name when no matching active role account is configured. These assertions were not changed. The PPMP placeholder assertion in that test now passes. Review those expected behaviors with the project team before treating that older test file as fully resolved.

`git diff --check` completed without reporting whitespace errors. The feature tests verify rendered form hints and allowed/excessive request counts for login, password recovery, a route using the supplier-signing limiter, and authenticated writes. They also confirm the real supplier-signing endpoint is configured with its dedicated limiter. No browser-based load test, external security test, or production deployment test was performed.

## Remaining checks and limits

- Confirm the per-minute thresholds with the LGU and observe normal usage, especially repeated form saves by the same user.
- Ensure each signatory role has one correct active account configured. The fallback intentionally blocks ambiguous role/office matches; it does not decide who should sign.
- Confirm all saved document templates and browser pages use the updated editable form markup; a pre-existing saved HTML snapshot may need to be reopened or regenerated to show new blank-field prompts.
- The unit-test failures above need a team decision about whether old manual names should remain visible without an active account and whether inspection signers should ever be directly editable.
- The rate-limit tests are not a security penetration test. No claim is made about SQL injection, IDOR, or deployment-level protection.

## Suggested Chapter IV wording

> The system was updated to display signatory names from configured active user accounts and role assignments on supported procurement forms. The system does not apply signatures automatically. Purchase Request signer fallback now requires one unambiguous active account for the designated office or role; a missing or ambiguous match blocks submission and prompts account configuration. Automated feature tests for Purchase Request signer routing and signatory-name display passed (14 tests, 37 assertions).

> Descriptive prompts were added to blank fields in supported procurement forms. Automated rendering tests checked Purchase Request, PPMP, APP, Purchase Order, Inspection and Acceptance, RFQ, and Abstract fields and confirmed saved example values remained visible, including blank rows appended to an older saved RFQ template (4 tests, 31 assertions). The prompts guide data entry and do not replace labels or validation.

> Request throttling was added for login, password recovery, supplier signing, and authenticated write actions. Automated tests confirmed requests within the tested limits were accepted and requests beyond those limits returned HTTP 429 (5 tests, 161 assertions). The real supplier-signing endpoint was also checked for its dedicated limiter. These results demonstrate the tested application behavior; they do not constitute an external security assessment.

Use only the final paragraph if the Chapter IV evaluation section is meant to report system tests. Do not present these results as proof of compliance with procurement law or as penetration-test findings.
