# CopyMyPage dev0.0.31

## Issue #205 · Autoritative Übernahme · 15.12.2026

**AUTHORITATIVE TRANSFER PASSED.**

Der Transferumfang umfasst die qualifizierte AGB-Korrektur, 22 weitere URL-Maskierungsstellen in fünf Fachgruppen und den nachgewiesenen J2Commerce-Fallback. Der Router-Vertrag steht in Abschnitt 9 von `AGENTS.md`. Die 39 empfohlenen Migrationen bleiben ein eigener Arbeitsumfang. [Issue #205](https://github.com/marc-heinrich/CopyMyPage/issues/205) · [Routing-Regeln](../../AGENTS.md#joomla-routing-und-url-ausgabe) · [Frühere isolierte Qualifikation](../../_local/dev0.0.31/routing/bericht.md)

### Transfer und Integritätsprüfung

Alle 14 DEV-Ausgangsdateien entsprachen dem qualifizierten Inventar. Beide synthetischen TEST-Kopien rekonstruierten die sieben Diffs mit den erwarteten Zielhashes. Die Übernahme in die lokale autoritative DEV-Installation erfolgte mit exklusiven Dateisperren, einem geprüften privaten Backup und einer kurzzeitigen DEV-Sperre analog zu Phase 5 von #195. Frontend, Administrator und API waren während des Tauschs gesperrt. TEST blieb erreichbar. Drei Messungen ergaben keine aktiven Apache-Verbindungen, erkennbaren DEV-CLI-Prozesse, DEV-Datenbankverbindungen, offenen Transaktionen oder Scheduler-Sperren. Nach dem Tausch wurde der HTTP-Zugang wiederhergestellt. [Transferprotokoll](../../_local/dev0.0.31/routing/autoritative-uebernahme/transfer-protokoll.json) · [Rollback-Inventar](../../_local/dev0.0.31/routing/autoritative-uebernahme/rollback-inventar.json)

14/14 DEV-Zielhashes und 14/14 PHP-Lints bestanden. `OrderCheckoutService.php` hat SHA-256 `126a6eede150a76ccc46467144a90c6fb534401beaf91e5a68721e91d165162a`. Der Vergleich bestätigte identische Herstellerdateien im geprüften Bestand, Registrierungen, Datenbankschema und fachliche DPCalendar-/CopyMyPage-Tabellen. Die Liste der später zu synchronisierenden 14 Dateien nennt DEV- und Distributionspfade sowie die Ausgangs- und Zielhashes. [DEV-Abschlussprüfung](../../_local/dev0.0.31/routing/autoritative-uebernahme/abschluss-dev.json) · [Distributionsinventar](../../_local/dev0.0.31/routing/autoritative-uebernahme/distributionsdateien.csv)

Die lesende DEV-Laufzeitprobe akzeptierte die acht nativen Eintrittsverträge auf Joomla 6.2.1 / DPCalendar 10.12.4. Sieben historische Eintrittspunkte blieben wegen des fehlenden DEV-Vollkatalogs gesperrt. Der private Runner war im geprüften Verzeichnis pausiert und sein Vollmanifest fehlte. Das historische PayPal-Plugin blieb deaktiviert. Der geänderte Checkout-Service ist Bestandteil des Vollkatalogs. In einer später freigegebenen Umgebung mit Vollkatalog erfordern der Site-Dateihash und der davon abhängige private `site_sha256` eine gemeinsame Qualifikation. [Integritätsprobe](../../_local/dev0.0.31/routing/autoritative-uebernahme/dev-integritaet.json)

### Erneute Regression und verbleibende Grenzen

Die erneute Abnahme verwendet in beiden isolierten TEST-Kopien die nach der Übernahme aus DEV kopierten, gegen alle 14 Zielhashes verifizierten Anwendungsdateien. [Nachweis der Byteidentität](../../_local/dev0.0.31/routing/autoritative-uebernahme/from-dev-sha256.json) · [Wiederverwendbare Routing-Fixture](../README.md#routing-regression-für-issue-205) · [Native Testmatrix](../README.md#native-kompatibilität-für-issue-195)

| Prüfbereich | Umgebung und Abdeckung |
| --- | --- |
| Versionierbare Routing-Fixture | Joomla 6.2.2, je sieben Assertions mit und ohne SEF für AGB, Snapshot und J2Commerce-URL-Fallback. |
| Fachgruppen | Tatsächliche Joomla-Routen mit und ohne SEF. Checkout und Administrator zusätzlich im Browser. MFA, Galerie und Navbar mit installierten Layouts und synthetischen Eingaben. |
| #191 und Checkout-UI | 298 Assertions in vier Kombinationen aus SEF und Loader Source/Min. Artikelvolltext, Drawer, SVG-Härtung, Signatur, kostenloser Checkout und wiederholter POST. |
| Checkout- und Administration-Navigation | 40 Assertions mit und ohne SEF. Formularaktionen, JSON, Regions-Token, Anmeldung, DPCalendar-Rücklink und HTTP-405-Methodengrenzen. |
| Tatsächliche Routerfehlerbehandlung | 20 Checkout-Assertions und zwei im Administratorlauf enthaltene HTTP-500-Assertions, jeweils mit und ohne SEF. |
| #195, Joomla 6.2.1 / DPCalendar 10.12.4 | 12 Läufe mit zusammen 1.418 Assertions. |
| #195, Joomla 6.2.2 / DPCalendar 11.0.0 | 12 Läufe mit zusammen 1.420 Assertions. |

Die vier nativen Volläufe bestanden mit je 617 Assertions. Die Läufe mit mysqli und PDO MySQL verwendeten die nach der Übernahme geladenen Kandidatendateien. Sie prüften kostenlose und kostenpflichtige Buchungen, native Rückkehr und Abbruch, Inventar, Löschschutz, Audit-Rollback, Sitzfreigabe und Mail/ICS an den simulierten Grenzen. Im HTTP-Checkout blieben die Signaturen gleich. Der wiederholte kostenlose POST ließ genau eine Buchung mit fünf Tickets und fünf Sitzplatzbindungen im Bestand. Der V2-AGB-Snapshot erhielt die rohe URL sowie Artikel-ID und Hash. [Native Laufmatrix](../../_local/dev0.0.31/routing/autoritative-uebernahme/testlauf/native-matrix.json) · [Browserbeleg für Checkout und Wiederholung](../../_local/dev0.0.31/routing/autoritative-uebernahme/testlauf/routing-browser-after-nonsef-min.json)

Die injizierte AGB-Routerstörung erreichte die reale Bestellübersicht. Die Vorschau blieb erreichbar und deaktivierte den Kauf. Ein gültig signierter Checkout-POST wurde per HTTP 303 zur Bestellübersicht zurückgeführt. Cart, Buchungen und Sitzplätze blieben im Fehlerfall unverändert. Bei Störungen beim Rendern der Kundendaten- und Administrator-Formularaktion übernahm Joomla die Behandlung mit HTTP 500. Diese Ansichten lieferten kein funktionsfähiges Formular mit fehlendem Ziel. Für MFA, Galerie und Navbar gibt es an den betroffenen Layout-Aufrufen keinen lokalen Router-Fallback. Die Ladefehler können die ganze Ansicht treffen. Insbesondere wird bei MFA der konfigurierte Rückweg erst nach dem Aufbau der Fallback-Route ausgewertet. [HTTP-Störprobe Non-SEF](../../_local/dev0.0.31/routing/autoritative-uebernahme/testlauf/routing-browser-faults-nonsef-min.json) · [HTTP-Störprobe SEF](../../_local/dev0.0.31/routing/autoritative-uebernahme/testlauf/routing-browser-faults-sef-min.json) · [Administrator-Störprobe](../../_local/dev0.0.31/routing/autoritative-uebernahme/testlauf/routing-browser-admin-sef-min.json)

Das J2Commerce-Layout bewahrt die vom Hersteller-Helper gelieferte Ersatz-URL auch bei Routerfehlern. Ein vollständiger J2Commerce-Shopabschluss war im TEST nicht verfügbar. Die Prüfungen nutzten simulierte PayPal- und Mail-Grenzen. Joomla 7, ein realer MFA-Providerfluss und produktionsnahe mehrsprachige Menüs waren nicht Teil des Laufzeittests.

Die beiden synthetischen Testaufbauten wurden nach der Abnahme zurückgesetzt. Der reguläre TEST-Stand stimmt mit der erneuten Ausgangsmessung überein. [Abschlussnachweis](../../_local/dev0.0.31/routing/autoritative-uebernahme/abschluss.json)

## Issue #205 · Distributionssynchronisierung · 15.12.2026

**SOURCE SYNC PASSED.** Die 14 qualifizierten PHP-Dateien wurden byteidentisch aus DEV nach `src/` übernommen. Alle 14 DEV-Quellhashes und alle 14 Ausgangshashes der Distributionsdateien stimmten vorab. Nach dem Kopieren bestanden 14 unabhängige Zielhash-Prüfungen und 14 PHP-Lints mit PHP 8.4.28. `OrderCheckoutService.php` hat in DEV und `src/` SHA-256 `126a6eede150a76ccc46467144a90c6fb534401beaf91e5a68721e91d165162a`. Der Git-Diff stimmt in allen Hunks mit den sieben qualifizierten Routing-Diffs überein. [Datei- und Lint-Inventar](../../_local/dev0.0.31/routing/source-sync/dateien-und-lint.csv) · [Routing-Diff](../../_local/dev0.0.31/routing/source-sync/routing.diff) · [Rücksicherungsinventar](../../_local/dev0.0.31/routing/source-sync/ruecksicherungsinventar.csv)

Die übrigen vier #195-Kandidatendateien einschließlich des nativen Profilkatalogs, Loader Source und Min sowie die Assetregistry treffen die qualifizierten Prüfsummen in DEV und `src/`. Die Routing-Regression und die übrige Repository-Dokumentation blieben bytegleich. Die Laufzeitabnahme aus dem vorherigen Abschnitt gilt den bytegleichen Anwendungsdateien. In dieser Phase wurden Dateihashes, Git-Diff und PHP-Syntax geprüft. [Schutzinventar](../../_local/dev0.0.31/routing/source-sync/schutz-nachher.csv) · [Abschlussbericht](../../_local/dev0.0.31/routing/source-sync/bericht.md)
