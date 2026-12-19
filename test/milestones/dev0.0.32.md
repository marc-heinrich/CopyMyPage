# CopyMyPage dev0.0.32 – Test- und Paketqualifikation

[GitHub-Meilenstein 34](https://github.com/marc-heinrich/CopyMyPage/milestone/34) · 19.12.2026

## Lokales Releasepaket

**GO für die kontrollierte Staging-Abnahme.** Das tatsächlich erstellte Archiv `dist/pkg_copymypage-0.0.32.zip` umfasst 26.460.547 Bytes und hat SHA-256 `af3d98c9175a5bb7f2cbe4b99c4959cee57fdab3b33a65d5652c68eb0f5bf5a4`. Von 856 Nutzdateien sind gegenüber dem verifizierten Archiv 0.0.31 genau 837 bytegleich. Geändert sind die vier qualifizierten Integrationsdateien und 15 Versionsmanifeste. Die ursprüngliche 0.0.28-Version des deaktivierten historischen PayPal-Plugins bleibt erhalten. Testquellen liegen außerhalb des Pakets. [Abnahmebericht](../../_local/dev0.0.32/bericht.md) · [Inventar](../../_local/dev0.0.32/archive-verification.json)

Die Paketabnahme fand im isolierten TEST mit Joomla 6.2.2, PHP 8.4.28 und MySQL 9.1.0 statt. Joomla aktualisierte das originale 0.0.28-Ausgangspaket mit DPCalendar 10.12.4 direkt auf 0.0.32. Ein zweiter synthetischer Aufbau installierte das fertige Archiv unter DPCalendar 11.1.0 neu. Alle 1.712 installierten Dateien und je 15 Registrierungen auf 0.0.32 bestanden. Das Komponentenschema bleibt bei 0.0.20, die synthetischen Bestände und historischen Plugin-Dateien des Upgrade-Aufbaus wurden erhalten.

| Prüfbereich | Ergebnis am tatsächlich installierten Paket |
|---|---:|
| Native Checkout-/Scheduler-/Cleanup-Matrix, beide DPCalendar-Stände und beide DB-Treiber | 24 Läufe, 2.838 Assertions |
| #190 Callback-Bootstrap | 30 Fälle |
| Erweiterte kostenlose und bezahlte Mail/PDF-/ICS-Prüfungen | 16 Läufe, 368 Assertions, 96 native PDFs |
| Integrationsverträge einschließlich historischer Ablehnung | 30 erwartungsgemäße Entscheidungen |
| #183 neue und vorhandene Veranstaltungen, Inhaltsverknüpfungen ein/aus | 194 Assertions |
| #183 Sprachwechsel, native Event-, Ticket-, Sitzplatz- und Bestellroute mit und ohne SEF | 16 Kombinationen, 200 Assertions |

Die nativen Regressionen laden die Hersteller- und CopyMyPage-Klassen aus den installierten Aufbauten. Sie verwenden reelle MySQL-Sperren und Transaktionen sowie simulierten Provider-HTTP- und SMTP-Transport. Geschützte bzw. finanziell ungeklärte Buchungen bleiben erhalten. #183 benötigt aufgrund der getesteten Herstellerstände keine weitere CopyMyPage-Korrektur. [Native Matrix](../../_local/dev0.0.32/native-matrix.json) · [Mail/PDF](../../_local/dev0.0.32/pdf-matrix.json) · [Routing 10.12.4](../../_local/dev0.0.32/route-matrix-upgrade28.json) · [Routing 11.1.0](../../_local/dev0.0.32/route-matrix-dp111.json)

## Übernahme der erweiterten Test-Fixtures

Die ursprünglichen Tests aus #195 und #190 bleiben an ihren vorhandenen Pfaden. Die Ergänzungen der lokalen 11.1.0-Qualifikation wurden nach der Paketabnahme direkt in `test/` übernommen.

| Versionierter Test | Ergänzung |
|---|---|
| [Native Integration](../com_copymypage/native-dpcalendar-cleanup-mysql.php) | 10.12.4, 11.0.0 und 11.1.0; gerichtete Versionsvergleiche und tatsächliche Differenz eines Hersteller-Fingerabdrucks als Mischprobe |
| [Profilvergleich](../com_copymypage/native-integration-profile-regression.php) | Vollständige native Profilgruppen, identische Tupel zulassen, unterschiedliche und unbekannte Profile ablehnen, Altprofile vergleichen |
| [Callback-Bootstrap #190](../com_copymypage/booking-callback-bootstrap.php) | SQLite-Registrierungen, Schema, typisierter Callback und ausdrückliche Auswahl installierter CopyMyPage-Klassen |
| [Checkout-Fixture](../com_copymypage/free-checkout-mysql-fixture.php), [Mail-Fixture](../com_copymypage/payment-mail-mysql-fixture.php) | Standardmodus und zusätzliche reale native PDF-Erzeugung, MIME-Hashvergleich, Mailformat, ICS und Datei-Bereinigung |
| [Herstellermigration](../com_copymypage/dpcalendar-mail-migration.php) | Reale 11.1.0-Update-Methode mit sieben synthetischen Mailvorlagen und wiederholter Ausführung |

Startbefehle und Voraussetzungen sind in [test/README.md](../README.md#dpcalendar-1110-und-dev0032) dokumentiert. Die ausgeführten Tests waren die oben verlinkten Repository-Dateien; die Quellbäume unter TEST enthielten aktuelle 0.0.32-Artefakte für 10.12.4 und 11.1.0. Der 11.0.0-Aufbau der vorherigen Herstellerqualifikation verwendete dieselben vier qualifizierten Integrationsdateien mit übereinstimmenden SHA-256-Werten.

### Aktuelle Verifikation der übernommenen Tests (19.12.2026)

| Testgruppe | Läufe | Assertions |
|---|---:|---:|
| Native Kompatibilitäts- und Ablehnungstests, alle sechs gerichteten Versionspaare mit mysqli und PDO MySQL | 12 | 380 |
| Bootstrap mit installierten Dateien in allen drei Aufbauten | 3 | 45 |
| Bootstrap mit Repository-Code, 11.1.0 | 1 | 15 |
| Standard kostenlose und bezahlte Checkouts, alle drei Herstellerstände, beide Treiber | 12 | 180 |
| Erweitertes Mail/PDF, alle drei Mailformate für 11.1.0, HTML für beide Altstände, beide Treiber, kostenlose und bezahlte Buchungen | 20 | 580 |
| Mailmigration 10.12.4 bzw. 11.0.0 auf 11.1.0, beide Treiber | 4 | 32 |
| Read-only Quellprofilvergleich einschließlich vorherigem Katalog | 1 | 73 |
| **Summe** | **53** | **1.305** |

Alle Läufe bestanden, sechs PHP-Dateien bestanden den Lint. Die 20 neuen Mail-/PDF-Läufe prüften 120 native PDFs, einschließlich ihrer vollständigen MIME-Übertragung zur simulierten SMTP-Grenze. Identische 11.0.0-/11.1.0-Quelltupel der nativen Events wurden korrekt akzeptiert; abweichende Tupel und gemischte Originaldateien blieben gesperrt. Die Hersteller-Mailmigration bewahrte bereits vorhandene Plain-Text-Texte, individuelle, lokalisierte und fremde Vorlagen sowie Platzhalter und bestand die Wiederholung. [Aktuelle Fixture-Matrix](../../_local/dev0.0.32/versioned-fixture-matrix.json) · [Profilvergleich](../../_local/dev0.0.32/versioned-profile-regression.txt) · [Standard-Bootstrap](../../_local/dev0.0.32/versioned-bootstrap-repository-default.txt)

## Grenzen und Rücksetzung

Die lokalen offiziellen Herstellerarchive `DPCalendar-Core_11_1_0.zip`, `plg_dpcalendarpay_paypal_11_1_0.zip` und `plg_task_dpcalendar_11_1_0.zip` waren nicht verfügbar. Damit ist der direkte vollständige Hersteller-Installer-Upgradepfad einschließlich der Plugins noch offen. Die Zielstandinstallation von CopyMyPage und die gezielte Hersteller-Mailmigration sind separat praktisch belegt. Die produktive PHP-Version 8.4.29, reale Zahlungs-/Mailzustellung und die gesonderten betrieblichen Abnahmen #189, #190 und #194 bleiben offen. #206 gehört zu dev0.0.33.

Alle 212 eigens angelegten Klontabellen und die temporären Testtabellen wurden entfernt. Die regulären TEST-Messwerte und DEV-Datenbank-Snapshots entsprechen dem Ausgangszustand. Die automatische Ausführungsrichtlinie blockierte die Löschung des isolierten Klon-Dateibaums `joomla6_test/tmp/cmp032-qualification` und seiner beiden Konfigurationsdateien. Er verbleibt ohne synthetische DB-Tabellen im gesperrten TEST-Tempbereich. [Tabellenprüfung](../../_local/dev0.0.32/synthetic-table-count-after.json) · [TEST-Endzustand](../../_local/dev0.0.32/test-state-after.json)

Die Testübernahme erforderte keine weitere Paketierung. Die Freigabe zur Übernahme der Testerweiterungen in Git liegt beim Maintainer.
