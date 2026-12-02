# Testindex – CopyMyPage dev0.0.28

[GitHub-Meilenstein 29](https://github.com/marc-heinrich/CopyMyPage/milestone/29) · [Issue #189: native Bereinigung und Sitzplatzfreigabe](https://github.com/marc-heinrich/CopyMyPage/issues/189) · [Issue #190: Callback-Bootstrap-Regression](https://github.com/marc-heinrich/CopyMyPage/issues/190)

Dieser Index beschreibt den für dev0.0.28 übernommenen Testbestand. Er enthält auch weiterverwendete ältere Regressionen. Die Dateien bleiben an ihren fachlichen Pfaden; spätere Meilensteine können auf dieselben Tests verweisen.

## Testfälle und erwartetes Verhalten

| Testdatei | Zweck und erwartetes Ergebnis | Umgebung / Grenze |
| --- | --- | --- |
| [action-log-provider-check.php](../com_copymypage/action-log-provider-check.php) | Issue #192: kompatible Action-Log-Feldtypen, vollständiger Prüfbeleg und sichere Joomla-Ausgabe in beiden Modi | Installierter Cleanup-Kandidat und Joomla-Helper; synthetischer Audit-Payload, keine DB; Transaktionsprüfung im nativen Cleanup-Treiber |
| [booking-callback-bootstrap.php](../com_copymypage/booking-callback-bootstrap.php) | Callback-Bootstrap und Sitz-/Buchungszuordnung; bestehende Guards greifen vor dem Providerzugriff | Repository-Code, installierte Joomla-/DPCalendar-Klassen, SQLite `:memory:`; simulierte Buchungsmodelle und Locks |
| [native-reservation-mysql.php](../com_copymypage/native-reservation-mysql.php) | Persistente Zahlungsphasen, Callback-/Cleanup-Sperren und Konkurrenz zwischen Requests schützen unklare Zahlungen | Synthetische MySQL-Tabellen, echte Verbindungen und PHP-Testworker; Provider-HTTP simuliert |
| [reservation-cleanup-mysql.php](../com_copymypage/reservation-cleanup-mysql.php) | Gespeicherte Cart-Ablaufzeit ist maßgeblich; native Buchungen und unklare Bindungen bleiben geschützt; Fehler rollen Änderungen vollständig zurück | Isolierte MySQL-Testdatenbank; kein regulärer Joomla-/Provider-/Mailablauf |
| [native-dpcalendar-cleanup-mysql.php](../com_copymypage/native-dpcalendar-cleanup-mysql.php) | Native Task-/Modelllöschung prüft Task-Ersteller und ACL, Zahlungsbefund und Sitzintegrität; sichere Löschung schließt Cart und Inventar atomar ab | Echte native Task-/Modellklassen und MySQL-Verbindungen; synthetische Daten, simuliertes Provider-HTTP |
| [native-checkout-scheduler-matrix.php](../com_copymypage/native-checkout-scheduler-matrix.php) | Abbruch, geschlossener Browser, wiederholter Start, bezahlte/unklare Captures und verspätete Callbacks; optional simulierte zentrale Runner-Kopplung | Wird vom nativen Cleanup-Treiber eingebunden; echte lokale Scheduler-Einstiege mit simulierten äußeren Grenzen |
| [ticket-cart-server-time.php](../com_copymypage/ticket-cart-server-time.php) | UTC-Ablaufzeit und Restsekunden bleiben bei unterschiedlichen Zeitzonen konsistent; abgelaufene Warenkörbe werden abgewiesen | Eigenständiger PHP-Test, SQLite im Arbeitsspeicher und feste Testuhr |
| [ticket-cart-clock.test.cjs](../com_copymypage/ticket-cart-clock.test.cjs) | Browseruhr-Abweichungen, Countdown und erneute Initialisierung; gleicher Vertrag für JavaScript-Source und Min-Datei | Node.js, simuliertes DOM und kontrollierte Uhr; keine Browser-/HTTP-/Reservierungsaktionen |

Startbefehle und Voraussetzungen stehen im [zentralen Test-README](../README.md). MySQL-Läufe sind schreibende Tests und benötigen die dort genannte Isolationsprüfung.

## Synthetische Sitzplan-Fixtures

- [gemeindesaal-test-v1.json](../fixtures/seat-layouts/gemeindesaal-test-v1.json): kleiner Testplan für gezielte lokale Importszenarien.
- [gemeindesaal-2027-hotline-test-v1.json](../fixtures/seat-layouts/gemeindesaal-2027-hotline-test-v1.json): Hotline-Testvariante des Sitzplans 2027.

Beide JSON-Dateien sind unverändert aus dem zuvor ausgelagerten Bestand übernommen. Sie werden nicht automatisch importiert oder in Erweiterungspakete aufgenommen.

## Bisherige Abnahme und verbleibende Grenzen

Der lokale Abnahmebericht vom 15.11.2026 dokumentiert erfolgreiche Checkout-/Scheduler-Integration mit synthetischen Tabellen in `joomla6_test` und simuliertem PayPal-HTTP. Das ist historische Beweislage für die damaligen installierten Quellen; die Umstellung auf diese Repository-Testpfade ist eine gesonderte Änderung.

Eine echte PayPal-Sandbox-Abnahme einschließlich der tatsächlich gelieferten Rückwegfelder, eine vollständige Browser-Checkout-Abnahme und die Qualifikation des realen Hetzner-Runners bleiben separate Aufgaben. Ein späterer Runnerlauf benötigt seinen zum eingesetzten Quellstand passenden Qualifikationsvertrag.

Die MySQL-Suiten und eine reale Scheduler-/Provider-Ausführung werden durch die Ablageänderung nicht automatisch erneut abgenommen.

## Neu geprüft am 16.11.2026

Quellen: lokaler Repository-Arbeitsstand für dev0.0.28 nach Anpassung der Testpfade. Umgebung: PHP 8.4.0, Node.js 24.14.0; der Callback-Test verwendet installierte Joomla-6.2.0-/DPCalendar-10.12.4-Abhängigkeiten aus `joomla6` und CopyMyPage-Klassen aus `src/`.

| Prüfung | Gemessenes Ergebnis | Daten / Schnittstellen |
| --- | --- | --- |
| JavaScript-Warenkorbuhr | 22/22 Tests bestanden | Kontrollierte Uhr und simuliertes DOM; jeweils Source und Min-Datei |
| PHP-Serverzeit | 36/36 Assertions bestanden | UTC, Europe/Berlin und America/New_York; SQLite im Arbeitsspeicher |
| Callback-Bootstrap | 15/15 Tests bestanden | SQLite `:memory:`, Buchungsmodell und Locks simuliert; 0 Provider-/Mailaufrufe |
| PHP-Lint | 6/6 PHP-Dateien bestanden | Ausschließlich Syntaxprüfung |
| CLI-Startoptionen des nativen Cleanup-Treibers | Zwei Kombinationen in unterschiedlicher Reihenfolge bestanden | Optionslisten aus der Testdatei geprüft; Suite und Datenbank nicht gestartet |

Die MySQL-Suiten wurden bei dieser Ablageänderung nicht ausgeführt. Damit liegt noch keine neue MySQL-Abnahme der angepassten Repository-Einstiege vor. Ebenso wurden keine Browser-, echten Zahlungs-, Mail- oder öffentlichen Schedulerabläufe ausgeführt.

## Issue #192: geprüft am 18.11.2026

Geprüfter Produktivcode: `C:/wamp/www/joomla6/components/com_copymypage/src/Service/ReservationCleanupService.php`, SHA-256 `f2d396953687e9e9c67dab3f982027097e3ddb131923ebb89433a694c21e2ac4`. Die Datei enthält ausschließlich den freigegebenen Fix zur JSON-String-Serialisierung von `providerCheck`. Repository-`src/` und die installierte Testkopie wurden nicht synchronisiert; `--cleanup-candidate` lädt ausdrücklich die korrigierte Live-Klasse. Die übrigen CopyMyPage-Klassen kommen aus Repository-`src/`, die nativen Plugins aus `joomla6`, Joomla-/DPCalendar-Komponentenklassen aus `joomla6_test`.

**Testumgebung:** PHP 8.4.0, Joomla 6.2.0, DPCalendar 10.12.4, MySQL 9.1.0. Vor dem Schreiben wurden das Fehlen von Reparse Points einschließlich der Elternpfade, die getrennten Datenbanken und DB-Benutzer sowie ausschließlich auf `joomla_db_test` begrenzte Schreibrechte geprüft. Test-Temp-/Log-/Cache-/Uploadpfade sind innerhalb von `joomla6_test`, Joomla-Sessions verwenden die getrennte Datenbank; die CLI-Fixtures verwenden Sessions und Logger im Arbeitsspeicher. Der PHP-Sessionpfad wurde pro Integrationsprozess auf das Test-Tempverzeichnis begrenzt. Mailversand ist aus, reguläre Test-Scheduler-Aufgaben sind inaktiv, und es wurden keine dazugehörigen Windows-Tasks gefunden. Die Tests erzeugen ausschließlich neue zufällig präfixierte synthetische Tabellen; vorhandene Joomla-Daten werden nicht als Testdaten verändert.

| Prüfung | Gemessenes Ergebnis | Grenze |
| --- | --- | --- |
| Action-Log-Payload und Joomla-Ausgabe | 11/11 Fälle bestanden | Tatsächlicher Audit-Block des Kandidaten; ohne Datenbank, Sprachplugin-Ermittlung ausgelassen |
| Gegenprobe mit unverändertem Repository-Kandidaten | Erwartet mit Exitcode 1 zurückgewiesen | Keine Quellcode-Mutation; strukturierter Top-Level-Wert erkannt |
| Vollständige native Cleanup-/Checkout-/Scheduler-Integration, `mysqli` | 493 Assertions bestanden, Exitcode 0 | Echte native Modelle, Scheduler und MySQL-Verbindungen; synthetische Tabellen |
| Vollständige native Integration, PDO MySQL (`mysql`) | 493 Assertions bestanden, Exitcode 0 | Gleicher korrigierter Kandidat und dieselben fachlichen Fälle |
| PHP-Lint | 4/4 geänderte PHP-Dateien bestanden | Produktivdatei und drei Testdateien |
| Diff-Review | Nur freigegebener Produktiv-Eingriff; übriger Live-Dateiinhalt unverändert | Ergänzungen ausschließlich unter `test/` |

Die nativen Läufe prüfen zusätzlich die tatsächlich gespeicherten Prüfbelege mit dem unveränderten Joomla-Helper in beiden Ausgabemodi. Alle sechs Provider-Prüffelder bleiben erhalten. Strukturierte und skalare synthetische Prüfbelege sind durch zweifaches JSON-Dekodieren vollständig rekonstruierbar; `null` und fehlende Werte bleiben `null`, Sonderzeichen bleiben erhalten und HTML wird escaped. Ungültiges UTF-8 löst im inneren Serializer eine `JsonException` aus. Ein zusätzlicher echter Audit-Serialisierungsfehler nach nativer Löschung rollt Buchung, Tickets, Sitze, Cart, Inventar und Audit vollständig zurück.

Zahlungs-/Capture-Sperren, sichere gegenüber zurückgehaltenen Löschungen, späte Callbacks, Sitzfreigabe, Idempotenz, Konkurrenzsperren und verschachtelte Transaktionen bestehen die vorhandene Matrix. Live-/Sandbox-Endpunkte und Provider-Transaktionen sind vollständig simuliert; externe Netzwerk-/Mailfunktionen und URL-Streams waren technisch gesperrt. Kein Browser-, Hetzner-, echter Provider- oder Mail-Abnahmelauf. Das Hetzner-Deployment, die gesonderte Korrektur der Alt-Einträge 535/567/599 und die anschließende Dashboard-/Listen-/CSV-Abnahme bleiben offen.

Nach Abschluss aller Läufe wurde der Restbestand synthetischer `cmp189n_*`-Tabellen lesend geprüft: **0**. Die Tabellen wurden auch bei den zuvor abgebrochenen Assertions durch den vorhandenen `finally`-Block entfernt.

## Joomla-6.2.1-Requalifizierung und lokale Übernahme am 25.11.2026

Die [Webcron-Quellprofile und Testbefehle](../../tools/hetzner-webcron/README.md#wiederverwendbare-tests)
und die [nativen Testbefehle](../README.md#requalifizierung-für-joomla-620-und-621)
gelten für Joomla 6.2.0 und 6.2.1 mit DPCalendar 10.12.4 sowie dem
qualifizierten CopyMyPage-Stand von #192. Der Runner wurde bytegenau nach
`tools/hetzner-webcron/`, der Zahlungsvertrag bytegenau in die autoritative
Entwicklungsinstallation übernommen.

| Datei | SHA-256 des übernommenen Kandidaten |
| --- | --- |
| [scheduler-central.php](../../tools/hetzner-webcron/scheduler-central.php) | `e369361d1a78dbb46c39e6f60226e290ec0a4dc8f39daf9d0981170453f7e7d1` |
| `C:/wamp/www/joomla6/components/com_copymypage/src/Service/PaymentIntegrationContract.php` | `26fa0ad6e15984138cda75fb0f0674b1455c5c9ddce61e3440dcc2072a6e286e` |

Die heruntergeladenen Betriebsprogramme stimmen bytegenau mit den vom
Betreiber auf Hetzner gemessenen SHA-256-Werten überein.

| Referenzdatei vor der Übernahme | SHA-256 |
| --- | --- |
| `scheduler-central.php` | `39decec549014794663ecf2f344185b4b93bcd1d1788d80c8db26a66e7a8a4f8` |
| `hetzner-webcron.sh` | `cd9f4b0b6f405a66254b930960e34a2cf78686635dc05e36b9a08de0df70ffbb` |
| `cron-operations.php` | `aea51d98aa5c9a2864b7ddb9c0fb5bb02e8cff53bb0052f3a72306c93aa91307` |

**Testumgebung:** PHP 8.4.0 und isoliertes MySQL 9.1.0 in `joomla6_test`.
Für Joomla 6.2.0 wurde ein separater Quellbaum im Test-Tempverzeichnis
verwendet. Die Läufe verwendeten echte native Joomla-/DPCalendar-Klassen,
den #192-Cleanup-Kandidaten und zufällig präfixierte synthetische Tabellen.
Provider-HTTP und SMTP wurden simuliert. Für den ORM- und Scheduler-Teil
wurden echte lokale Datenbankverbindungen verwendet.

| Prüfung | Lokal neu gemessen |
| --- | --- |
| [Quellprofile, Installer und lesender Preflight](../../tools/hetzner-webcron/tests/qualification-test.php) | 78 Fälle bestanden. Alle 16 Scheduler-/Mail-Kombinationen, 21 fehlende und 21 unbekannte Quellen, alter Vertrag, zugelassene frühere Task-Revision und unveränderte Pending-Datei bei Erfolg und Ablehnung. |
| [Native Bereinigung, Checkout und Scheduler](../com_copymypage/native-dpcalendar-cleanup-mysql.php) | Auf 6.2.1 je 531, auf 6.2.0 je 528 Assertions mit mysqli und PDO MySQL. Inklusive frischer und veralteter nativer Locks, einmaligem Resume pro Zyklus, nativem Logeintrag und unveränderten Zählern bei Exit 123. |
| Gegenlauf mit archiviertem Runner aus `3715ca6` | 319 Assertions. Der Standardmodus weist den abweichenden #192-Quellstand erwartungsgemäß zurück. |
| [Zahlung und Mail](../com_copymypage/payment-mail-mysql-fixture.php) | Je 31 Assertions pro Joomla-Stand und Datenbanktreiber. Eigener Capture, native Finalisierung und SMTP nach Commit. |
| [Kostenloser Checkout](../com_copymypage/free-checkout-mysql-fixture.php) | Je 10 Assertions pro Joomla-Stand und Datenbanktreiber. Echter Checkout-Einstieg mit kostenlosen Tickets und Mail nach Commit. |
| [Sitzfreigabe](../com_copymypage/seat-release-mysql-fixture.php) | Je 10 Assertions pro Joomla-Stand und je zugelassener Task-Revision. |
| [Offline-, Betriebs- und Wrapper-Regressionen](../../tools/hetzner-webcron/README.md#wiederverwendbare-tests) | 125 PHP-Checks, 708 Operations-Assertions, 12 simulierte Wrapper-Fälle und Bash-Syntax bestanden. |

PHP-Lint für 11 geänderte oder neue PHP-Dateien bestanden. Nach Testende
verblieben 0 synthetische `cmp189n_*`-Tabellen.

**Vom Betreiber gemeldet:** Hetzner-Inventur für Joomla 6.2.1, DPCalendar
10.12.4 und CopyMyPage 0.0.28 mit 21 bestätigten Quellen und produktivem #192.
Der Linux-Test für Kernel-`flock`, Deskriptorvererbung, Konkurrenz, Timeout
und Pending-Schutz bestand auf Hetzner mit Exitcode `0`. Dieser Lauf
ist getrennt von der noch offenen Zielabnahme des manuellen FTP-Uploads
und des ersten kontrollierten Joomla-Webcrons.

## Updatefester Webcron und Checkout am 01.12.2026

Der installierte 6.2.1-Zahlungsvertrag wurde auf Joomla 6.2.2 eigenständig als blockierend reproduziert. Das ältere Scheduler-Profil war ebenfalls an die Manifestversion gekoppelt. In der Testumgebung lagen tatsächlich Joomla 6.2.2, DPCalendar 11.0.0 und CopyMyPage 0.0.28 vor. Die autoritative lokale Installation wurde mit Joomla 6.2.1, DPCalendar 10.12.4 und CopyMyPage 0.0.28 lesend inventarisiert. Gemessene CLI-Version ist PHP 8.4.0, auch die lokale Apache-Konfiguration verweist auf das 8.4.0-Modul. Die vom Auftrag genannte produktive CLI-Version 8.4.28 war nicht Teil des Tests.

Die schreibenden Läufe verwendeten getrennte lokale Zugangsdaten mit auf das Testschema begrenzten Berechtigungen, MySQL 9.1.0, zufällige synthetische Testpräfixe und isolierte Laufzeitpfade. Lazy Scheduler, Webcron und Mail der Testinstallation waren deaktiviert. Provider und SMTP wurden ausschließlich simuliert. Native Joomla-Klassen, DB-Sperren, Historie, Transaktionen und Installer wurden in den angegebenen Fällen tatsächlich verwendet.

| Prüfung | Aktueller Befund |
| --- | --- |
| Separater [Wiederherstellungskandidat](../../tools/hetzner-webcron/ARCHITECTURE.md#ursache-und-checkout-befund), Joomla 6.2.2 mit DPCalendar 10.12.4 | 31 Zahlungs-/Mail-Assertions pro Treiber, 10 Assertions für den kompletten kostenlosen Checkout mit mysqli. Die Provider-Installer-Hooks install/update/discover bestanden mit Schema-Double. |
| Native Bereinigung, Sitzbindungen, bezahlte/nicht bezahlte Buchungen, Callback-Konkurrenz, echte Scheduler-Historie, Issue #192 | Je 528 Assertions für Joomla 6.2.0, je 531 für 6.2.1 und je 528 für 6.2.2. Jeweils mysqli und PDO MySQL mit DPCalendar 10.12.4. Native Webcron-/Lazy-Ausführung lokal über Joomla-Klassen. Der zentrale Transport und der OS-Wrapper wurden dabei simuliert. |
| Kostenloser Checkout und eigener Capture-/Mailpfad des Architektur-Kandidaten | Auf Joomla 6.2.2 mit DPCalendar 10.12.4 je 10 Checkout- und 31 Zahlungs-/Mail-Assertions pro DB-Treiber. Wiederholte Zahlungsbearbeitung führte weder zu zweitem Capture noch zu zweiter Finalisierung oder Mail. |
| Installierter DPCalendar-11-Stand | Je 10 Negativassertions für mysqli und PDO MySQL. Unqualifizierte native Löschung und Callback verändern keine synthetischen Geschäftsdaten. Das inkompatible eigene PayPal-Plugin wird nicht geladen. Sitzplatzfreigabe separat mit 10 Assertions bestanden. |
| Callback-Bootstrap und reservierungsbezogene Konkurrenz | 15 Callback-Fälle auf dem 6.2.2/10.12.4-Quellbaum mit SQLite-Fake für das native Modell. 39 separate MySQL-Reservierungsfälle, inklusive konkurrierender Prozesse. 38 weitere Cleanup-Fälle bestanden. |
| Joomla-Action-Log, Issue #192 | 11 datenbankfreie Fälle gegen den Joomla-6.2.2-Helper sowie die native Rollback-Prüfung in beiden DB-Treibern. |
| Vertragsmatrix | 26 Prüfungen, darunter identische Profile, gewöhnliche PHP-Kommentare und Formatierungsänderungen, unbekannte oder gemischte Quellen, Taskdefinition, SQL-Migration, Teilbetrieb, unbekannter HTTP-Ausgang, Pending-Evidenz und fehlender Heartbeat. |
| Provider-Installer des Architektur-Kandidaten | DPCalendar 10.12.4 bestand install/update/discover und führte das Schema-Double dreimal aus. DPCalendar 11.0.0 blockierte dieselben drei Postflight-Aufrufe vor Schema-Setup. Uninstall wurde in beiden Proben durchgelassen. |
| Offline, Operations und Wrapper | 125 Legacy-Offline-Checks, 708 Assertions für die Betriebslogik des Kandidaten, 14 Bash-Wrapper-Fälle mit Doubles einschließlich Exit 11/24. Linux-spezifische Kernel- und FD-Prüfung verweigerte auf Git Bash korrekt die Ausführung. |

21 PHP-Lints, drei Bash-Syntaxprüfungen, beide JSON-Kataloge und die Bytegleichheit des Profilvergleichs in Anwendung und Runner sind bestätigt.

### Reale Updateübergänge

Eine synthetische Joomla-Installation wurde mit verifizierten offiziellen Updatepaketen und nativer Extraktion, Kopie und Schema-/Installer-Finalisierung über **6.2.0 → 6.2.1 → 6.2.2** aktualisiert. Der Guard meldete während beider offenen Übergänge `maintenance`. Nach 6.2.1 war der DB-Schemastand `6.2.1-2026-11-13`. Nach 6.2.2 meldete die Datenbank Version 6.2.2 mit demselben, weiterhin aktuellen Schemastand und der Kandidat wieder `healthy`. Bei der ersten Zwischenmessung war der CMP-Quellbaum noch auf einem früheren Kandidatenstand. Seine Abweichung wurde separat angezeigt, und der Runner wurde nach Angleichung an den zugehörigen Kandidaten wieder zugelassen. [Joomla 6.2.1](https://github.com/joomla/joomla-cms/releases/tag/6.2.1) · [Joomla 6.2.2](https://github.com/joomla/joomla-cms/releases/tag/6.2.2)

In derselben isolierten Joomla-6.2.2-Installation lief anschließend der reale **DPCalendar-Free-Übergang 10.12.4 → 11.0.0** mit geprüften Hersteller-ZIPs und dem Joomla-Erweiterungsinstaller. Der explizite Wartungsmarker blockierte den Lauf während der Installation. Die Datenbank wies danach 11.0.0 aus. Sitzplatzfreigabe und unabhängige Joomla-Aufgaben blieben in der Vertragsinventur verfügbar. Native Buchungslöschung und Payment-Recovery wurden mit konkreten abweichenden Quellen blockiert. Die installierte reguläre DPCalendar-11-Testkopie wurde zusätzlich gegen die native API geprüft. Der Paketwechsel der abonnierten Zusatzplugins bleibt eine separate Abnahme. [DPCalendar Free 10.12.4](https://joomla.digital-peak.com/download/dpcalendar/dpcalendar-10.12.4) · [DPCalendar Free 11.0.0](https://www.joomla.digital-peak.com/download/dpcalendar/dpcalendar-11.0.0)

Die 76 synthetischen Update-Tabellen und 70 Tabellen aus abgebrochenen frühen Laufvarianten wurden entfernt. Der Datenbank-Nachcheck für diese Präfixe ergab null Tabellen. Der native Testtreiber räumt jetzt zusätzlich beim PHP-Prozessende auf. Die Laufzeitumgebung sperrte die Dateisystemlöschung des temporären Upgradebaums. Die synthetische Site ist offline und ihre kopierten Zugangsdaten sind geleert. Die Produktiv- und Linux-Zielabnahme sowie die fachliche Freigabe der gebrochenen DPCalendar-11-Verträge bleiben offen. [Architektur und spätere Abnahme](../../tools/hetzner-webcron/ARCHITECTURE.md) · [Ausführung der Tests](../README.md#webcron-updatekandidat)
