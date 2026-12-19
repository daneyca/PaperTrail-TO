# Supplier quotation confidentiality · Recommendation 6

On 19 December 2026, Codex ran the PaperTrail RFQ supplier response tests at the project user's request. **All 13 tests passed.** PHPUnit recorded 338 assertions, zero failures, zero errors and zero skipped tests. The six confidentiality checks described below used sample supplier quotations in a fresh local MySQL database. [Original PHPUnit results](phpunit-results.xml)

## Access rules in place before testing

The staff review page checks the user's role and assignment to the RFQ. It also checks that the quotation belongs to that RFQ. The supplier page uses the private invitation to select one quotation and checks whether the invitation has expired or been cancelled. [Staff access rules](../../../app/Services/RfqSupplierWorkflowService.php) · [Staff quotation controller](../../../app/Http/Controllers/RfqSupplierResponseController.php) · [Supplier quotation controller](../../../app/Http/Controllers/PublicRfqResponseController.php)

## Observed results

| Check | What happened |
| --- | --- |
| SQL injection protection at invitation | A supplier name resembling a database command was saved as ordinary text. The original invitation and the new invitation both remained on the RFQ. |
| Database lookups | For an ordinary supplier name containing an apostrophe and for a private link lookup, the application sent the lookup values separately from the SQL statements. The expected supplier page opened. |
| Quotation matched to its RFQ (IDOR) | A quotation paired with a different RFQ returned “Not found” (404) for viewing, reviewing and cancelling. Its status stayed pending. |
| Two submitted supplier receipts | Each receipt showed its own sample unit price and private note. Neither receipt contained the other supplier's price or note. |
| Staff in the same office | The assigned preparer saw the submitted price, total and note. Another preparer could open the general RFQ page, which omitted those details and the private link. Opening the quotation itself returned “Forbidden” (403) and contained none of the tested price, total or note. |
| Supplier invitation validity | An unknown invitation returned “Not found” (404). Expired and cancelled invitations returned “Gone” (410) for both viewing and submitting. |

These results cover digital RFQ invitations, receipts and staff review pages on the local application. The assigned preparer could read a quotation after submission while its invitation was still valid. Secrecy until a formal bid opening, uploaded quotation files and the deployed server remain outside this result.

## Run record

| Item | Recorded value |
| --- | --- |
| Time in the Philippines | 19 December 2026, 07:07:37 to 07:08:59 |
| Software | PHP 8.1.10 and PHPUnit 10.5.64 |
| Application version | Local working copy based on `bcc6aa81e15f3a203323425d62b483356bdea8ab`, including uncommitted changes |
| Test data | The runner created a temporary local database, ran the tests, saved the results and removed that database. |
| Process exit code | 0 |
| SHA-256 of the original PHPUnit result file | `18d1a667a97733e14d752c14241a5fa0d9fe31cc76f7dbaa21cf7452dfb71f13` |
| SHA-256 of the test source before substituting the temporary database name | `003d10f1d7e6ee78276918cc5812a08df39bb210479c71041b7a495bf32d8e2e` |

To repeat the local checks, run `php scripts/test-procurement-readiness.php --rfq-only` from the Laravel project directory with the local test MySQL connection. Each run writes a new result file in the directory printed by the runner. [Test cases](../../../tests/Feature/RfqSupplierResponseTest.php) · [Isolated database runner](../../../scripts/test-procurement-readiness.php)

## Authorized tester's report

**Pending.** The recorded run above was automated. To close the panel's recommendation, attach the authorized tester's dated assessment. It should identify the tester, who authorized the work, the environment and version they checked, and their actual results for both SQL injection and IDOR. Include any exposure they observed and the results of any fixes they retested.
