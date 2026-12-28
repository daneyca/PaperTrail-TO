# Rexal S. Toledo — Comment 10

**Panel comment** “Objective 6 promises tests of functionality, performance, security, and AI accuracy. However, the manuscript says that response times were not measured and that AI accuracy was not reported, while other sections describe how these were computed. The functional tests also have no table of results. Technical evaluators rated measured resource use and capacity without a load test.

Add a functional test table, simple response-time tests, and AI results from a small set of labeled documents.”

**Partially addressed.** The supplementary evaluation provides a case table and direct measurements for Objective 6. The November questionnaire remains useful for understanding user experience. The December tests provide a separate basis for discussing measured behavior. The remaining work concerns specific workflows and independent reference answers.

| Requirement | Assessment and basis |
|---|---|
| Previous evidence | Partial. [SVP XML](../../SVP_TIMELINE_RESULTS.xml) confirms 8/43 within 11/63. [Quotation XML](../../security/2026-12-19-rfq-quotations/phpunit-results.xml) confirms 13/338. [Notification XML](../../bidder-notices/2026-12-19/phpunit-results.xml) confirms 18/183 including nine supporting-document cases. Counts are tests/assertions. These three archives share no exact class/method IDs. The current suite repeats 11, 12 and 18 respectively. [Earlier handoff](../../MANUSCRIPT_HANDOFF_REPORT.md) reports 128/1,696 and 3/106 without identified case lists for reconciliation. No historical totals were added. |
| Functional results table | Addressed. [305 cases](Functional_Test_Results.csv) include adverse outcomes. Full APP consolidation, end-to-end PR creation, final rejection and approved PR update denial remain unverified as standalone scenarios here. |
| Response time | Partial. [70 trials](Response_Time_Results.csv) measured five successful operations. The team still needs successful report and submission/routing trials. |
| Capacity and resources | Addressed for local login-page access. Four client levels yielded 360 observations. Host memory was measured. Application peak memory was unavailable. Authenticated workload capacity remains open. |
| Security | Partial. Functional checks include access restrictions and supplier workflows. An independent assessment was outside this test run. |
| AI accuracy | Partial. [OCR evidence](AI_Accuracy_Results.csv) supplies recorded comparisons. AiMetadataExtractionService supports classification and extraction with a context fallback. AiDocumentCompletenessService checks completeness and AiRouteValidationService checks routes. Each needs its own reviewed answers and original outputs. [Scoring procedure](Method.md) is ready. |
| Chapter IV | [Replacement text](Chapter_IV_Testing_Results.md) prepared. The manuscript itself remains unchanged. Replace conflicting statements with the dated findings and retain questionnaire scores as perceptions. |

**Suggested Appendix P remarks**

Partially addressed. The researchers documented 305 functional cases, timed seven operations and measured local login-page performance under four concurrent workloads. The evaluation distinguishes these supplementary observations from pilot ratings. Earlier OCR results provide sample-specific evidence. Further evaluation requires independently labeled documents for assisted review and successful report and routing trials.
