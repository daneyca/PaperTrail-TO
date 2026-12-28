# Sumacot Suggestion 3 — Cryptographic sealed bidding

**Instructor’s specific suggestion**  
“Non-AI Asymmetric Public-Key Cryptographic Sealed Bidding: Implement RSA-2048 or ECC public-key encryption where supplier price proposals are encrypted upon submission with the BAC Chairperson’s public key and can only be decrypted when the Chairperson inputs their private key during the official opening session.”

**Assessment — Complied for the locally tested electronic RFQ workflow.** PaperTrail now seals signed supplier quotations using the registered Chair’s ECC public key and requires the corresponding private key for the opening process. Production approval remains with the LGU.

## Why this status is supported

The electronic RFQ path implements the requested public-key sealing and Chair-controlled release: responses are encrypted before database storage, the registered Chair must satisfy the opening-time/session checks, and the matching private key is needed to release a response for staff verification. This supports compliance for the electronic RFQ path that was implemented and tested.

The evidence covers electronic RFQ responses after the PaperTrail update. The BAC’s physical envelope custody remains a separate procedure, and these local tests did not assess a compromised host or substitute for an independent penetration test. The LGU still needs to review those security questions separately.

**Evidence supporting the complied portion:** [Test_Results.xml](Test_Results.xml) records 14 passing feature tests and 446 assertions. The tests cover early opening denial, role and key checks, sealed receipt fields, unauthorized staff access, tampering, authorized release and verified downstream use. The recorded tests used local test data and simulated time; a live supplier walkthrough and independent security assessment remain outstanding.

## Scope and evidence

The BAC’s physical envelope procedure remains unchanged. PaperTrail applies this control to electronic RFQ responses submitted after the update. Existing submitted records retain their original status. The test results concern electronic RFQs only. No live supplier bid, external certification or penetration test is represented here.

The Chair’s browser creates a P-256 key pair for the RFQ. The Chair saves the private key file locally and registers the public key with the opening time. Supplier links must expire before the scheduled opening. Laravel receives the signed form, checks it in memory and encrypts the response before saving. The encryption uses ephemeral ECDH, HKDF-SHA-256 and AES-256-GCM. Before release the regular price, signature and response columns remain empty. Supplier identity and receipt time remain available for tracking.

PaperTrail checks the Chair account, opening time and deadline. The Chair identifies the official session, confirms it is in progress, re-enters the account password and selects the private key. The browser uses that file to derive a one-quotation release key; it does not send the private key to Laravel. Laravel validates the release request, decrypts the response and checks its integrity before making the opened quotation available for staff verification. This means the application server handles plaintext after authorized release and must be trusted. Opening does not award a contract.

## Local verification

[PHPUnit evidence](Test_Results.xml) records 14 passing supplier workflow tests with 446 assertions, including existing regression checks. A temporary MySQL database and test accounts were used. The tests exercised the browser key functions through Node.js and Laravel’s request handlers. The suite checked early opening, access by another Chair, missing confirmation, an incorrect key, authorized release, repeat requests, audit records, signature integrity, verification and downstream use. Blade compilation and JavaScript syntax checks succeeded. A live browser walkthrough and an independent security assessment remain outstanding.

Local setup requires the RFQ sealed opening migration, PHP OpenSSL and a Web Crypto browser on localhost or HTTPS. The test suite uses Node.js 22. Keep the key file outside the project and shared folders. Registration requires selecting the saved key to confirm the download.

## Limitations and custody

The server processes the original submission in memory. This design relies on trusted application hosting, secure transport and restricted database access. It does not provide end-to-end secrecy against a compromised application server. The schedule is enforced by the application. The BAC confirms that the official meeting is taking place. Protect the downloaded private key as a sensitive record. Loss of the key or of access to the registered Chair account can prevent release. Do not include the key, supplier links, passwords or actual prices in shared evidence.

## Suggested screenshots using test data

1. BAC Chair → Sealed Quotations, showing the registered RFQ and opening time.
2. Supplier receipt and requesting office listing showing Sealed, without prices.
3. Chair’s opening screen after the deadline, without displaying confidential inputs.
4. Opened quotation awaiting verification and the corresponding audit event.

## Suggested Appendix P remarks

Complied for electronic RFQ responses in local testing. PaperTrail seals submitted quotations with the BAC Chair’s ECC public key. The registered Chair supplies the matching key file and confirms the official session after the scheduled opening time. Successful release returns the signed quotation to staff for verification. Physical envelope custody remains with the BAC.
