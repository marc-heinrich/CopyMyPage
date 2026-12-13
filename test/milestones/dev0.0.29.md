# CopyMyPage dev0.0.29

## Issue #195 · Lokale Regressionsabnahme Phase 4 · 13.12.2026

**LOCAL ACCEPTANCE PASSED** für den nativen DPCalendar-Kompatibilitätskandidaten im verifiziert isolierten lokalen Testlabor.

Die aktuelle `AGENTS.md` von `main` und die lokale Regeldatei hatten denselben Git-Blob `0cc85504dbcdda4024e54429fe01d424a7c01817`. Testumgebung waren das verifiziert isolierte TEST unter `C:/wamp/www/joomla6_test`, das private PHP-CLI-Profil unter `C:/wamp/copymypage-test-runtime` und das ausschließlich lokale Schema `joomla_db_test`. Geprüft wurden PHP 8.4.28, HTTP-Upload, Tempdatei, Session und Logging, CLI-Kindprozesse einschließlich `-n`, `-d` und stderr sowie die gesperrten alternativen TEST-Zugänge. Alle Zahlungs- und Mailproben verwendeten synthetische Daten und I/O-Grenzen. [Issue #195](https://github.com/marc-heinrich/CopyMyPage/issues/195)

### Transferinventar und Kandidatenintegrität

Die fünf Dateien wurden bytegleich zum Phase-3-Bericht in jeder Kombination geladen. Der Prüftreiber protokolliert die Klassenpfade per Reflection und den SHA-256 des Katalogs. Nur diese fünf Dateien bilden die spätere gemeinsame Übernahmeeinheit. Die Pfade gelten relativ zu `C:/wamp/www/joomla6_test/` für die Quelle und zu `C:/wamp/www/joomla6/` für das gesondert freizugebende Ziel.

| Relativer Pfad | Ausgang DEV und #194-Referenz | Kandidat Phase 3 und 4 |
| --- | --- | --- |
| `components/com_copymypage/src/Service/IntegrationSourceProfiles.php` | `9a9637f7f956fa3c96d1bb4905307a489040e78163796d4bacbfe4e55899fc67` | `19c4f539238e49898823db8d39f448acbf7958bb675d89dd1e208074c8bc4ed0` |
| `components/com_copymypage/src/Service/PaymentIntegrationContract.php` | `045b05881c7960b5243a6f0a3a090d8c6023636e1f54739b8f7eac40b41935f2` | `63f5dbb3f0e999e4488ff3c9e60f6c8d7958cab9202d8284e42bd05cc9f19799` |
| `components/com_copymypage/src/Service/OrderCheckoutService.php` | `67062554a2bf30046e45c390197523599eba5a0f0471bcffcf8d59383380392d` | `d0416edfba1572cb419a0457ea52948c2ec4f78d1b8ae0509b95319e2d880cb9` |
| `components/com_copymypage/src/Service/NativeReservationService.php` | `c339def0dbd5783627434c2265a82864c60a3ffc99abf01fae7260ba4bb1cc7a` | `1c8d4f43b2538f1d80d33624342f5af43790e084497904f2dfe6843d6b24e1b1` |
| `components/com_copymypage/src/Service/integration-profiles.json` | `a8d8bfcedf82bfa818c75b02dea441f30312864076841e2ab9fa55081f202afb` | `f111003f85d4a1e5251444072bad6eff2767d1f7aeeb6bf6876229af580065f6` |

### Historische installationsweite Hashabweichungen

Die Sollwerte entstammen `C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/integration-integrity.json`, SHA-256 `5cbe229626cb300084a007eec7e452f92564fcda0b3f6c73365ff208d01312a8`. Alle neun Sollwerte sind im archivierten, gehärteten Phase-2-Quellbaum `tmp/cmp-update-robust/core-6.2.2` bytegleich vorhanden. Die Abweichungen sind inhaltlich und bleiben auch nach Zeilenende-Normalisierung bestehen. Acht Dateien lassen sich dem schlanken #194-Stand beziehungsweise dessen gezielter Phase-3-Fortführung zuordnen. Der Katalog blieb bytegleich. Die nativen DPCalendar-Verträge werden separat am jeweiligen Einstieg anhand qualifizierter Herstellertupel geprüft. [#194-Transferinventar](#isolierte-paketprobe-vor-freigabe)

| Vollständiger TEST-Pfad | Erwarteter SHA-256 | Tatsächlicher SHA-256 | Herkunft, Bedeutung und Maßnahme |
| --- | --- | --- | --- |
| [components/com_copymypage/src/Service/IntegrationSourceProfiles.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/IntegrationSourceProfiles.php) | `223f1152e26d8f1ae69502123144b52f782979bc05e838161387fa7982dc82a5` | `19c4f539238e49898823db8d39f448acbf7958bb675d89dd1e208074c8bc4ed0` | Der schlanke #194-Profilvergleich ersetzte die Phase-2-Fassung. Phase 3 ergänzte versionsgebundene native Tupel. Für alle nativen Grenzen relevant. Mit Vertragsprüfung und Katalog gemeinsam übernehmen. |
| [components/com_copymypage/src/Service/PaymentIntegrationContract.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/PaymentIntegrationContract.php) | `05c381cb0aa90b48621a24dd0b71069e247074d71097d5b0b076aa196baaca4a` | `63f5dbb3f0e999e4488ff3c9e60f6c8d7958cab9202d8284e42bd05cc9f19799` | Der schlanke #194-Vertrag löste den früheren Generationsvertrag ab. Phase 3 ergänzt die native Zulassung je Einstieg. Für Checkout, Mail und Löschung relevant. Mit Profilbibliothek und Katalog gemeinsam übernehmen. |
| [components/com_copymypage/src/Service/OrderCheckoutService.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/OrderCheckoutService.php) | `2d526c4eb5543c95682baa0771941256cb3855b4b4f7960acd026bb2ce329e6d` | `d0416edfba1572cb419a0457ea52948c2ec4f78d1b8ae0509b95319e2d880cb9` | Der #194-Checkout wurde von der alten Generation entkoppelt. Phase 3 ergänzt den Dispatcher und die typisierte Providerliste. Für Vorschau und Commit relevant. Ausschließlich den geprüften Kandidaten übernehmen. |
| [components/com_copymypage/src/Service/PayPalPaymentService.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/PayPalPaymentService.php) | `d14fa49e68fe08b4b518b3987e5bc6f53640178f539d87187941fc472e8197ed` | `7623f9d1de65e4b71c58bf664dc2c6408176864d3b7772fa503c40e44c80ce1b` | Die Abweichung liegt bytegleich auch in DEV. Ein Diff zum #194-Archiv belegt entfallene bzw. veränderte Aufrufe eigener Zahlungs- und Recovery-Guards. Der zeitliche Ursprung dieser lokalen Fassung ist offen. Der historische Dienst ist sicherheitsrelevant und fachlich separat zu klären. Keine Aufnahme in den nativen Transfer. |
| [components/com_copymypage/src/Service/PaymentMailScope.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/PaymentMailScope.php) | `311c4423fdbe5f5d07da5efc462240d5d387a48d71f68aaa45ce766551e81295` | `b2443a3f92d897ee65508d8b7e53e67106bd719b52a35a508d0e27d8309c954b` | Bytegleich mit dem #194-Stand. Erhält die Mailgrenze bei kostenlosen nativen Buchungen und Versand nach Commit. Der geprüfte Dienst bleibt Voraussetzung, sein Bytebestand braucht keine erneute Übernahme. |
| [components/com_copymypage/src/Service/NativeCleanupTask.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/NativeCleanupTask.php) | `2a41dbd720dcf0211d49fa59f7ed4df4ceebc3628f95f03ffee1f5041bbfdfb7` | `4043e37bbe6bdd676693adbf986a0fc2c59212365c15ca14b7e98f8127de7474` | Bytegleich mit dem #194-Stand. Prüft echte ACL, Locks und den konkreten Freigabewert vor der nativen Buchungslöschung. Vorhandenen Stand prüfen und den älteren Hash nicht als aktuelle Task-Freigabe verwenden. |
| [components/com_copymypage/src/Service/ReservationCleanupService.php](C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/ReservationCleanupService.php) | `c2d786a7a3a2c26229e512307c76f96d0e70353971ec1f625c8f8b910c03008b` | `0148d94949661c4274e5f42f0943423f5a9e71708e6afca7de66a4ab89f4ea59` | Bytegleich mit dem #194-Stand. Koppelt Buchungslöschung, Inventar und Audit und enthält die unabhängige Sitzfreigabe. Vorhandenen Stand gegen die Abnahme prüfen. |
| [plugins/system/copymypage/src/Extension/CopyMyPage.php](C:/wamp/www/joomla6_test/plugins/system/copymypage/src/Extension/CopyMyPage.php) | `6243029c1441d40211f741e1fd11b3c48522aa7adcba8755f2bafeecd35a96ab` | `7e71d276d567771fbfa0ac02e213ab6c0db0fc6bbf482eb778c01d2ffed5344a` | Bytegleich mit dem #194-Stand. Der native AJAX-Webcron prüft Exklusivität, Update-Marker und zulässige Routinen. Zahlungs- und Löschguards liegen weiter an den Fachgrenzen. Vorhandenen Stand prüfen. |
| [plugins/task/copymypage/src/Extension/CopyMyPage.php](C:/wamp/www/joomla6_test/plugins/task/copymypage/src/Extension/CopyMyPage.php) | `351cd75e216f6bf91cb661cb6d9ebf8768c7ca942c04aa757ce95b44469658d6` | `a911bed5d396b467d7fdda0e8df0e13a076435c39da090dbe18e20e91d0e6db6` | Bytegleich mit dem #194-Transferinventar, zusätzlich in DEV bestätigt. Der native Sitzfreigabetask lädt den Dienst im dafür vorgesehenen Pfad. Erwartungswert nur in der Test-Fixture belegen, produktiven Katalog unverändert lassen. |

`NativeReservationService.php` ist die zusätzliche Abweichung seit Phase 3. Das alte Soll `c339def0dbd5783627434c2265a82864c60a3ffc99abf01fae7260ba4bb1cc7a` entspricht dem DEV-Stand. Der Kandidat prüft die Zulassung vor dem dauerhaften Zahlungsstart. Die historischen Dienste unterliegen weiterhin ihren bisherigen Eintrittsbedingungen. Die alte installationsweite Generation erhält durch die native Qualifikation keine Freigabe.

### Startseite in TEST

Es gab im Frontend keinen Menüeintrag mit `home=1`. Eintrag 325 war veröffentlicht, öffentlich und auf `de-DE` gesetzt. Sprachfilter und sprachabhängige Routen waren aus. Joomla sucht in diesem Zustand den Standard für `*`. SEF und Rewrite waren aus, `live_site` leer und der direkte Aufruf von Eintrag 325 lieferte HTTP 200. Ausschließlich dieser Eintrag wurde im TEST-Schema auf `home=1, language='*'` gesetzt. Anschließend antworteten `/` und `index.php?Itemid=325` jeweils mit HTTP 200. Rücksetzung in TEST ist für Eintrag 325 mit `home=0, language='de-DE'` möglich.

### Regressionsmatrix und unabhängiger Review

| Joomla | DPCalendar | Vollständig mysqli | Vollständig PDO MySQL |
| --- | --- | ---: | ---: |
| 6.2.0 | 10.12.4 | 617 | 617 |
| 6.2.1 | 10.12.4 | 617 | 617 |
| 6.2.2 | 10.12.4 | 617 | 617 |
| 6.2.2 | 11.0.0 | 617 | 617 |

Je Kombination und Treiber bestanden zusätzlich kostenloser Checkout (12 Assertions), kostenpflichtiger nativer Checkout mit Commit-Mail und ICS (18), unabhängige Sitzfreigabe (11), Task-Freigabe (22) und die Kompatibilitätsablehnung (29 unter 10.12.4, 30 unter 11.0.0). Die vollständige Matrix enthält die unabhängigen 195-EUR-Provider-Assertions. Der bezahlpflichtige Einzeltest prüft 65 EUR. Die Erwartungswerte stammen aus den jeweiligen Fixtures und werden mit Betrag und Währung des Original-Provider-Requests verglichen.

- Der Generationsheader gehört zum früheren privaten Runner. Die aktuelle #194-Suite prüft Webcron-Einschaltung, Exklusivität zum Lazy Scheduler, Joomla-Schlüssel, erlaubten Routinenumfang und den Aufruf des nächsten fälligen Tasks ohne `id`. Die Tests der früheren Generation bleiben über `--runner` erreichbar. [Aktuelle Betriebsanleitung](../../tools/hetzner-webcron/README.md#aktuelle-betriebsanleitung-für-den-nativen-webcron) · [Issue #194](https://github.com/marc-heinrich/CopyMyPage/issues/194)
- Für den unabhängigen Sitzfreigabetask sichert die Fixture den kanonischen Klassenpfad und den separat im #194-Transferinventar belegten Taskplugin-SHA `a911bed5d396b467d7fdda0e8df0e13a076435c39da090dbe18e20e91d0e6db6`. Der Pfadnachweis allein aus Phase 3 war für die Byteidentität unzureichend. Die Routine verwendet ihren vorhandenen Joomla- und Schemavertrag.
- Fehlender, falscher und nach einer Definitionsänderung veralteter Freigabewert ergaben je Exit 5 und unveränderte Geschäftsdaten. Die Prüfung kontrollierte ihre konkrete native Logmeldung. Die Negativsuite läuft ohne automatische Testfreigabe. Die positive Suite legt die Freigabe ausschließlich in der prozessprivaten Konfiguration ab.
- Fremde und gemischte Herstellerquellen, veraltete Schemametadaten, verspätete Callbacks, parallele Starts, unerlaubte Löschung und erzwungene Auditfehler wurden abgewiesen beziehungsweise zurückgerollt. Historische Einstiegspunkte blieben auch nach Wiederherstellung der korrekten Hersteller-Metadaten gesperrt. Der native Vertrag wurde danach wieder zugelassen. [Testbefehle und Grenzen](../README.md#native-kompatibilität-für-issue-195)

### Herstellervergleich

Die DPCalendar-11-Installation weist 2.342 bytegleiche Herstellerdateien einschließlich der nativen DPCalendar- und PayPal-Plugins auf. Darunter sind alle 32 kommerziellen Quellpfade und die 28 eindeutigen Dateien der nativen Verträge. Der dokumentierte Altpfad `AdministratorService.php` ist entfernt. Die drei Dompdf-Laufzeitdateien blieben erhalten. Ein allein im Archiv vorhandenes `.gitkeep` gehört nicht zum manifestierten Paketinhalt. Alle drei DPCalendar-10-Quellbäume bestätigten dieselben 21 Vertragsdateien gegen die Core- und Taskarchive und die installierte PayPal-Referenz. Die Hashes und Klassenpfade wurden vor Entfernung der temporären Referenzbäume erfasst.

### Browser und ergänzende Webcron-Probe

Playwright lief mit Joomla 6.2.2 und DPCalendar 11.0.0 auf einer bytegleichen, per Loopback erreichbaren Kopie. Nur die synthetische Site verwendete einen eigenen Tabellenpräfix, deaktivierte Geokodierung, deaktivierten E-Mail-Versand und eine Testbindung des originalen PayPal-Plugins an einen simulierten HTTP-Transport. PHP blockierte ausgehende HTTP- und Mailfunktionen. Der Browser war auf den lokalen Testursprung beschränkt. Der originale Provider erhielt die Bestellung über 65,00 EUR. Die Simulation leitete zur lokalen Freigabegrenze weiter.

Der Browser prüfte für beide Veranstaltungen jeweils fünf Tickets, Sitzplatzwahl und Reservierung, Warenkorb, Rechnungsdaten, den tatsächlich gerenderten Bedingungslink und die Endpreise 0,00 EUR und 65,00 EUR. Der kostenlose Bestell-POST erzeugte eine aktive Buchung. Die Browserprobe bestätigte nach dem Weiterleitungs-Timeout die zugehörige Statusseite mit HTTP 200 und „Buchung abgeschlossen“ über die erzeugte Buchungs-UID. Bei der bezahlpflichtigen Bestellung folgte der Browser der echten nativen Zahlroute bis zur simulierten PayPal-Freigabe. Die Datenbank bestätigte pro Bestellung eine native Buchung, fünf Tickets und fünf Sitzbindungen. Die bezahlpflichtige Bestellung blieb in Status 3 mit simuliertem Start-Claim. Rückkehr, Abbruch, Capture und Mail wurden separat in der CLI-Matrix geprüft.

Ein synthetischer Joomla-Update-Marker im temporären Browserbaum erbrachte für den aktuellen nativen Webcron HTTP 503. Die Gegenprobe vor dem Anlegen des Markers ließ die Anfrage zu. Der Marker wurde anschließend entfernt.

### Abschlusskontrolle und Grenzen

PHP-Lint war für alle vier Kandidaten-PHP-Dateien und alle fünf begutachteten PHP-Regressionsdateien erfolgreich. Die zwölf nachgemessenen DEV-Dateien einschließlich Konfiguration, Katalog und überprüfter Anwendungsdateien waren bytegleich zum Ausgangsstand. In TEST blieb ausschließlich die Routingkorrektur an Menüpunkt 325 zurück. Beide tatsächlichen PayPal-Plugins, Scheduler-Tasks und Joomla-Mail blieben deaktiviert. Die Zählung der vorhandenen Benutzer, Buchungen und Tickets ergab weiterhin 3, 1 und 1.

Der temporäre Loopback-Server wurde beendet. Die synthetischen Tabellen, die Testfreigaben, der Browserbaum, die drei vorbereiteten Joomla-Referenzbäume und privaten Diagnoseartefakte wurden aus ihren Laufzeitpfaden entfernt. Der erneute Abgleich zeigte keine synthetischen Tabellen mit den für Phase 4 benutzten Präfixen.

Die Browserabnahme wurde auf Joomla 6.2.2 mit DPCalendar 11.0.0 ausgeführt. Die älteren Joomla-Stände sind durch die CLI-Integrationsmatrix belegt. Echtzahlungen, PayPal-Sandbox, reale SMTP-Zustellung, Updates mit parallelen Produktiv-Workern und die Hetzner-Umgebung bleiben außerhalb dieser Abnahme. Eine spätere autoritative Übernahme braucht die gesonderte Phase-5-Freigabe. Der historische Integritätskatalog und der eigene Zahlungsweg bleiben separat zu beurteilen.

## Issue #195 · Autoritative Übernahme Phase 5 · 13.12.2026

**AUTHORITATIVE TRANSFER PASSED.** Die fünf gemeinsam qualifizierten Dateien wurden aus dem isolierten TEST-Baum in die autoritative lokale DEV-Installation mit Joomla 6.2.1, DPCalendar 10.12.4 und PHP 8.4.28 übernommen. `AGENTS.md` von `main` und die lokale Fassung hatten denselben Git-Blob `0cc85504dbcdda4024e54429fe01d424a7c01817`. Die Vorprüfung bestätigte sämtliche Ausgangs- und Quellhashes. Der Dateivergleich zeigte die in Phase 3 qualifizierten Änderungen am nativen Checkout, an der Vertragszulassung und an der Reihenfolge des Zahlungsstarts. [Issue #195](https://github.com/marc-heinrich/CopyMyPage/issues/195)

### Transfer und Rücksetzung

Quelle war `C:/wamp/www/joomla6_test/components/com_copymypage/src/Service/`. Ziel war `C:/wamp/www/joomla6/components/com_copymypage/src/Service/`. Das gemeinsame private Backup liegt unter `C:/Users/User/Documents/CopyMyPage-private/backup/dev0.0.29-195-phase5-2026-12-13-b97672d2/`. Die SHA-256 der fünf Sicherungskopien stimmen mit der Spalte **Ausgang DEV** überein. Für eine Rücksetzung stehen alle fünf alten Dateien als gemeinsame Einheit bereit. [SHA256SUMS.txt](C:/Users/User/Documents/CopyMyPage-private/backup/dev0.0.29-195-phase5-2026-12-13-b97672d2/SHA256SUMS.txt)

| Datei | Ausgang DEV und Sicherung | DEV nach Übernahme | Späterer Repository-Pfad |
| --- | --- | --- | --- |
| `OrderCheckoutService.php` | `67062554a2bf30046e45c390197523599eba5a0f0471bcffcf8d59383380392d` | `d0416edfba1572cb419a0457ea52948c2ec4f78d1b8ae0509b95319e2d880cb9` | `src/com_copymypage/site/src/Service/OrderCheckoutService.php` |
| `NativeReservationService.php` | `c339def0dbd5783627434c2265a82864c60a3ffc99abf01fae7260ba4bb1cc7a` | `1c8d4f43b2538f1d80d33624342f5af43790e084497904f2dfe6843d6b24e1b1` | `src/com_copymypage/site/src/Service/NativeReservationService.php` |
| `PaymentIntegrationContract.php` | `045b05881c7960b5243a6f0a3a090d8c6023636e1f54739b8f7eac40b41935f2` | `63f5dbb3f0e999e4488ff3c9e60f6c8d7958cab9202d8284e42bd05cc9f19799` | `src/com_copymypage/site/src/Service/PaymentIntegrationContract.php` |
| `IntegrationSourceProfiles.php` | `9a9637f7f956fa3c96d1bb4905307a489040e78163796d4bacbfe4e55899fc67` | `19c4f539238e49898823db8d39f448acbf7958bb675d89dd1e208074c8bc4ed0` | `src/com_copymypage/site/src/Service/IntegrationSourceProfiles.php` |
| `integration-profiles.json` | `a8d8bfcedf82bfa818c75b02dea441f30312864076841e2ab9fa55081f202afb` | `f111003f85d4a1e5251444072bad6eff2767d1f7aeeb6bf6876229af580065f6` | `src/com_copymypage/site/src/Service/integration-profiles.json` |

Der DEV-Zugriff über Frontend, Administrator und API war während des Dateitauschs über eine kurzzeitige Sperre in der DEV-`.htaccess` mit HTTP 403 blockiert. Der bestehende CopyMyPage-Wartungsmarker sperrte parallel die nativen Fachgrenzen. Drei aufeinanderfolgende Messungen zeigten keine aktiven Apache-Verbindungen, erkennbaren DEV-CLI-Vorgänge, offenen DEV-DB-Verbindungen oder -Transaktionen und keine Task-Sperren. Alle fünf DEV-Dateien waren für den Bytekopiervorgang exklusiv geöffnet. Die Wartungsmarke wurde entfernt und die DEV-`.htaccess` bytegleich wiederhergestellt. Der gemeinsame Apache-Dienst lief weiter. TEST blieb erreichbar und der abschließende statische HTTP-Check ergab für DEV und TEST jeweils HTTP 200.

### Verifikation und Abnahmegrenzen

- Die fünf DEV-Hashes entsprechen exakt dem Phase-4-Kandidaten. PHP 8.4.28 bestätigte die Syntax der vier PHP-Dateien. Der tatsächliche Profilparser bestätigte JSON-Syntax, Profilstruktur und Herstellertupel.
- Die lesende DEV-Laufzeitprobe akzeptierte Vorschau, kostenlosen Checkout, native Zahlung, native Löschung, nativen Lösch-Task, manuelle Zulassungsprüfung, unabhängige Sitzfreigabe und Outbox-Zulassung. 19 der 21 DPCalendar-10-Vertragsdateien waren bytegleich mit den Core- und Taskarchiven. Die zwei Dateien des installierten originalen PayPal-Plugins passten zum qualifizierten nativen Profil.
- Die historischen Profilgruppen waren vor und nach der Übernahme inhaltlich identisch. Sechs historische Einstiegspunkte blieben wegen des in DEV bereits seit #194 fehlenden alten Integritätsmanifests gesperrt. `PayPalPaymentService.php`, die nachgemessenen #194-Abhängigkeiten und die DEV-Konfiguration blieben bytegleich. Lazy Scheduler blieb aktiv, Webcron und das historische PayPal-Plugin blieben deaktiviert.
- Die unveränderten Zähler umfassten eine Buchung, 20 Tickets, 384 Carts und 1.956 Scheduler-Historieneinträge. Die acht vollständigen Phase-4-Integrationsläufe und die lokale Browserabnahme gelten als Regressionsevidenz für die identischen Anwendungsbytes. Die DEV-Verifikation war lesend. Die Repository-Pfade dienen als Inventar für eine spätere Freigabe. Öffentliche Zielabnahme, Echtgeld, PayPal-Sandbox und reale SMTP-Zustellung bleiben offen.

## Finale Releasevorbereitung · 04.12.2026

**PASS. DEV und Repository sind für den Maintainer-Build von 0.0.29 vorbereitet.** Der freigegebene Paketpatch entspricht dem isoliert getesteten Kandidaten. Das Paketmanifest deklariert 14 Erweiterungen. Das Build-Skript überspringt das historische CopyMyPage-PayPal-Plugin sowohl beim Erzeugen der Teilarchive als auch beim Einsammeln eines bereits vorhandenen Teilarchivs mit diesem Namen. Die historischen Plugin-Quellen und die installierte Plugin-Version `0.0.28` sind anhand des SHA-256-Abgleichs bestätigt. Die Versionsanhebung betrifft die Dateien. Joomla aktualisiert seine Erweiterungsregistrierung bei der späteren Paketinstallation. [Freigegebener Paketpatch](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-paketvertrag-vorschlag.diff)

`tools/bump-version.php` erfasst im vollständigen Quellbaum auch das historische Plugin. Das unveränderte Skript lief daher in einer temporären Kopie mit genau den 14 regulären Erweiterungsmanifesten und dem Paketmanifest. Auf beiden Seiten steht jedes dieser Manifeste auf `0.0.29`. Der Vergleich mit dem vorhandenen 0.0.28-Archiv bestätigte Inhaltsänderungen bei drei Assets mit gleicher Cache-Revision. Quelle, Min-Datei und Registry führen jetzt dieselbe aktuelle Version für `template` (**0.0.24**), `copymypage.ticket-cart` (**0.0.21**) und `copymypage.content.loader` (**0.0.18**). `@since` dokumentiert weiterhin die bisherige Historie. `0.0.23` ist ein Metadatum am Kopf der Registry. Die Herstellerstände betragen Joomla `6.2.1`, DPCalendar `10.12.4` und UIkit `3.25.31`.

Der Source-/Min-Vertrag in `AGENTS.md` erklärt `@version` zum einzigen verbindlichen Dateiwert für eigene WebAssets mit fester Cache-Revision. `@since` ist optionale Historie. Für die 26 weiteren explizit versionierten JavaScript-Assets wurden Dateien und Revisionen mit dem 0.0.28-Archiv abgeglichen und die nachgewiesenen Werte in `@version` übernommen. Bei 24 Paaren ersetzt der Tag die gleichlautende Angabe. Die abweichende historische Angabe der Dashboard-Navigation bleibt dokumentiert. Ticket Share erhielt erstmals einen Versionstag. `template.fonts` und `copymypage.registration` verwenden Joomla `auto`.

### Geänderte Dateien

| Relativ zum Repository | Relativ zu `C:/wamp/www/joomla6` |
| --- | --- |
| `pkg_copymypage/pkg_copymypage.xml` | `administrator/manifests/packages/pkg_copymypage.xml` |
| `src/com_copymypage/copymypage.xml` | `administrator/components/com_copymypage/copymypage.xml` |
| `src/mod_copymypage_alert/mod_copymypage_alert.xml` | `modules/mod_copymypage_alert/mod_copymypage_alert.xml` |
| `src/mod_copymypage_contact/mod_copymypage_contact.xml` | `modules/mod_copymypage_contact/mod_copymypage_contact.xml` |
| `src/mod_copymypage_counts/mod_copymypage_counts.xml` | `modules/mod_copymypage_counts/mod_copymypage_counts.xml` |
| `src/mod_copymypage_dev/mod_copymypage_dev.xml` | `modules/mod_copymypage_dev/mod_copymypage_dev.xml` |
| `src/mod_copymypage_footer/mod_copymypage_footer.xml` | `modules/mod_copymypage_footer/mod_copymypage_footer.xml` |
| `src/mod_copymypage_gallery/mod_copymypage_gallery.xml` | `modules/mod_copymypage_gallery/mod_copymypage_gallery.xml` |
| `src/mod_copymypage_hero/mod_copymypage_hero.xml` | `modules/mod_copymypage_hero/mod_copymypage_hero.xml` |
| `src/mod_copymypage_navbar/mod_copymypage_navbar.xml` | `modules/mod_copymypage_navbar/mod_copymypage_navbar.xml` |
| `src/mod_copymypage_team/mod_copymypage_team.xml` | `modules/mod_copymypage_team/mod_copymypage_team.xml` |
| `src/mod_copymypage_tickets/mod_copymypage_tickets.xml` | `modules/mod_copymypage_tickets/mod_copymypage_tickets.xml` |
| `src/plg_system_copymypage/copymypage.xml` | `plugins/system/copymypage/copymypage.xml` |
| `src/plg_task_copymypage/copymypage.xml` | `plugins/task/copymypage/copymypage.xml` |
| `src/tpl_copymypage/templateDetails.xml` | `templates/copymypage/templateDetails.xml` |
| `src/com_copymypage/media/joomla.asset.json` | `media/com_copymypage/joomla.asset.json` |
| `src/com_copymypage/media/css/template{,.min}.css` | `media/com_copymypage/css/template{,.min}.css` |
| `src/com_copymypage/media/js/copymypage-ticket-cart{,.min}.js` | `media/com_copymypage/js/copymypage-ticket-cart{,.min}.js` |
| `src/com_copymypage/media/js/copymypage-content-loader{,.min}.js` | `media/com_copymypage/js/copymypage-content-loader{,.min}.js` |
| 26 weitere JS-Source-/Min-Paare unter `src/com_copymypage/media/js/` | Entsprechende 52 Pfade unter `media/com_copymypage/js/`, vollständig in der SHA-256-CSV |
| `tools/build-release.php` | — |
| `AGENTS.md` | — |
| `test/milestones/dev0.0.29.md` | — |

Das Paketmanifest unter `pkg_copymypage/` liegt im lokalen, per `.gitignore` ausgeschlossenen Paketbaum. Die neue CSV liegt separat unter `C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-dev-repo-sha256-final.csv`.

### Abschlussprüfungen

| Prüfung | Ergebnis |
| --- | --- |
| XML und Versionsangaben | 30 XML-Dateien gültig, 15 Paare mit Version `0.0.29`. |
| Paketvertrag | 14 eindeutige Teilpakete mit passenden Typen, IDs und Plugin-Gruppen, Installer und zehn Sprachdateien vorhanden. Nach Ausschluss des historisch vorhandenen ZIP-Namens entspricht die lokale Staging-Liste dem Paketmanifest. |
| PHP und Assetregistrierung | Build-Skript besteht PHP-Lint unter PHP `8.4.0`. Beide JSON-Registrierungen sind gültig und bytegleich. Für alle 29 eigenen Assets mit fester Revision stimmen `@version` in Quelle und Min sowie die Cache-Revision in der Registry überein. Terser und clean-css reproduzierten den bisherigen minifizierten Inhalt mit den neuen Versionskommentaren. Die Syntaxprüfung von 58 JavaScript-Dateien und 22 Ticketcart-Tests bestanden. |
| Rekursiver SHA-256-Abgleich | 925 Zuordnungen, davon 871 `IDENTICAL`, 0 `DIFFERENT`, 12 `DEV_ONLY` und 42 `REPO_ONLY`. Seit dem Abgleich nach der Quellsynchronisierung änderten sich genau die 74 oben genannten Dateipaare. Die 54 dokumentierten Ausnahmen stimmen mit dem bisherigen Stand überein. |
| Archiv- und Update-Stand | Der Bestand aus 129 bestehenden ZIPs ist bytegleich. `dist/update.xml` und die Changelog-Datei behalten ihre bisherigen Hashes. Die Update-Prüfsumme für `0.0.29` folgt auf das endgültige Archiv. |

Die Paketprüfung dieses Schritts war statisch. Die Installations- und Updateprüfung des Paketpatches steht im nachfolgenden Testbericht. [Finaler SHA-256-Abgleich](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-dev-repo-sha256-final.csv)

## Quellsynchronisierung und Paketprobe · 04.12.2026

**PASS für die Quellsynchronisierung und den getesteten Paketvorschlag.** Die lokale `AGENTS.md` entsprach nach Normalisierung der Zeilenenden dem aktuellen `main`. Alle 28 freigegebenen Pfadpaare stimmten vor dem Eingriff mit ihren dokumentierten Ausgangshashes überein. Nach der gezielten Kopie waren DEV und Repository für alle 28 Dateien bytegleich. Die drei Betriebsdokumente beziehungsweise Ignore-Regeln unter `tools/hetzner-webcron/` wurden auf `webcron.php` ausgerichtet. Die historische Anleitung ist entsprechend gekennzeichnet. Die verweiskorrigierte lokale Produktionsnotiz bleibt im ignorierten Verzeichnis `docs/`.

| Gruppe | Repository-Ziele |
| --- | --- |
| 17 bestehende CopyMyPage-Dateien | `src/com_copymypage/site/src/Service/{NativeCleanupTask,OrderCheckoutService,PaymentIntegrationContract,PaymentMailScope,PaymentOutboxService,ReservationCleanupService}.php`, `src/com_copymypage/site/tmpl/ticketselection/default.php`, `src/com_copymypage/media/joomla.asset.json`, `src/com_copymypage/media/css/template{,.min}.css`, `src/com_copymypage/media/js/copymypage-{content-loader,ticket-cart}{,.min}.js`, `src/plg_system_copymypage/src/Extension/CopyMyPage.php`, `src/plg_task_copymypage/services/provider.php`, `src/plg_task_copymypage/src/Extension/CopyMyPage.php` |
| 8 UIkit-Dateien | Unter `src/com_copymypage/media/` je vier CSS-Dateien `css/uikit/uikit{,-rtl}{,.min}.css` und vier JavaScript-Dateien `js/uikit/uikit{,-icons}{,.min}.js` |
| 3 neue Dateien | `src/com_copymypage/site/src/Service/IntegrationSourceProfiles.php`, `src/com_copymypage/site/src/Service/integration-profiles.json`, `tools/hetzner-webcron/webcron.php` |

Der vollständige erneute [SHA-256-Abgleich](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-dev-repo-sha256-nach-sync.csv) enthält absolute Pfade und Prüfsummen. Der Vorher-nachher-Vergleich aller 925 Zeilen bestätigte genau die 28 freigegebenen Übergänge. `DIFFERENT` sank von 25 auf 0, `DEV_ONLY` von 15 auf 12. `IDENTICAL` stieg von 843 auf 871. Die zwölf verbleibenden DEV-Einträge sind zwei synthetische Sitzplan-Fixtures und zehn zentrale Modulsprachen. Die 42 Einträge `REPO_ONLY` bestehen aus 39 repositoryeigenen Medienvorlagen und drei historischen Webcron-Programmen.

Der Joomla-Moduldispatcher lud in `de-DE`, `en-GB`, `es-ES`, `fr-FR` und `it-IT` zuerst die zentrale `language/<Tag>/mod_copymypage_dev.ini`. Dieser Pfad lieferte in jeder Sprache 0 von 4 `MOD_COPYMYPAGE_DEV_OG_*`-Schlüsseln. Der explizite modullokale Ladeaufruf in der Onepage-View lieferte alle vier. Die fünf zentralen `.sys.ini` stimmen bytegleich mit den modullokalen Dateien überein. Eine spätere Bereinigung sollte die modullokale Paketquelle vereinheitlichen und vor dem Entfernen der zentralen Kopien die abweichenden Übersetzungen in Deutsch, Spanisch und Französisch abgleichen.

UIkit **3.25.31** wurde als Satz aus CSS, RTL-CSS, JavaScript und Icons abgeglichen. In der Joomla-Assetregistrierung stimmen alle drei UIkit-Versionseinträge und die Min-Pfade. Die vier UIkit-Source-/Min-Paare ließen sich mit clean-css und esbuild aus den synchronisierten Quellen bytegleich reproduzieren. Gleiches gilt für die Projekt-CSS- und JavaScript-Paare mit clean-css und Terser, abgesehen von abschließenden Zeilenenden. PHP-Lint für zwölf Dateien, Syntaxprüfung aller acht synchronisierten JavaScript-Dateien, beide JSON-Dateien, CSS-`calc()`-Abstände und der Ticketcart-Regressionslauf mit 22 Tests bestanden. [UIkit-Herstellerstand 3.25.31](https://github.com/uikit/uikit/tree/v3.25.31)

### Isolierte Paketprobe vor Freigabe

Den Eintrag `copymypagepaypal` aus `pkg_copymypage/pkg_copymypage.xml` streichen und `tools/build-release.php` beim Erzeugen der Einzelarchive sowie beim Einfügen vorhandener Archive um den Ausschluss dieses Plugins ergänzen. Ein bereits im Staging liegendes Alt-ZIP würde andernfalls trotz des Manifestwechsels in das Gesamtpaket gelangen. Die Quellen, das bestehende Alt-ZIP und die Paketdateien im Arbeitsbereich behielten ihren bisherigen Stand. Das gemeinsame Datenbankschema wird weiterhin durch den Installer von `com_copymypage` bereitgestellt. [Prüfbarer Vorschlag](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-paketvertrag-vorschlag.diff)

Das temporäre Paket lag ausschließlich im isolierten Labor `C:/wamp/www/joomla6_test/tmp/cmp-package-194`. Getestet wurden Joomla 6.2.1, DPCalendar 10.12.4 und PHP 8.4.0 mit zwei synthetischen Installationen im getrennten Schema `joomla_db_test`. Das ZIP enthielt 14 deklarierte Teilpakete. Ein absichtlich vorliegendes altes PayPal-Teilpaket wurde weder verändert noch eingebunden. Joomla durchlief die Neuinstallation und das Update aus dem vorhandenen `dev0.0.28`-Archiv ohne Versionssprung. Beim Update blieben Paket-ID, Erweiterungsdatensatz und sämtliche Dateihashes des deaktivierten Altplugins sowie zwei synthetische Zahlungs- und Maildatensätze erhalten. Bei der anschließenden Deinstallation des aktualisierten Hauptpakets blieben Altplugin und beide Datensätze ebenfalls erhalten. Joomla entfernt dabei die weiterhin im aktuellen Paket deklarierten Erweiterungen. Bei der Neuinstallation waren weder das historische Plugin noch historische Datensätze vorhanden.

Beide Installationsstände bestanden je zehn Assertions im kostenpflichtigen nativen Checkout bis zum originalen DPCalendar-Zahlweg und je zehn im kostenlosen Checkout einschließlich der simulierten Mailgrenze. Ein nativer Webcron ohne Task-ID gab in beiden Installationen jeweils die abgelaufene ungebuchte Reservierung frei, erhielt Buchung und fünf Tickets und schrieb Exitcode 0 in die Joomla-Historie. Provider- und Mailtransporte waren gesperrt. Die native Buchungslöschung blieb deaktiviert. Der erste CLI-Installationslauf meldete fehlende Installer-Kontextkonstanten; die Wiederholung im Administrator-Kontext beseitigte diese Meldungen. Im alten Vergleichsarchiv erschien zusätzlich dessen historische Integrationsprüfung. Der neue Paketkandidat meldete im Administrator-Kontext nur den Hinweis zur Konfiguration von „Content – Confirm Consent“. [Paketprotokoll](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-paketprobe.txt) · [Administrator-Gegenprobe](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-paketprobe-admin.txt)

Der native Wrapper ist getrennt installierbar und pausiert in DEV.

## Autoritative Entwicklungsübernahme · Issue #194 · 03.12.2026

**PASS für den übernommenen DEV-Stand.** In `C:/wamp/www/joomla6` waren Joomla 6.2.1 mit registriertem Schema `6.2.1-2026-11-13` und DPCalendar 10.12.4 installiert. Die lokale `AGENTS.md` entsprach nach Zeilenende-Normalisierung dem aktuellen `main`. Die Herstellerdateien in DEV bestanden die sieben einschlägigen Vertragsprüfungen für native Löschung, Checkout und Mail.

### Übernahmeinventar

Quellwurzel ist `C:/wamp/www/joomla6_test/tmp/cmp-native-webcron`. DEV-Ziele sind relativ zu `C:/wamp/www/joomla6` angegeben. `privat/` bezeichnet `C:/Users/User/Documents/CopyMyPage-private/webcron` außerhalb des WAMP-Webroots. Die neun Originale liegen mit relativer DEV-Verzeichnisstruktur unter `C:/Users/User/Documents/CopyMyPage-private/backup/dev0.0.29-194`. Der Dateivergleich vor der Übernahme ergab bei den ausgewählten Dateien ausschließlich die Kandidatenänderungen.

| Quelle relativ zur Kandidatenwurzel | Ziel relativ zu DEV oder `privat/` | SHA-256 vorher | SHA-256 übernommen |
| --- | --- | --- | --- |
| `site/components/com_copymypage/src/Service/IntegrationSourceProfiles.php` | `components/com_copymypage/src/Service/IntegrationSourceProfiles.php` | `—` | `9a9637f7f956fa3c96d1bb4905307a489040e78163796d4bacbfe4e55899fc67` |
| `site/components/com_copymypage/src/Service/integration-profiles.json` | `components/com_copymypage/src/Service/integration-profiles.json` | `—` | `a8d8bfcedf82bfa818c75b02dea441f30312864076841e2ab9fa55081f202afb` |
| `site/components/com_copymypage/src/Service/PaymentIntegrationContract.php` | `components/com_copymypage/src/Service/PaymentIntegrationContract.php` | `26fa0ad6e15984138cda75fb0f0674b1455c5c9ddce61e3440dcc2072a6e286e` | `045b05881c7960b5243a6f0a3a090d8c6023636e1f54739b8f7eac40b41935f2` |
| `site/components/com_copymypage/src/Service/NativeCleanupTask.php` | `components/com_copymypage/src/Service/NativeCleanupTask.php` | `063c64b2160291c5d98aab216c2c1290ff677d56170b2cd75e71de073ec13ef8` | `4043e37bbe6bdd676693adbf986a0fc2c59212365c15ca14b7e98f8127de7474` |
| `site/components/com_copymypage/src/Service/ReservationCleanupService.php` | `components/com_copymypage/src/Service/ReservationCleanupService.php` | `f2d396953687e9e9c67dab3f982027097e3ddb131923ebb89433a694c21e2ac4` | `0148d94949661c4274e5f42f0943423f5a9e71708e6afca7de66a4ab89f4ea59` |
| `site/components/com_copymypage/src/Service/PaymentMailScope.php` | `components/com_copymypage/src/Service/PaymentMailScope.php` | `311c4423fdbe5f5d07da5efc462240d5d387a48d71f68aaa45ce766551e81295` | `b2443a3f92d897ee65508d8b7e53e67106bd719b52a35a508d0e27d8309c954b` |
| `site/components/com_copymypage/src/Service/PaymentOutboxService.php` | `components/com_copymypage/src/Service/PaymentOutboxService.php` | `030b560af56b25ec392722c72cc56c05ea4564c8da795a057ecd1dbe0b7ab7cc` | `3c1efaf10b183b886caed11e2d54abd5106cc97ae270bbefa897240fbeed6787` |
| `site/components/com_copymypage/src/Service/OrderCheckoutService.php` | `components/com_copymypage/src/Service/OrderCheckoutService.php` | `7b3f9211c3fe71a3dda30e9c6a746aaaea93774c16b3a8585359a18437975522` | `67062554a2bf30046e45c390197523599eba5a0f0471bcffcf8d59383380392d` |
| `site/plugins/task/copymypage/services/provider.php` | `plugins/task/copymypage/services/provider.php` | `78ef3172b0ca8a722f68d2ce5d321dfb4325e13db4f3d4a0bb3f0b2a363b25ea` | `f69f47de7eeba00cca8e2efdd8d22ce4614ac84a67055177a7a237520702365d` |
| `site/plugins/task/copymypage/src/Extension/CopyMyPage.php` | `plugins/task/copymypage/src/Extension/CopyMyPage.php` | `d636123d9fbde5bd7f8c3fd7a98cdb97ddee7e9c83da56114d2d1d91e55e5a8e` | `a911bed5d396b467d7fdda0e8df0e13a076435c39da090dbe18e20e91d0e6db6` |
| `site/plugins/system/copymypage/src/Extension/CopyMyPage.php` | `plugins/system/copymypage/src/Extension/CopyMyPage.php` | `887bcd665d844a8a67805251dd2039a68bfb051d2cccea2dc3a675945f53f64d` | `7e71d276d567771fbfa0ac02e213ab6c0db0fc6bbf482eb778c01d2ffed5344a` |
| `private/webcron.php` | `privat/webcron.php` | `—` | `e0670b8f80b0914dbff86d36b4025f6735163ccaf2410a41c3d2767f2d9713f1` |
| `private/webcron.config.php` | `privat/webcron.config.php` | `—` | `0ad10c5ffdcdb56d54ea9f5a842ec049e6cbdad7d0482cda2b95788ee362b87c` |

Die elf Anwendungsdateien und das private Programm stimmen bytegleich mit dem schlanken Kandidaten überein. Für die private Konfiguration wurde aus der Testvorlage (SHA-256 `3b04c134a06605ea21151f5d412a3e914bd88c548d3f5840959275ed886e8e8a`) eine DEV-Fassung mit lokalem DEV-Pfad und leerem Schlüssel erstellt. Die private Datei `webcron.pause` hält den Wrapper an. Der vollständige Transfernachweis mit absoluten Pfaden, Quell- und Zielhashes steht in `C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-194-uebernahme.csv`.

`PaymentOutboxService.php` gehört zur Übernahme, da es im kostenlosen Checkout den Versand nach Commit absichert. Der historische Provider, seine Zahlungs- und Recovery-Dateien sowie Daten bleiben im Altbestand. Der alte Phase-2-Integritätsnachweis und seine Aktivierungsvoraussetzungen wurden nicht installiert. Aufrufe, die den historischen Integritätsnachweis verlangen, bleiben damit gesperrt. Joomla- und DPCalendar-Herstellerdateien, Testkonfigurationen, synthetische Zugangsdaten und Datenbanken wurden nicht nach DEV übertragen.

### Gezielte Abnahme des übernommenen Stands

PHP-Lint war für alle zwölf übernommenen PHP-Dateien erfolgreich. Die Profil-JSON wurde syntaktisch geprüft. Alle 13 Zielhashes und alle neun Sicherungshashes wurden erneut bestätigt. Der pausierte private DEV-Wrapper lieferte Exit 0 ohne HTTP-Aufruf und ohne Pending-Datei.

Die Funktionsläufe fanden ausschließlich in der verifiziert isolierten Kopie `C:/wamp/www/joomla6_test/tmp/cmp-native-webcron/adoption-621` statt. Joomla wurde mit dem nativen Paket auf 6.2.1 aktualisiert, DPCalendar 10.12.4 eingerichtet und der tatsächlich übernommene CopyMyPage-Stand aus DEV in die Kopie übernommen. Die elf Anwendungsdateien und das dort gestartete private Programm wurden gegen die DEV-Hashes verifiziert. PHP 8.4.0, MySQL 9.1.0, separate Testdatenbank `joomla_db_test`, synthetische Buchungen, echter Joomla-HTTP-Einstieg auf Loopback. Provider-HTTP und SMTP waren simuliert. Externe Transporte waren gesperrt.

| Prüfung | Ergebnis |
| --- | --- |
| Kostenpflichtiger Checkout | 10 Assertions, nativer DPCalendar-Zahlweg erreicht, keine eigene Provider-Abhängigkeit |
| Kostenloser Checkout | 10 Assertions, Cart und Tickets konsistent, Mailgrenze mit simuliertem Versand nach Commit |
| Native DPCalendar-Löschung | 496 Assertions mit mysqli und 496 mit PDO MySQL. ACL, erhaltene bezahlte und ungeklärte Buchungen, Sperren, Transaktionsgrenzen und Audit-Rollback nach #192 bestanden. |
| Nativer Webcron ohne `id` | Logrotation, Session GC, Sitzfreigabe und qualifizierte Löschung mit nativer Historie. Update Notification mit deaktivierten Feeds ebenfalls Exit 0. Die Wiederholung vor Fälligkeit erzeugte keinen zusätzlichen Lauf. |
| Fehlende Löschfreigabe und konkurrierende Trigger | Löschung Exit 5 bei erhaltener Buchung und fünf Tickets. Unabhängiger Cart wurde freigegeben. Native Task-Sperre blockierte einen zweiten Start. Der Webcron wies die gleichzeitige Aktivierung mit Lazy ab. |
| Unbestätigter Request | Reale Loopback-Anfrage mit cURL-Timeout durch eine temporär blockierte MySQL-Tasktabelle. Der zweite Prozess trat hinter die Prozesssperre zurück. Der anschließende Lauf verweigerte die Wiederholung. Die Historie bestätigte den Abschluss der ursprünglichen Anfrage. |

Die Testprotokolle stehen in `C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-194-regressionen.txt`. Der Loopback-Server wurde beendet und 106 ausschließlich synthetische Tabellen dieser Prüfinstanz wurden entfernt.

DEV hatte bei Beginn den Lazy Scheduler aktiv und den Webcron deaktiviert. Die Löschdefinition #7 war bereits veröffentlicht. Konfiguration, Taskzähler und letzte Historien-ID waren unmittelbar vor und nach der Dateikopie identisch. Eine spätere lesende Kontrolle sah native Läufe über den bestehenden Scheduler. Die Sitzfreigabe #6 erhielt Exit 0. Die beobachteten Läufe von #7 erhielten Exit 5 mit `CMP native cleanup task definition requires explicit approval`. Seit dem Kopierzeitpunkt war kein neues CopyMyPage-Lösch-Audit vorhanden. Die Freigabedatei wurde in DEV nicht angelegt. Der bestehende veröffentlichte Lösch-Task wird daher bei weiterhin aktiver Lazy-Ausführung bis zur fachlichen Entscheidung als abgewiesen protokolliert.

### Übernahmeliste für die spätere Hetzner-Testumgebung

1. Einen unterstützten Zielstand mit DPCalendar 10.12.4 und registriertem Joomla-Schema feststellen. Die elf Anwendungsdateien aus dem Inventar als zusammengehörigen Satz übertragen. Die priorisierten Ziele vorab sichern. #195 qualifiziert DPCalendar 11 separat.
2. Joomla-Systemplugins `schedulerunner`, `tasknotification` und `copymypage` sowie die benötigten Taskplugins prüfen. Im Webcron-Betrieb Lazy deaktivieren und Webcron mit Joomla-Schlüssel aktivieren. Aktive Webtasks auf die freigegebenen Systemroutinen und die Sitzfreigabe beschränken. Die native Löschroutine erst nach #189 fachlich freigeben. Erfolgsmails in der nativen Taskkonfiguration deaktivieren.
3. Alt-Cron pausieren und laufende Requests abwarten. Die alte `pending-request.json` und eine gegebenenfalls vorhandene neue `webcron.pending` samt Historie und Logs erhalten. Ein ungeklärter Zustand blockiert die Umstellung, bis Joomla-Historie, Task-Lock und gegebenenfalls der Buchungs- und Sitzbestand abgeglichen sind.
4. `webcron.php` und eine zielseitig ausgefüllte `webcron.config.php` privat bereitstellen. URL, Schlüssel und `joomla_root` aus dem bestätigten Hetzner-Ziel beziehen. Die Konfigurationsdatei nur dem Cronkonto zugänglich machen. PHP CLI mit cURL und mysqli sowie Schreibrecht für Sperr- und Pending-Dateien prüfen. Mit `webcron.pause` vorbereiten, danach gemäß Zielabnahme ausschließlich den neuen CLI-Aufruf im vereinbarten Cron-Takt aktivieren.
5. Native Joomla-Ausführungshistorie auf fällige Task-IDs, Exitcodes und Folgetermine prüfen. HTTP-Erfolg bestätigt den Aufruf, der fachliche Erfolg steht in der Historie. Für den Rückfall den neuen Cron pausieren und offene Requests klären, danach gesicherte Anwendungsdateien sowie das zuvor bestätigte Profil und die Konfiguration gemeinsam wiederherstellen. Genau einen Scheduler-Trigger freigeben.

### Rekursiver SHA-256-Abgleich DEV ↔ Repository

Vollständige CSV unter `C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.29-dev-repo-sha256.csv`. Sie enthält 925 eindeutige Zuordnungen mit absoluten Pfaden, SHA-256, Abweichungsgrund und empfohlener Synchronisierungsrichtung. Eingelesen wurden 883 DEV-Dateien und 910 Dateien im Repository-Arbeitsbereich. Der Abgleich folgte den Joomla-Manifesten und dem Paketvertrag, darunter Site-/Administrator-Trennung, Medienziele, zentrale Paket- und Template-Sprachen sowie die privaten Programme. Die CSV wurde auf eindeutige Pfade, gültige Hashes und korrekte Statuskombinationen geprüft.

| Status | Anzahl | Einordnung |
| --- | ---: | --- |
| IDENTICAL | 843 | Rohbytes stimmen überein. |
| DIFFERENT | 25 | Neun übernommene Codeänderungen, acht UIkit-Dateien aus DEV 3.25.31 gegenüber 3.25.19 im Repository und acht weitere Abweichungen in Template, CSS/JS und Assetregistrierung. Keine reine CRLF/LF-Abweichung. |
| DEV_ONLY | 15 | Zwei neue Vertragsdateien, der private Wrapper, zehn zusätzliche zentrale `mod_copymypage_dev`-Sprachdateien und zwei installierte Kopien versionierter Sitzplan-Testfixtures. Die CSV kennzeichnet die Zusatzsprachen mit Referenzhashes und die Fixtures mit Ausschlussgrund für `src`. |
| REPO_ONLY | 42 | 39 Arbeitsvorlagen und Vorschauen unter `media_local` sowie drei Programme des bisherigen privaten Wrappers. |

Ausgenommen waren Joomla- und DPCalendar-Herstellerdateien, Datenbanken, Laufzeitdaten, Buildarchive, Repository-Dokumentation und die eigentlichen Testquellen. Apache-Konfigurationen und private Laufzeitkonfigurationen, Schlüssel, Logs, Locks und Pending-Dateien sind kein Gegenstand des Hashabgleichs. Es wurde ausschließlich inventarisiert und keine Quelle synchronisiert.

**Bereit für die Releasevorbereitung nach Sichtung und Freigabe der Zuordnungen.** Vor der Paketfreigabe ist die Abhängigkeit im bisherigen Paketvertrag zu klären. `pkg_copymypage.xml` enthält das historische PayPal-Plugin, dessen Postflight bei Installation und Update `assertQualified()` aufruft. Die Quellprüfung ergibt, dass dieser Aufruf mit dem übernommenen DEV-Stand am fehlenden alten Integritätsmanifest scheitern würde. Der native Betrieb braucht diesen Postflight nicht. Eine Paketinstallation oder -änderung war nicht Teil der Übernahme.

Die bestehenden Unterschiede bei Assets und zentralen Zusatzsprachen sind getrennt zu entscheiden. Die fachliche Löschfreigabe nach #189, DPCalendar 11 nach #195 und die HTTPS-/Cron-Abnahme bei Hetzner bleiben offen. Es erfolgten keine Paketierung, Versionsänderung, Git-Schreiboperation oder Bereitstellung. [Issue #194](https://github.com/marc-heinrich/CopyMyPage/issues/194) · [Issue #189](https://github.com/marc-heinrich/CopyMyPage/issues/189) · [Issue #195](https://github.com/marc-heinrich/CopyMyPage/issues/195)

## Nativer Webcron · Isolierte Vorqualifikation · 03.12.2026

Der aktuelle Kandidat liegt unter `C:/wamp/www/joomla6_test/tmp/cmp-native-webcron`. Die lokale `AGENTS.md` stimmte nach Zeilenende-Normalisierung mit `main` überein. Ausgangsstände waren Joomla 6.2.1 / DPCalendar 10.12.4 in `joomla6` und Joomla 6.2.2 / DPCalendar 11.0.0 im Testlabor. Der Kandidat wurde aus dem vorhandenen 6.2.0-Quellbaum in einer separaten synthetischen Joomla-Site aufgebaut.

### Hersteller-Schnittstellen

| Vergleich | Auswirkung auf CopyMyPage |
| --- | --- |
| Lazy Scheduler und Webcron | Beide starten über `Scheduler::runTask()` dieselbe native Warteschlange. Der Lazy Scheduler wird aus der Seite per AJAX ausgelöst, unterdrückt Fehler und kann bei einem Verbindungsabbruch weiterlaufen. Webcron prüft den Joomla-Schlüssel, ist auf das Frontend beschränkt und meldet geworfene Task-Ausnahmen an `com_ajax`. Ohne `id` wird höchstens ein fälliger Task ausgewählt. Mit `id` setzt der Scheduler in allen drei Versionen `bypassScheduling`. |
| Joomla 6.2.0 → 6.2.1 | Zusätzlich zur globalen Scheduler-Sperre prüfen Auswahl und Update der Taskzeile auf freie oder abgelaufene Sperren. Individuelle Lognamen werden auf sichere Dateinamen im Logordner begrenzt. Ein alternativer SMTP-Transport verwendet jetzt explizit eigene Angaben für Host und Zugangsdaten, und der Mailer verwirft bei Transportwechsel einen alten OAuth-Zustand. Endpunkt, Planungsübergabe und native Historie bleiben kompatibel. |
| Joomla 6.2.1 → 6.2.2 | In ScheduleRunner, `com_ajax`, Scheduler-Ausführung, TaskNotification, den betrachteten System-Tasks und den geprüften Mailpfaden ergab der Quellvergleich keine Schnittstellenänderung. Das registrierte Joomla-Schema bleibt `6.2.1-2026-11-13`. |
| DPCalendar 10.12.4 → 11.0.0 | `deleteBookings(ExecuteTaskEvent): int` und die Buchungskriterien bleiben erhalten. Die Routine baut Abfragen mit `createQuery()`. Das Task-Plugin bindet jetzt einen Dispatcher explizit ein. Die Buchungslöschung reicht ihn an `SetupForMail` weiter. `TicketsModel` akzeptiert auch mehrere Booking-IDs und bildet dafür einen abweichenden Cache-Schlüssel. Das Buchungsmodell und der Buchungscontroller dispatchen typisierte Events. Der PayPal-Elternvertrag empfängt nun etwa `PaymentNewEvent`, `PaymentProvidersEvent` und `PaymentCallBackEvent` anstelle der alten positionalen Argumente. Der vorhandene CopyMyPage-Aufruf zur Providerliste verwendet noch das alte Event. Die neue Version benötigt eine eigene Freigabe der betroffenen Buchungspfade. |

### Kandidat und Schutzgrenzen

- `private/webcron.php` und `private/webcron.config.php` ersetzen die private Kombination aus Shell, PHP-Runner, Operationsdatei, Quellkatalog und Integritätsmanifest. Der Wrapper ruft die native Warteschlange ohne `id` über HTTPS auf. Standard sind vier Einzelaufrufe mit je 45 Sekunden Gesamtfrist und fünf Sekunden Verbindungsfrist. Der Schlüssel steht im POST-Body. Die kurze lesende Prüfung von Joomla-Konfiguration und aktiven Erweiterungen verhindert einen Aufruf ohne CopyMyPage-Löschadapter, ScheduleRunner oder TaskNotification. Joomla verwaltet Fälligkeit, Reihenfolge, Datenbanksperren und Historie. Der Wrapper nutzt eine prozessgebundene Dateisperre und hält vor jedem Request eine Pending-Datei fest. Beim Timeout kann Joomla noch weiterlaufen. Die Freigabe der Pending-Datei erfolgt nach Kontrolle der nativen Historie und des jeweiligen Taskzustands. `webcron.pause` hält Aufrufe bei geplanten Updates an.
- `plugins/system/copymypage/src/Extension/CopyMyPage.php` prüft am Webcron-Einstieg die gegenseitige Ausschließlichkeit, einen offenen Joomla-Update-Marker und den erlaubten Taskumfang. Joomla prüft den Schlüssel weiterhin selbst. Die Systemroutine, die native DPCalendar-Löschung und die Sitzfreigabe verbleiben als native Scheduler-Tasks. Ein HTTP-200 mit JSON-`success=true` bestätigt den Aufruf. Der fachliche Exitcode steht in der nativen Historie. `success_mail=0` bleibt eine native Task-Einstellung.
- `NativeCleanupTask.php`, `NativeCleanupMVCFactoryProvider.php`, die beiden Löschmodell-Adapter, `NativeReservationService.php` und `ReservationCleanupService.php` sichern den Löschpfad. Dazu gehören die echte ACL des Task-Eigentümers, der unveränderte gesperrte Taskdatensatz, die Freigabe der konkreten Definition, die erneute fachliche Auswahl unter Sperren, der Bestandsschutz und der gemeinsame Rollback von Buchung, Tickets, Cart, Inventar und Audit. Die Freigabe liegt als `Task-ID:SHA-256` in `.cmp-native-cleanup-approved`. Der bestehende Hash bezieht sich auf `created_by|params|execution_rules|cron_rules` aus der DB. Bei fehlender Freigabe oder unbekanntem Vendor-Vertrag erhält ausschließlich die native Löschroutine Exit 5.
- `PaymentIntegrationContract.php`, `IntegrationSourceProfiles.php` und `integration-profiles.json` bleiben für die jeweils benutzten Hersteller-Schnittstellen relevant. Löschung, nativer Checkout, Mail-Rendering und sicherer Versand nach Commit prüfen ihren jeweiligen Vertrag. Die Sitzfreigabe prüft die Joomla-Installation und ihr eigenes Schema. Der Webcron und diese Einstiegspfade benötigen kein Byte-Manifest der gesamten Phase-2-Anwendung und keinen Generation-Header. Der historische Zahlungsstand und seine Dateien bleiben als Altbestand erhalten.
- `plugins/task/copymypage/services/provider.php` und `plugins/task/copymypage/src/Extension/CopyMyPage.php` laden die eigenen Zahlungsdienste nur bei ausdrücklich aufgerufenen historischen Optionen. `OrderCheckoutService.php` löst den Versanddienst bei benötigter Mail-Zurückstellung auf. `PaymentMailScope.php` behält für kostenlose native Buchungen den Mailvertrag und den Versand nach Commit bei. Der bezahlpflichtige native Checkout erreicht die originale DPCalendar-Zahlseite ohne eigenen PayPal-Provider.

### Aktuelle Prüfergebnisse im Testlabor

PHP 8.4.0, MySQL 9.1, synthetische Carts, Tickets und Benutzer. Die PHP-Sites wurden ausschließlich per Loopback-HTTP angesprochen. HTTP/Sockets und Mail waren in den Webprozessen für externe Verbindungen deaktiviert. Die Checkout-Fixtures simulieren Provider-HTTP und SMTP. Das Testschema `joomla_db_test`, seine schema-spezifischen DB-Rechte, die dedizierten Präfixe und die kanonischen Schreibpfade für Temp, Log, Cache und Sessions wurden geprüft.

| Joomla | DPCalendar | Ergebnis |
| --- | --- | --- |
| 6.2.0 | 10.12.4 | Nativer HTTP-Webcron mit nativer Historie. Buchungslöschung und Sitzfreigabe Exit 0. Die MySQL-Regressionssuite bestätigte je 496 Assertions mit mysqli und PDO einschließlich ACL, Konkurrenz, Zahlungsbestandsschutz und Audit-Rollback nach #192. Kostenpflichtiger und kostenloser `OrderCheckoutService::checkout()` mit je 10 Assertions. |
| 6.2.1 | 10.12.4 | Nach realem Joomla-Update native Systemtasks, Löschung und Sitzfreigabe jeweils Exit 0. Beide Checkout-Fixtures mit je 10 Assertions. |
| 6.2.2 | 10.12.4 | Nach realem Joomla-Update dieselben Webcron- und Checkout-Ergebnisse, jeweils 10 Checkout-Assertions. |
| 6.2.2 | 11.0.0 | Der native Löschvertrag meldete Exit 5. Buchung, fünf Tickets und ihre Plätze blieben erhalten. Ein separater verfallener Sitzplatz wurde freigegeben. Logrotation, Session GC und die Updatebenachrichtigung ohne aktive Updatefeeds liefen mit Exit 0. Der Anwendungstest sperrte auch die nativen Checkout-Einstiege an den geänderten Vendor-Verträgen. |

- In jeder positiven Webcron-Buchungsprobe wurden die Buchung und fünf native Tickets gelöscht, der Buchungscart abgeschlossen, der verfallene Cart getrennt beendet, sechs Plätze freigegeben und genau ein Lösch-Audit gespeichert. Die Inventarversion stieg von 5 auf 7. Die native Historie bestätigte Exit 0. Ein unmittelbarer Wiederaufruf fügte keinen Lauf hinzu. Ein aktiver nativer Task-Lock verhinderte einen weiteren Start. Nach Freigabe lief der fällige Task.
- In Joomla 6.2.0 erzeugte der Lazy-Endpunkt nur bei aktivierter Lazy-Konfiguration einen Lauf. Mit gleichzeitig aktivierten Triggern wies der Webcron-Einstieg den Webcron-Aufruf ab. Ein ungültiger Schlüssel führte ebenfalls zur Abweisung. Der gezielte Webcron-Aufruf für eine noch nicht fällige Session-GC-Routine erzwang dagegen einen Lauf. Der Kandidat verwendet ausschließlich den Aufruf ohne `id`.
- Die beiden Joomla-Updatepakete durchliefen native Extraktion, Laden des Update-Markers und SQL-/Installer-Finalisierung. Der direkte HTTP-Einstieg wies den Webcron während des offenen Updates ab. Der private Runner war während der Updates pausiert.
- Das DPCalendar-Free-Paket 11.0.0 aktualisierte nicht alle kommerziellen Buchungsquellen. Die Probe auf dem gemischten Quellstand sperrte die Löschung bei `TicketsModel.php`. Die Wiederholung mit den vorhandenen installierten 11.0.0-Quellen für Komponente und Plugins sperrte sie bei `BookingModel.php`. Dieser Befund begründet die gezielte Prüfung des zusammenhängenden DPCalendar-Löschvertrags.
- Bei einem realen lokalen HTTP-Timeout durch eine temporär blockierte MySQL-Tasktabelle blieb `webcron.pending` erhalten. Der konkurrierende Wrapper trat hinter die Prozesssperre zurück. Ein weiterer Aufruf verweigerte die Wiederholung. Nach Freigabe der Tabelle bestätigte Joomla in seiner Historie, dass der ursprüngliche Task noch beendet wurde.
- Eine frische Joomla-6.2.0-Site verifizierte den finalen Wrapper bytegleich zu den Updateproben. Bei einer falschen Freigabe der Taskdefinition erhielt die Löschung Exit 5 und die Sitzfreigabe Exit 0. Ein aktivierter historischer Recovery-Task wurde am HTTP-Einstieg abgewiesen. Ein deaktiviertes CopyMyPage-Systemplugin stoppte den Wrapper vor dem HTTP-Aufruf. Die 106 Tabellen der zweiten Site wurden anschließend entfernt. Beide PHP-Testserver wurden beendet und der Hauptkandidat wurde pausiert. Das Aufräumen des zweiten Dateibaums `verify-620` wurde von der automatischen Ausführungsprüfung für den rekursiven Löschbefehl blockiert. Die Dateikopie verbleibt im Testlabor.
- PHP-Lint war für alle 16 geänderten oder neu erstellten PHP-Dateien erfolgreich. `git diff --check` war für den Meilensteinbericht erfolgreich.

Die Wiederholungsdateien liegen unter `tmp/cmp-native-webcron/fixtures`. `verify-620.ps1` baut die isolierte 6.2.0-Site für die HTTP-, Freigabe- und Timeout-Tests auf. `update-matrix.ps1` erwartet die vorbereitete synthetische 6.2.0-Site und die archivierten Updatepakete. `http-matrix.ps1 -Booking <freie synthetische ID> -DeleteExit <0 oder 5>` prüft das erwartete Ergebnis im aktiven Loopback-Testserver. Die angepasste lokale MySQL-Fixture nutzt `--installed-candidate --core-root=<Test-Site> --driver=mysqli|mysql` sowie optional `--suite=native-checkout` oder `--suite=free-checkout`. Der bestehende [Testindex](../README.md) dokumentiert die PHP-Optionen für gesperrte externe Transporte.

### Offene Abnahme

Die Kriterien und die Behandlung von finanziell ungeklärten Buchungen bleiben der fachlichen Freigabe nach #189 vorbehalten. Für DPCalendar 11 fehlen die Qualifizierung der Lösch- und Checkout-Anpassungen sowie eine Abnahme auf einem vollständigen Zielpaket. Joomla-Versionskombinationen 6.2.0/6.2.1 mit DPCalendar 11 wurden nicht als eigene HTTP-Matrix aufgebaut. Auf Hetzner stehen HTTPS, die CLI-Laufzeit mit cURL/mysqli, Linux-Prozesssperren, der reale Cron-Takt, PHP-Worker- und OPcache-Verhalten bei Updates sowie die Betriebsüberwachung der nativen Historie aus. Die Auftragsausführung endet im isolierten Testlabor. Der Meilensteinbericht ist die einzige Repository-Änderung. [Issue #194](https://github.com/marc-heinrich/CopyMyPage/issues/194) · [Issue #189](https://github.com/marc-heinrich/CopyMyPage/issues/189) · [Issue #192](https://github.com/marc-heinrich/CopyMyPage/issues/192)

## Historischer Stand · Phase 2

Messung vom 03.12.2026 im isolierten Windows/WAMP-Testlabor für [Issue #194](https://github.com/marc-heinrich/CopyMyPage/issues/194), Meilenstein 30. Fachliche Schutzverträge honorieren [#189](https://github.com/marc-heinrich/CopyMyPage/issues/189) und [#192](https://github.com/marc-heinrich/CopyMyPage/issues/192). Der autoritative lokale Stand und die kanonische `AGENTS.md` von `main` wurden lesend verglichen. Die Regeldateien sind nach Zeilenende-Normalisierung inhaltsgleich. Der [Index dev0.0.28](dev0.0.28.md) enthält die historischen Messungen.

**Phase 2 · PARTIAL.** Die Vertrags-, Integrations- und Updateproben belegen die gehärteten lokalen Schutzpfade. Die vorhandene Gesamtpaket-Reihenfolge passt noch nicht zum Provider-Postflight. Die korrigierte Reihenfolge und der vollständige Joomla-Paketlauf sind offen. Die Web-Laufzeitprobe verwendet den echten Joomla-Dispatcher mit simuliertem Transport. Alte geladene PHP-Schnittstellen wurden deterministisch simuliert. Ein realer Webprozess mit zurückgehaltenem OPcache und die Linux-/Hetzner-Zielmessungen stehen aus.

## Befunde

| Befund | Risiko | Korrektur im isolierten Kandidaten |
| --- | --- | --- |
| Der Profilvergleich leitete Pflichtpfade aus dem ersten JSON-Tupel ab. Der Decoder akzeptierte überschriebenen Inhalt bei doppelten Schlüsseln. | Hoch. Zentrale und fachliche Prüfungen konnten mit gekürzten Katalogen akzeptieren. | Feste Namen und Pflichtpfade im PHP-Vertrag. Schema 2, vollständige Profilobjekte, keine Überschreibungen oder unbekannten Einträge. Tupel werden als Gesamtheit verglichen. |
| Der gemeinsame PHP-Leser, die Kataloge und ausgeführte CMP-Dateien hatten keinen zusammenhängenden Integritätsnachweis. | Hoch. Teilimporte und alte Hilfsdateien waren abhängig vom Einstieg unterschiedlich sichtbar. | Zwei gerichtete Manifeste mit bytegenauen PHP-/Shell-Sollwerten, fester Pflichtliste, gemeinsamer Leserkopie und Katalog-Schema. Wrapper und Runner verwenden `config-shell-v2`. |
| Der Anwendungscheck konnte ein veraltetes Joomla-Schema mit passender Versionsanzeige übersehen. Der Runner sah die Web-Laufzeit erst indirekt über Historie. | Hoch. Updates konnten zwischen Dispatch und fachlichem Einstieg beginnen. | Wiederholte CLI-Prüfung, native Webcron-Bestätigung und Anwendungs-Guards für Schema, Manifest, Marker und Fachvertrag. Pending bleibt bei fehlender oder abweichender Evidenz. |
| Mehrere manuelle und Lazy-Pfade benötigten die fachliche Zulassung vor Ledger-, Sitz- oder Provideraktionen. | Hoch. Ein Runner-Guard erreicht diese Pfade nicht. | Benannte Eintrittsverträge vor dem kritischen Abschnitt. Unbekannter DPCalendar-PayPal-Elternvertrag wird vor dem Laden der Providerklasse geprüft. |
| Der Gesamtpaket-Installer installiert den Provider vor dem System- und Taskplugin. Sein gehärteter Postflight benötigt die dazu passende Site-Generation. | Hoch für Installation und Update. | Kontrollierte Aktivierungsreihenfolge erforderlich. Der Provider muss nach Komponente, System- und Taskplugin folgen. Der private Runner bleibt bis zur Gesamtprüfung suspendiert. |
| Die FCV-Anleitung verwendete einen falschen privaten Pfad. | Mittel. Cronjob oder FTP-Import konnte in das falsche Verzeichnis zeigen. | Lokale Produktionsdokumentation auf `/usr/home/fernbr/private/copymypage-cron` und den relativen FTP-Pfad korrigiert. Joomla-Webroot `/usr/www/users/fernbr`. |

Die [Architekturdokumentation](../../tools/hetzner-webcron/ARCHITECTURE.md) enthält die Zuordnung der Altprüfungen, die fachlichen Eintrittsverträge, die Betriebszustände und das Aktivierungs- und Rückfallverfahren. Die vorhandenen normalisierten Vendor-Sollwerte blieben erhalten. Die PHP-Syntax wird separat geprüft, weil die kontextabhängige Tokenklassifikation einige bereits qualifizierte Joomla-Quellen sonst anders einordnet. Die Sollwerte für geänderte CMP-Dateien wurden am Kandidaten aktualisiert.

## Pflichtmatrix der Kataloge

Der Code legt die Liste fest. Ein Profil muss die gesamten Dateipfade seiner Gruppe als gemeinsames Tupel enthalten. Nur die beiden in der Architektur beschriebenen Katalognamen und das Schema 2 werden gelesen.

| Katalog | Vertragsgruppe | Obligatorische Dateipfade |
| --- | --- | --- |
| Privat | `scheduler` | `plugins/system/schedulerunner/src/Extension/ScheduleRunner.php`<br>`administrator/components/com_scheduler/src/Scheduler/Scheduler.php`<br>`administrator/components/com_scheduler/src/Model/TaskModel.php`<br>`administrator/components/com_scheduler/src/Task/Task.php`<br>`administrator/components/com_scheduler/src/Event/ExecuteTaskEvent.php`<br>`administrator/components/com_scheduler/src/Traits/TaskPluginTrait.php`<br>`plugins/system/tasknotification/src/Extension/TaskNotification.php` |
| Privat | `scheduler_mail_pair` | `administrator/components/com_scheduler/src/Model/TaskModel.php`<br>`administrator/components/com_scheduler/src/Task/Task.php`<br>`libraries/src/Mail/MailTemplate.php`<br>`libraries/src/Mail/Mail.php` |
| Privat | `site_bridge` | `plugins/system/copymypage/src/Extension/CopyMyPage.php` |
| Privat | `seat_release` | `plugins/task/copymypage/src/Extension/CopyMyPage.php`<br>`components/com_copymypage/src/Service/ReservationCleanupService.php` |
| Privat | `payment_recovery` | `plugins/task/copymypage/src/Extension/CopyMyPage.php`<br>`components/com_copymypage/src/Service/PaymentReconciliationService.php`<br>`components/com_copymypage/src/Service/PayPalPaymentService.php`<br>`components/com_copymypage/src/Service/PaymentOutboxService.php` |
| Privat | `native_cleanup` | `components/com_copymypage/src/Service/NativeCleanupTask.php`<br>`components/com_copymypage/src/Service/NativeCleanupMVCFactoryProvider.php`<br>`components/com_copymypage/src/Service/ReservationCleanupService.php` |
| Privat | `integration_gate` | `components/com_copymypage/src/Service/PaymentIntegrationContract.php`<br>`components/com_copymypage/src/Service/IntegrationSourceProfiles.php` |
| Privat | `task_checkfiles` | `plugins/task/checkfiles/src/Extension/Checkfiles.php` |
| Privat | `task_deleteactionlogs` | `plugins/task/deleteactionlogs/src/Extension/DeleteActionLogs.php` |
| Privat | `task_globalcheckin` | `plugins/task/globalcheckin/src/Extension/Globalcheckin.php` |
| Privat | `task_privacyconsent` | `plugins/task/privacyconsent/src/Extension/PrivacyConsent.php` |
| Privat | `task_requests` | `plugins/task/requests/src/Extension/Requests.php` |
| Privat | `task_rotatelogs` | `plugins/task/rotatelogs/src/Extension/RotateLogs.php` |
| Privat | `task_sessiongc` | `plugins/task/sessiongc/src/Extension/SessionGC.php` |
| Privat | `task_sitestatus` | `plugins/task/sitestatus/src/Extension/SiteStatus.php` |
| Privat | `task_updatenotification` | `plugins/task/updatenotification/src/Extension/UpdateNotification.php` |
| Joomla | `booking_mail` | `administrator/components/com_dpcalendar/src/Model/BookingModel.php`<br>`administrator/components/com_dpcalendar/src/Mail/MustacheMailTemplate.php`<br>`administrator/components/com_dpcalendar/src/Mail/NotificationMailTrait.php`<br>`administrator/components/com_dpcalendar/src/Booking/Stages/SendNewBookingMail.php`<br>`administrator/components/com_dpcalendar/src/Booking/Stages/SendPaidBookingMail.php`<br>`administrator/components/com_dpcalendar/src/Booking/Stages/SendNotificationMail.php` |
| Joomla | `joomla_mail` | `libraries/src/Mail/MailTemplate.php`<br>`libraries/src/Mail/Mail.php` |
| Joomla | `mail_transport` | `libraries/vendor/phpmailer/phpmailer/src/PHPMailer.php` |
| Joomla | `outbox_transport` | `libraries/src/Mail/Mail.php`<br>`libraries/vendor/phpmailer/phpmailer/src/PHPMailer.php`<br>`libraries/vendor/phpmailer/phpmailer/src/SMTP.php` |
| Joomla | `native_deletion` | `administrator/components/com_dpcalendar/src/Model/BookingModel.php`<br>`administrator/components/com_dpcalendar/src/Model/TicketModel.php`<br>`administrator/components/com_dpcalendar/src/Model/TicketsModel.php`<br>`administrator/components/com_dpcalendar/src/Table/BookingTable.php`<br>`administrator/components/com_dpcalendar/src/Table/TicketTable.php` |
| Joomla | `native_deletion_task` | `plugins/task/dpcalendar/src/Extension/DPCalendar.php` |
| Joomla | `owned_provider` | `administrator/components/com_dpcalendar/src/Plugin/PaymentPlugin.php` |
| Joomla | `native_payment` | `administrator/components/com_dpcalendar/src/Plugin/PaymentPlugin.php`<br>`components/com_dpcalendar/src/Controller/BookingController.php`<br>`plugins/dpcalendarpay/paypal/src/Extension/PayPal.php` |

## Ausgeführte Regressionen

PHP CLI 8.4.0, MySQL 9.1.0, Joomla 6.2.0, 6.2.1 und 6.2.2 mit DPCalendar 10.12.4. Die native Anwendung wurde mit `--installed-candidate` gewählt, einschließlich Systemplugin und Cleanup-Service. Der reguläre Lab-Root enthält Joomla 6.2.2 und DPCalendar 11.0.0. Alle Positivfälle in der folgenden Tabelle endeten mit Exitcode 0.

| Prüfung | Aktuelle Messung und Seiteneffekte |
| --- | --- |
| [Vertragsmatrix](../com_copymypage/webcron-integration-contracts.php) | 178 Assertions. Alle vier nativen Benachrichtigungsschalter und ihre Defaults sind geprüft. Alle Pflichtgruppen und Tupelmitglieder einzeln entfernt. Frühe Ablehnung fehlender, beschädigter und alter Bibliothek. Katalogrevision mit passendem synthetischem Tupel qualifiziert bei unverändertem PHP. Teilstand und abweichende Laufzeitgeneration erzeugen keinen Dispatch. Lauf vor Intent verhindert Request und Pending-Datei. Ein bereits ausgelöster Request mit unklarer Evidenz behält Pending bytegenau und startet keinen Retry. Ein tatsächlicher Windows-Junction-Test wurde separat abgewiesen. |
| [Native Matrix](../com_copymypage/native-dpcalendar-cleanup-mysql.php) | Je 533 Assertions in 6.2.0 und 6.2.2, je 536 in 6.2.1. Jeweils mysqli und PDO MySQL. Echter nativer Scheduler, Historie, Zähler, Locks, ACL, Idempotenz und getrennte Callback-/Cleanup-Verbindungen. Beim offenen Schema bleibt der Geschäftsbestand unverändert. Bei Generationsabweichung am Joomla-AJAX-Dispatcher bleiben Task- und Geschäftsdaten gleich. Erzwungener Audit-Fehler rollt Buchung, Tickets, Sitzplätze, Warenkorb, Inventar und Audit zurück. |
| Kostenloser Checkout und eigener Payment-/Mailpfad | Je Treiber 10 und 31 Assertions in 6.2.2/10.12.4. Echte native Tickets und Finalisierung. Simulierte Zustellung sieht den Commit. Keine zweite Providertransaktion, Finalisierung oder Mail bei Wiederholung. |
| DPCalendar 11.0.0 | Je Treiber 10 Assertions für die reguläre native Sitzfreigabe und 10 für gesperrte Löschung, Callback und Provider-Bootstrap. Blockierte Wege verändern keine Buchung, keinen Cart, keine Sitze, keinen Audit und lösen keine Provider-Klassenladung aus. |
| Provider-Postflight | Je Treiber 11 Assertions auf 10.12.4 und 10 auf 11.0.0. `install`, `update` und `discover_install` qualifizieren auf 10.12.4 unter CMP-Wartungsmarke mit echter additiver SQL und synthetischen Tabellen. Normale Outbox-Zulassung bleibt währenddessen gesperrt. Auf 11.0.0 scheitern die Hooks vor einer Schema- oder Datenänderung. Uninstall behält den bisherigen Pfad. |
| Ergänzende bestehende Suiten | 11 Action-Log-Fälle mit tatsächlichem Cleanup-Kandidaten, 15 Callback-Fälle mit SQLite-Double, 39 native Reservierungsfälle mit mehreren echten MySQL-Verbindungen und 38 Cleanup-Fälle. Diese letzten drei historischen Treiber behalten ihren bestehenden Repository-Codepfad. Die Kandidaten-Konkurrenz und der #192-Rollback sind gesondert in der nativen Matrix geprüft. |
| Operations und Wrapper | 708 Assertions, darunter 640 konkurrierende synthetische Logeinträge. 14 Wrapper-Fälle mit simuliertem PHP/`flock`/`timeout`. Temporäre Kopien der vorhandenen Tests passten die Katalogprüfung und das Shell-Protokoll an Generation 2 an. PHP-, I/O-, Log- und Monitorgrenzen bleiben lokal. Der Linux-Treiber verweigerte Git Bash erwartungsgemäß mit Exitcode 2. |
| [Paketstruktur](../com_copymypage/webcron-packaging.php) | 20 erforderliche Site-Dateien bytegenau in vier temporären Unterpaketen. Kontrolliert wurden 15 Komponentendateien, je eine System- und Taskdatei sowie drei Providerdateien. Die Kopien enthalten ausschließlich die geprüften Pfade und ihre XML-Manifeste. Der Test hat die ZIPs entfernt. |
| Statisch | 27/27 PHP-Lint, 4/4 JSON und 5/5 Joomla-XML. Bash-Syntax erfolgreich. Bytegleiche Profilbibliothek. Git-Whitespace-Prüfung bestanden. |

Die wiederverwendbaren Befehle und Parameter stehen in [test/README.md](../README.md#webcron-updatekandidat). Die Messung setzte `session.save_path` und `sys_temp_dir` in das Lab und schaltete PHP-Netz- und Mailtransporte über `allow_url_fopen=0` und `disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail` ab. Vendor- und Mailgrenzen wurden simuliert. Durch `--runner` liefen Vertrags- und native Kandidatenproben mit `tmp/cmp-update-robust/webcron/scheduler-central.php`. Git Bash prüfte die Dispatcher-Koordination mit Doubles.

### Reale Updateübergänge

Die native Fixture `joomla-core-update-fixture.php` lief mit `--site=…/core-upgrade-phase2-39aa72f2` und dem privaten Kandidatenrunner. Die Joomla-Installations-SQL erzeugte eine frische synthetische 6.2.0-Site mit eigenem Präfix. Bei jedem Joomla-Paket liefen `--phase=extract`, `inspect`, `finalise`, `inspect`. DPCalendar wurde mit `--phase=install-extension` installiert und geprüft. Jeder erfolgreiche Übergang hatte Exitcode 0 und die zugehörige native Abschlussmeldung.

| Zustand | Beobachtung |
| --- | --- |
| DPCalendar 10.12.4 in Joomla 6.2.0 | `healthy`. Registriertes Joomla-Schema `6.2.0-2026-09-15`. |
| Offener Übergang 6.2.0 → 6.2.1 | `maintenance`. Nativer Joomla-Update-Marker und Disk-/DB-Abweichung erkannt. |
| Nach Finalisierung 6.2.1 | `healthy`, registriertes Schema `6.2.1-2026-11-13`. |
| Offener Übergang 6.2.1 → 6.2.2 | `maintenance`. Nativer Marker und Versionsabweichung bei unverändertem registriertem Schema. |
| Nach Finalisierung 6.2.2 | `healthy`, weiterhin aktuelles Schema `6.2.1-2026-11-13`. |
| DPCalendar 10.12.4 → 11.0.0 | Die CMP-Wartungsmarke blockierte während der Installation. Danach `degraded`, Sitzfreigabe und unabhängige Systemroutinen verfügbar. Native Löschung und Recovery abgewiesen. Die finale Phase-2-Generation wurde auf dem real aktualisierten Baum erneut mit gleichem Ergebnis geprüft. |

| Eingangsarchiv | SHA-256 |
| --- | --- |
| Joomla 6.2.1 Update ZIP | `f7458a21effdb5b2545e8f5bd893126d4369d7248d413bd5a66f2e52fb48e9b5` |
| Joomla 6.2.2 Update ZIP | `30628a1dd7dce7a0c2319b94947f0f271eebbf49d754b71d8c7bb2c6f4b32344` |
| DPCalendar Free 10.12.4 ZIP | `7d95300ffde1243691a4810c60bf966ecbca834c56a076d478209122869129ea` |
| DPCalendar Free 11.0.0 ZIP | `012a259f58d51ba1175a467c9b6c693ff22e892837fe3e6e00d9a9a3d5be75c5` |

## Isolation und Restabnahme

Kanonische Dateipfade unter `C:/wamp/www/joomla6_test` ohne Reparse-Weiterleitung geprüft. Datenbank `joomla_db_test` auf localhost mit beschränkten Grants, getrennt von `joomla_db`. Die Tests verwendeten synthetische Tabellen und lokale Temp- und Logpfade. Reale Provider und SMTP wurden nicht angesprochen. Die 76 eigens erzeugten Upgrade-Tabellen wurden entfernt. Nach dem letzten PDO-Lauf blieben über alle betroffenen synthetischen Präfixe null Tabellen. Die temporären Vertrags-, Wrapper- und Paketfixtures waren ebenfalls entfernt. Die isolierte Upgrade-Kopie wurde offline gesetzt und ihre Zugangsdaten wurden entfernt. Die automatische Ausführungsprüfung blockierte das Entfernen der Upgrade-Kopie und des temporären Operations-Testordners über PowerShell. Diese Verzeichnisse verbleiben im Lab.

Ein Byteabgleich kann den ausgeführten Inhalt bereits geladener Klassen nicht bestätigen. Das native HTTPS-Protokoll wurde im Joomla-Dispatcher mit lokaler Event- und Transport-Simulation geprüft. Alte Workers, fehlende Bestätigung und zwischenzeitliches Auto-Update bleiben Gründe für einen Stopp und die Klärung von Pending. Sie erfordern gesonderte SAPI-/OPcache-Proben und einen betrieblichen Drain. Die Schemastandprüfung deckt die registrierte Joomla-Core-Migration ab. Die Vendor-Manifestprüfung erkennt DPCalendar-Versionsabweichungen, aber keinen beliebigen DDL-Zwischenstand eines unkoordinierten Erweiterungsinstallers mit unveränderten Metadaten. Linux-Kernel-Locks und FD-Vererbung, Hetzner, unabhängiges Monitoring, tatsächlicher Provider-Capture, Zahlungsfinalisierung und SMTP-Zustellung sind eigene Abnahmen.

## Zielinventar der finalen Generation

Die historische Menge von 17 Dateien bestand aus zwölf Änderungen und fünf neuen Dateien. Hinzu kamen das Taskplugin mit Eintrittsguard und zwei Integritätsmanifeste. Die Tabelle zeigt den installierten Kandidaten und seine zusätzlichen verpflichtenden Referenzen. Die private Referenz ist `tools/hetzner-webcron`, die Joomla-Referenz ist `C:/wamp/www/joomla6`.

- Private Kandidatenquelle `C:/wamp/www/joomla6_test/tmp/cmp-update-robust/webcron/` plus Zielpfad aus der Tabelle. Vorgesehener FCV-Zielordner `/usr/home/fernbr/private/copymypage-cron/`. Ordner `0700`, Eigentümer des Cronkontos, Dateien `0600` oder lesend `0400` gemäß Runner. Shell-Aufruf über Bash.
- Joomla-Kandidatenquelle `C:/wamp/www/joomla6_test/` plus Zielpfad aus der Tabelle. Dieselbe Generation liegt in den vorbereiteten Versionsbäumen. Das spätere autoritative lokale Ziel liegt unter `C:/wamp/www/joomla6/`, auf FCV unter `/usr/www/users/fernbr/`. Verzeichnisse üblicherweise `0755`, Dateien `0644` oder entsprechend enger mit Leserechten des Web-PHP-Prozesses. Schreibrechte für Deploymentinhaber.
- `components/com_copymypage/` gehört zu `com_copymypage/site/`, `administrator/components/com_copymypage/` zu `com_copymypage/admin/`. Die drei Pluginpfade ordnen sich ihren gleichnamigen Unterpaketen zu. Die private Einheit liegt außerhalb von Joomla. Die gesamte Anwendungsgeneration muss zusammen mit dem privaten Satz kontrolliert aktiviert werden.

### Privat

| Relativer Zielpfad | Aufgabe | Status gegen Referenz | SHA-256 |
| --- | --- | --- | --- |
| `scheduler-central.php` | HTTPS-Dispatch, Qualifikation, native Evidenz und Pending | geändert | `7addcfc6888d67750376537858714bdac9198c9cbc4023365468874b74b6e1cf` |
| `compatibility.php` | Routine- und Infrastrukturverträge, lesende Inventur | neu | `8598870e5be810b48d3cd467511ba79be1b8e09a78a8d5a00739af2cd26f1881` |
| `IntegrationSourceProfiles.php` | Struktureller Vertrag, Normalisierung und Manifestprüfung | neu | `223f1152e26d8f1ae69502123144b52f782979bc05e838161387fa7982dc82a5` |
| `cron-operations.php` | Logs, Betriebszustände, Monitor | geändert | `966ca141eea456a803d63a3affd1b5d711969ddce75792c56519e33788cc89f0` |
| `hetzner-webcron.sh` | Exklusivität, Fristen, Wrapper-Protokoll | geändert | `caed4ff9f93834db002984091dc4fe10327ed159b601e0e0cf335b53a28d0ea9` |
| `source-profiles.json` | Erlaubte gemeinsame und routinenspezifische Vendor-Tupel | neu | `3f6ebbd3a33fbe52a6880ea7daf6708c8be492bbaa909d7c4436ebc73b9a991f` |
| `runner-integrity.json` | Private Dateiintegrität und erwartetes Site-Manifest | neu | `ee4d4e6c9a40deada8889d9138e7c2dd6058a9282eb8d763f1218a75d95a244d` |

### Joomla

| Relativer Zielpfad | Aufgabe | Status gegen Referenz | SHA-256 |
| --- | --- | --- | --- |
| `components/com_copymypage/src/Service/IntegrationSourceProfiles.php` | Struktureller Vertrag, Normalisierung und Manifestprüfung | neu | `223f1152e26d8f1ae69502123144b52f782979bc05e838161387fa7982dc82a5` |
| `components/com_copymypage/src/Service/PaymentIntegrationContract.php` | Eintrittsfreigabe, Laufzeitversion, Schema und Wartungsmarker | geändert | `05c381cb0aa90b48621a24dd0b71069e247074d71097d5b0b076aa196baaca4a` |
| `components/com_copymypage/src/Service/OrderCheckoutService.php` | Kostenlose, eigene und native Zahlwege | geändert | `2d526c4eb5543c95682baa0771941256cb3855b4b4f7960acd026bb2ce329e6d` |
| `components/com_copymypage/src/Service/PayPalPaymentService.php` | Start, Capture, Wiederaufnahme und Finalisierung | geändert | `d14fa49e68fe08b4b518b3987e5bc6f53640178f539d87187941fc472e8197ed` |
| `components/com_copymypage/src/Service/PaymentOutboxService.php` | Qualifikation vor Outbox-Lease und Versand | geändert | `3c1efaf10b183b886caed11e2d54abd5106cc97ae270bbefa897240fbeed6787` |
| `components/com_copymypage/src/Service/PaymentMailScope.php` | Native Render- und Transaktionsgrenze | identisch, verpflichtend | `311c4423fdbe5f5d07da5efc462240d5d387a48d71f68aaa45ce766551e81295` |
| `components/com_copymypage/src/Service/PaymentReconciliationService.php` | Recovery und Schutz ungeklärter Zahlungen | identisch, verpflichtend | `7d249846466d27439f7a5ea53fa6af6ca3e52313cd92bcd8500b72fedca2b97a` |
| `components/com_copymypage/src/Service/NativeReservationService.php` | Callback-Bindung und Datenbank-Sperren | identisch, verpflichtend | `c339def0dbd5783627434c2265a82864c60a3ffc99abf01fae7260ba4bb1cc7a` |
| `components/com_copymypage/src/Service/NativeCleanupTask.php` | Native Löschung, Task-Eigentümer und ACL | geändert | `2a41dbd720dcf0211d49fa59f7ed4df4ceebc3628f95f03ffee1f5041bbfdfb7` |
| `components/com_copymypage/src/Service/NativeCleanupMVCFactoryProvider.php` | Verwaltete Buchungs-/Ticketlöschung | identisch, verpflichtend | `73ad524dfb4b2f58e10751a2429f6cc6f7742360abc6772ee360a62c2c1c13b9` |
| `components/com_copymypage/src/Service/ReservationCleanupService.php` | Sitzplatzfreigabe, Löschung und Audit-Rollback | geändert | `c2d786a7a3a2c26229e512307c76f96d0e70353971ec1f625c8f8b910c03008b` |
| `administrator/components/com_copymypage/src/Service/PaymentSchema.php` | Schema-Setup des Provider-Installers | identisch, verpflichtend | `380974a19d41bf016295b502bbc8d547f796888cf59cc3422988d5d864dcc836` |
| `administrator/components/com_copymypage/sql/payments.mysql.utf8.sql` | Sitzfreigabe und geplanter Recovery-Einstieg | identisch, verpflichtend | `28c173bcd60c1209eaba766be437fb3f64213a537e476828fd25c019a5084575` |
| `plugins/system/copymypage/src/Extension/CopyMyPage.php` | Webcron-Boot und direkte native Einstiege | geändert | `6243029c1441d40211f741e1fd11b3c48522aa7adcba8755f2bafeecd35a96ab` |
| `plugins/task/copymypage/src/Extension/CopyMyPage.php` | Sitzfreigabe und geplanter Recovery-Einstieg | geändert | `351cd75e216f6bf91cb661cb6d9ebf8768c7ca942c04aa757ce95b44469658d6` |
| `plugins/dpcalendarpay/copymypagepaypal/services/provider.php` | Provider-Bootstrap vor Klassenladung | geändert | `5b5e8b9f4c5bb16ead7ef3f4fbc08aed95f7c8311fd430e7f518ff3d7a89400b` |
| `plugins/dpcalendarpay/copymypagepaypal/script.php` | Installer-Postflight vor Schema-Setup | geändert | `ea784f44972a12a62d27a09857e887bb343e0e56a4ba70b59e80cd87d69c1776` |
| `plugins/dpcalendarpay/copymypagepaypal/src/Extension/CopyMyPagePayPal.php` | Geschützter eigener Vendor-Adapter | identisch, verpflichtend | `3a9fb1bd3ea401357466fa0d26dd350d673976dafa5c539040743bba1218d688` |
| `components/com_copymypage/src/Service/integration-profiles.json` | Erlaubte Vendor-Tupel der Anwendungsfunktionen | neu | `a8d8bfcedf82bfa818c75b02dea441f30312864076841e2ab9fa55081f202afb` |
| `components/com_copymypage/src/Service/integration-integrity.json` | Bytegenaue Bindung der Anwendungsgeneration | neu | `5cbe229626cb300084a007eec7e452f92564fcda0b3f6c73365ff208d01312a8` |

### Dokumentations- und Testdateien

| Lokaler Repository-Pfad | SHA-256 |
| --- | --- |
| `tools/hetzner-webcron/ARCHITECTURE.md` | `6247bf95bfe3a82a7e76ef2b3fc5ff4912ec10759966d9096aa8e525c8d19a73` |
| `docs/HETZNER_WEBCRON_PRODUCTION.md` | `e6ee2ce9073a01852c2dc7ee3ee90cbcc22bf76163be8a617eb88e96571146e6` |
| `test/README.md` | `412efb58d5ab301a84cd0f39019918691e436dcf0beea635c9c8968a1a14f419` |
| `test/com_copymypage/webcron-integration-contracts.php` | `5de70d7196f2b4392ea8c54b48de22d447b1d7c66c9e5a98efd72ef10748e310` |
| `test/com_copymypage/native-dpcalendar-cleanup-mysql.php` | `afe491b3b644ab7880303d732cea4b328059179316fdcd127683b8b112ebc9b1` |
| `test/com_copymypage/native-checkout-scheduler-matrix.php` | `612eea17ba87419a3a0549653cb1f87f369074dbc074c9ee552cda5235aa0b7e` |
| `test/com_copymypage/joomla-core-update-fixture.php` | `f192bc8a19569958f470d4c340724136bbe9760b51762b8c6b7a02461d048938` |
| `test/com_copymypage/seat-release-mysql-fixture.php` | `06ffa8bd114dcbbf4b15d69a67a002b0acecb50a2b937c2a7098bab14f551687` |
| `test/com_copymypage/webcron-packaging.php` | `3228f9f792613b42a50c8876e9a48e24eb89652ab72b34c1831246569cee0f0b` |

## Phase 3

Die lokale Übernahme benötigt einen gesonderten Auftrag. Zuerst muss die koordinierte Installationsreihenfolge mit vollständigem Joomla-Paketlauf geprüft werden. Der dokumentierte FCV-Stand vom 02.12.2026 bleibt die Betriebsreferenz, einschließlich der bereits separat installierten Checkout-Wiederherstellung. Es wurden weder die autoritative Installation noch GitHub, Paketierungsquellen oder FCV verändert.
