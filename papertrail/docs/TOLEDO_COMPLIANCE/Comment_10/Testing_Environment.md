# Supplementary testing environment

28 December 2026, Philippines. The load run began at 13:14:31 PHT ([machine record](machine.json)). Windows 11 Home Single Language, Intel Core i3-1215U, eight logical processors, 8,279,613,440 bytes RAM. Local working copy based on 5ea0660 including uncommitted changes. Laravel 10.50.2, PHP CLI 8.1.10, PHPUnit 10.5.64, MySQL Community 8.0.30, Node 22.19.0. No formal PaperTrail version identified.

A new temporary application copy used a dedicated MySQL instance with a fresh data directory and test fixtures. The initial path guard stopped before database creation. After confirming the temporary directory the team resumed against that private instance. The server was shut down after testing. Array cache, session and mail, synchronous queue and bcrypt cost 4 distinguish this setup from deployment. No production data or external AI service was required.

Follow [Method](Method.md) for reproduction. For the separate driver retry run `node docs/TOLEDO_COMPLIANCE/Comment_10/sqlite.cjs TEMP_COPY_PATH` using the temporary directory printed by run.cjs. This enables pdo_sqlite for that process only. [Functional.xml](Functional.xml) records the initial run, [SQLite.xml](SQLite.xml) the retry and [Trials.xml](Trials.xml) the ten grouped timing assertions.

The PHP peak header was unavailable. Zero in the peak fields of Requests.csv and Resource_Utilization_Results.csv denotes missing data. Use only host RAM snapshots. CPU is host-wide and HTTP bytes are loopback traffic. No browser, external network, production capacity or acceptance threshold was evaluated.
