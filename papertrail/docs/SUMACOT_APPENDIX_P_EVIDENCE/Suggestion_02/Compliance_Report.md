# Sumacot Suggestion 2 — Abstract calculations and supplier ranking

**Instructor’s specific suggestion**  
“Non-AI Automated Abstract of Bids & LCRB Calculator: Implement exact arithmetic algorithms to calculate total bid prices, discount structures, and automatically rank bidders to determine the Lowest Calculated and Responsive Bid (LCRB).”

**Assessment — Partially complied.** PaperTrail calculates and ranks whole-lot quotations in the Head Office and BAC Secretariat Abstract of Quotations forms. The active workflow covers Small Value Procurement. Competitive Bidding and a formal LCRB determination remain outside this implementation.

## Why this status is supported

**What is complied:** The two SVP Abstract editors recalculate line totals and percentage discounts on the server, rank complete offers, show ties, and account for the recorded BAC responsiveness assessment before presenting a unique lowest responsive offer. The comparison is saved with the Abstract.

**Why the overall status is partial:** The local tests show that PaperTrail recalculates and ranks the SVP quotations entered in its Abstract. They do not exercise the formal Competitive Bidding Abstract of Bids or the full LCRB evaluation named in the recommendation. Also, responsiveness is a BAC determination recorded by staff; the system does not make that legal and technical judgment for the committee. The tested arithmetic is supported, but extending that result to a formal LCRB decision would overstate what the system currently does.

**Evidence supporting the complied portion:** [PHPUnit results](Test_Results.xml) record 17 passing tests and 99 assertions, including six calculator/editor tests. [Preview_Test.txt](Preview_Test.txt) records a JavaScript preview check for quantity edits, discounts, ties, missing prices and assessment changes. These are local checks; they do not establish approval or production acceptance.

## What the system calculates

For up to five suppliers, PaperTrail multiplies each quantity by its unit price and rounds the line amount to the nearest centavo, rounding half up. It adds the line amounts, calculates a single percentage discount on the gross offer, rounds that deduction half up, then subtracts it. The server recalculates the amounts on save. The saved comparison uses the existing supplier JSON field. No database migration is needed.

Complete offers receive price ranks in ascending order. Equal net prices share a rank. Missing supplier names, missing item descriptions and missing or zero quantities or prices prevent a complete ranking for the affected offers. The comparison covers the lines entered in the Abstract. Staff should check them against the source RFQ.

The authorized Abstract editor records the BAC assessment and cites its reference. PaperTrail does not independently verify that assessment. Non-responsive offers remain visible in the price ranking but cannot be suggested. A pending lower offer or unresolved tie prevents a unique recommendation. The comparison does not award a contract, sign a document or issue a Purchase Order.

## Local evidence

- [PHPUnit results](Test_Results.xml) cover 17 tests and 99 assertions, all passing. Six tests and 36 assertions cover the calculator and both editors. Eleven regression tests cover the existing SVP timeline and transition checks.
- [JavaScript preview result](Preview_Test.txt) records one passing test using simulated form elements. It covers quantity changes, discounts, ties, missing prices and assessment changes.
- These checks did not exercise a live browser, a full approval cycle or a production database. Older drafts with item data and no comparison must be edited and saved before standalone submission. Previously approved records were not recalculated.

## Suggested screenshots for local testing

1. Open Small Value Procurement → Abstract → Create or Edit using an authorized account. Use a test RFQ with one item, quantity 10. Enter distinct supplier names and unit prices of PHP 5,000, PHP 4,800 and PHP 4,900. Scroll below the form to Supplier comparison.
2. Apply 5% to the first offer. Record the simulated BAC assessment as Responsive for each test supplier with a test reference. Capture the net totals of PHP 47,500, PHP 48,000 and PHP 49,000 and the highlighted first supplier.
3. Change the second unit price to PHP 4,750. Capture the shared first rank and the tie warning. Clear that price to capture the Incomplete label.
4. Restore PHP 4,800. Save the test draft and reopen it to check the saved comparison. No real approval is needed.

## Suggested Appendix P remarks

Partially complied. PaperTrail computes quotation totals, applies a percentage discount per supplier, and ranks complete offers within the SVP Abstract. It flags ties and identifies a unique lowest responsive offer using recorded BAC assessments. Formal Competitive Bidding evaluation and other discount arrangements remain outside the tested scope.
