# Supplier notices for BAC post-qualification decisions

**Recommendation 8.** PaperTrail can now notify a bidder by email and SMS when BACSEC-001 records a new **Qualified** or **Disqualified** decision in the competitive bidding file. Each notice uses that bidder’s saved contact and identifies the procurement reference and outcome. Staff can see a separate result for each channel.

## Local evaluation

The run on 19 December 2026 used sample bidders, an isolated MySQL database, a local email inbox and simulated SMS service responses. All 18 tests passed with 183 assertions. Nine tests covered the notices and nine covered the existing supporting document workflow. [Original test results](phpunit-results.xml)

| Scenario | Observed result |
| --- | --- |
| A final decision was saved with both contacts | The local inbox received one message for the selected bidder. One SMS request contained that bidder’s mobile number and outcome. The other bidder received no notice. |
| Staff saved review notes or saved the same result again | The system issued no duplicate message. Provisional review statuses also issued no decision notice. |
| A recipient or decision changed while a job was waiting | The queue skipped the old job. The current notice used the corrected contact or result. Rolling back a decision issued no message. |
| A contact was missing or SMS failed | The bidder file showed which channel needed attention. After correction, retrying SMS left the previously accepted email alone. An uncertain provider response appeared as **Delivery unconfirmed**. |

The local database migration was applied. For a live delivery check, use a designated test email address and mobile number with the configured outgoing mail service, queue worker and funded Semaphore account. Record actual receipt separately from the provider’s acceptance. [Setup instructions](../../../DOKPLOY_DEPLOYMENT.md#bidder-post-qualification-notices)
