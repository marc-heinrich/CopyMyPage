# dev0.0.33 · Veranstaltungsmailing

[Issue #207](https://github.com/marc-heinrich/CopyMyPage/issues/207) · FCV-Terminerinnerung mit synthetischer Vorschau und versandlosem Probelauf. Die Ergebnisse der früheren Neujahrsaktion sind als historische Nachweise erhalten.

## Ausführung

Vor dem Lauf die Isolation nach AGENTS.md prüfen und das CLI-Profil aus [test/README.md](../README.md#php-cli-profil-initialisieren) laden. Die Tests verwenden Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 und MySQL in TEST. Die CopyMyPage-Klassen und Vorlagen stammen aus DEV. Das PHP-Skript legt die Formular-XML bei Bedarf für die Dauer des Tests in TEST ab, prüft die Übereinstimmung mit DEV und verwendet ausschließlich zufällig präfixierte Testtabellen. Der Joomla-Bootstrap simuliert Anmeldung und Plugin-Auswahl. Das Skript setzt den Mail- und Netzwerkstopp voraus.

[PHP-Regression](../com_copymypage/event-mailing.php) · [Browserprüfung](../com_copymypage/event-mailing-browser.cjs)

```powershell
$cmpTestDisabledIo = 'curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail'
$cmpOptions = @('-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0','-d',"disable_functions=$cmpTestDisabledIo")
$cmpNode = 'C:\Users\User\Documents\CopyMyPage-private\tools\node-v26.15.1\node-v26.15.1-win-x64\node.exe'
$cmpPreviews = (Resolve-Path '_local/dev0.0.33/terminerinnerung-207').Path
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php --editor
& $cmpNode test/com_copymypage/event-mailing-browser.cjs $cmpPreviews --editor --source
& $cmpNode test/com_copymypage/event-mailing-browser.cjs $cmpPreviews --editor
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php --roundtrip
```

Der erste Aufruf läuft eigenständig. Die folgenden vier Aufrufe bilden einen zusammenhängenden Test. Der Browser liest die synthetischen Maildateien und das Joomla-Aufgabenformular aus dem isolierten CLI-Tempverzeichnis. Der Lauf mit `--source` prüft die lesbaren Dateien. Die zweite Browserprüfung prüft die Min-Dateien und schreibt die Eingaben für `--roundtrip`. Die optionale Ergänzung `--screenshots` speichert sieben PNG-Dateien im angegebenen Ordner, sofern dort noch keine gleichnamigen Bilder vorhanden sind.

Nach erfolgreicher Prüfung die selbst erzeugten Dateien `cmp207-guest.html`, `cmp207-guest.txt`, `cmp207-account.html`, `cmp207-account.txt`, `cmp207-editors.html`, `cmp207-edited.json` und `cmp207-cards.html` aus dem isolierten CLI-Tempverzeichnis entfernen. Bei jedem Aufruf wird Exitcode 0 erwartet. Der abschließende Lauf meldet „PASS CodeMirror save and reopen“. Die [Ergebnisse für Schritt 2](#207--fcv-terminerinnerung--schritt-2) stehen am Ende des Index.

## Ergebnis am 25.12.2026

**Historischer Stand der Neujahrsaktion**

**Testumgebung** mit PHP 8.4.28, Joomla 6.2.2, DPCalendar 11.1.0, MySQL 9.7.4, Node.js 26.15.1 und Edge 159.0.4402.78. Der native Joomla-Task, die Formulare, die CodeMirror-Webcomponents, die Scheduler-Sperren und die Datenbank waren echt. Zahlungsantworten, Käuferdaten, Einwilligungen und Zustellzustände waren synthetisch. Die Browserprüfung verwendete die gerenderten Maildateien und die Editorfelder in einem lokalen Formular. Die native Webcron-Prüfung wurde direkt aufgerufen.

- Registrierung, bisherige Aufgabenformulare, Positivliste, Fremdtyp-Sperre, deaktivierte Neuanlage, vier abgeschaltete Benachrichtigungen, manuelle Vorschau und automatische Ausführung bestanden.
- Der Probelauf ermittelte bei 28 fiktiven Buchungen neun geeignete Käufer, elf Karten und null Freigaben. Der zusätzliche Test mit 105 Buchungen prüfte die Zusammenführung über die Seitengrenze hinweg.
- Drei Serverzeitzonen, sechs Zeitpunkte, parallele Sperranforderung, zwei Datenbankverbindungen für die Zustellsimulation und Wiederanlauf bestanden. Ein ungeklärter Fall blieb gesperrt. Acht simulierte Zustellungen wurden in drei Gruppen abgearbeitet. Der vierte Durchlauf bestätigte den Abschluss.
- Mit CRLF-Zeilenumbrüchen belegte die Vorschau 10.400 Bytes und der Probelauf 10.419 Bytes. Mit Emoji und drei HTML-Kommentaren waren es 10.464 und 10.483 Bytes. Die Prüfung der Gesamtgröße akzeptierte 65.535 Bytes und wies 65.536 Bytes ab.
- Die zweifache Vorschau bestand bei 320, 390 und 1.024 Pixeln mit und ohne Bilder. Reduzierte Bewegung deaktivierte beide Animationen.
- Nach dem abschließenden Lauf waren keine temporären Tabellen oder aktiven Aufgaben in TEST vorhanden.

Die Abnahme umfasst die simulierte Zustelllogik, die lokale Prüfung von Zahlungsmerkmalen und die native Scheduler-Integration im isolierten CLI-Bootstrap. Für eine spätere Versandfreigabe sind die Datenquellen für Einwilligungen, Abmeldungen und Testkäufe, die operative Versandsteuerung und die Abnahme in den vorgesehenen Mailclients separat zu prüfen.

## Phase 2 · Testversand mit DPCalendar-Bildern

**Testumgebung 25.12.2026** · Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 mit GD, MySQL 9.7.4, Edge 159.0.4402.78 und Node.js 26.15.1. Der PHP-Lauf verwendet den installierten CopyMyPage-Stand aus DEV. Im isolierten lokalen TEST wurde die leere Tabelle `cmp_copymypage_mailing_test_runs` mit InnoDB und Primärschlüssel `run_id` angelegt. Die Regression verwendet eine eigene, temporär präfixierte Tabelle und entfernt sie nach dem Lauf. Der bestehende TEST-Datensatz wurde ausschließlich über anonyme Zählwerte geprüft.

Die Befehle oben decken beide Phasen ab. Der Editorlauf erzeugt zusätzlich `cmp207-cards.html` aus der simulierten MIME-Nachricht. Für die Browserprüfung werden die CID-Verweise darin durch die zugehörigen Bilddaten ersetzt. Die erzeugten, farbigen Testbilder werden aus dem isolierten TEST-Medienverzeichnis gelesen und danach entfernt.

- **PHP und Joomla** · 1.055 Prüfungen im Einzellauf, 1.057 mit Editor-Export und 1.058 beim Rücklesen der bearbeiteten Quellen, jeweils Exitcode 0. Die Konfiguration für den Testversand belegte 10.569 Bytes und nach dem Editor-Rundlauf 10.633 Bytes. Die Prüfung umfasst die 65.535-Byte-Grenze, die vier Benachrichtigungswerte und die deaktivierte Neuanlage.
- **Auswahl** · Sechs ausgewählte fiktive Buchungen eines Käufers ergaben zwei Karten und eine geplante Testmail. Der ungebuchte Termin blieb außen vor. Gleichnamige Termine, spätere Änderungen an Titel, Beginn und Bild, Mehrfachtickets, abgesagte und vergangene Termine, Ganztag, Gast, Konto und Checkout-Registrierung bestanden. Neun widersprüchliche Sandboxbelege wurden ausgeschlossen.
- **Bildauswahl** · Lokale Pfade, Joomla-Medienfragmente, Bildpriorität, beschädigte Dateien, fremde URLs und bereinigte Alternativtexte bestanden. Die neuen Bildkopien sind 120 × 80 Pixel groß. Zwei Karten mit derselben Ressource verwenden nur einen Bildteil.
- **Transport** · Ein frisch erzeugter Joomla-Mailer stellte die Nachricht mit HTML, Klartext, fünf CID-Bildteilen, Betreffpräfix und genau einem Empfänger zusammen. Die PHPMailer-SMTP-Schnittstelle war vollständig simuliert. Ein konkurrierender Lauf und ein Wiederanlauf führten zu keiner zweiten Übergabe. Ein unklarer Rückgabewert hielt die Reservierung gesperrt. Der Test eines konkurrierenden Inserts nutzte zwei getrennte MySQL-Verbindungen. Die Deaktivierung nach Abschluss und Ablauf wurde mit realen Joomla-Tasksperren und synthetischen Ergebnissen geprüft.
- **Browser** · 18 Layoutfälle sowie drei CodeMirror-Felder bestanden. Die Prüfung kombinierte drei Varianten mit 320, 390 und 1.024 Pixeln, jeweils mit und ohne Bilder.
- **Grenzen** · Der positive Transportpfad wurde mit kontrollierter Uhr, synthetischer Freigabe und simuliertem SMTP geprüft. Der Joomla-CLI-Aufruf testete die manuelle Sperre. Der echte Webcron auf Hetzner, der reale SMTP-Server und der Posteingang bleiben Gegenstand einer separaten Abnahme.

## Phase 2a · Private Freigabe für einen Testlauf

[PHP-Prüffälle](../com_copymypage/event-mailing-approval.php) · [Windows-Testaufbau](../com_copymypage/event-mailing-approval.ps1) · [CLI](../../tools/copymypage-mailing/approval.php)

Nach der Isolationsprüfung, dem CLI-Profil aus dem README und der Definition von $cmpOptions wie oben den folgenden Block im Repository-Stamm ausführen. Die PowerShell-Vorlage legt unter dem isolierten CLI-Tempverzeichnis einen zufällig benannten Testbaum an. Sie verwendet zwei Windows-Junctions und ruft die bestehende Regression mit --approval auf. Die Aufrufe verwenden ausschließlich synthetische Daten und eine simulierte Terminaleingabe. Die Prüfungen der CLI-Hilfe und der Kennung brauchen keine Joomla-Verbindung.

~~~powershell
$cmpSource = (Get-Content -Raw -Encoding UTF8 -LiteralPath 'test/com_copymypage/event-mailing-approval.ps1')
$cmpScriptRoot = (Resolve-Path 'test/com_copymypage').Path
$cmpSource = $cmpSource.Replace('$PSScriptRoot', "'$cmpScriptRoot'")
& ([scriptblock]::Create($cmpSource)) -Php $cmpTestPhp -Options $cmpOptions
& $cmpTestPhp @cmpOptions tools/copymypage-mailing/approval.php
& $cmpTestPhp @cmpOptions tools/copymypage-mailing/approval.php new-id
~~~

Erwartet werden Exitcode 0, die Zeile „PASS all checks“, die Hilfe und eine einzelne Kennung aus 32 kleinen Hexadezimalzeichen. Die Variante mit --approval enthält die Phase-2-Regression. Die Testdateien und Tabellen werden nach dem Lauf entfernt.

**TEST am 26.12.2026** · Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28, MySQL 9.7.4. Die 1.751 Prüfungen einschließlich Freigabe bestanden. Die gewöhnliche Regression bestand mit 1.071 Prüfungen, der Editorlauf mit 1.073 und der Rücklauf mit 1.074. Die 18 Layoutfälle und die drei CodeMirror-Felder bestanden. Der manuelle Joomla-Aufruf gab die Freigabediagnose nur im berechtigten Administrationskontext aus. Die Auswahl blieb auch ohne Freigabe prüfbar.

Die Testfälle decken den erlaubten Eingang über public_html, den ausgeschlossenen alten Speicherort, Zielverweise, Hardlinks, Übergröße, Eigentümer, Rechte, fehlende Lesbarkeit und die Übereinstimmung von Plugin, Ziel und Webcron ab. Sie prüfen auch falsche IDs, Benachrichtigungen, Ablauf, Sandboxnachweis, konkurrierende Schreibzugriffe, geänderte Parameter und Widerruf sowie alle drei verbrauchten Laufzustände. Die Freigabeprüfung verwendete nur reservierte Beispieldomains. Der SMTP-Transport blieb in der Phase-2-Regression simuliert.

**Offene Abnahme** · Windows simuliert POSIX-Metadaten, den Dateisymlink und die fehlende Verzeichnisberechtigung. Der Terminaldialog wird über eine Testfunktion bedient. Linux-Rechte, stty, die tatsächliche Joomla-Konfiguration, die Web-PHP-Lesbarkeit und das aktive Webcron-Ziel sind auf Hetzner gesondert zu prüfen.

## FCV-Käuferauswahl vor dem Jahreswechsel

Die [PHP-Regression](../com_copymypage/event-mailing.php) und der Lauf mit `--approval` prüfen jetzt auch `dry_run` über Joomlas `ScheduleRunner::runTestCron()`. Es gelten die CLI-Voraussetzungen und Startbefehle oben. Für den Test eines installierten Pakets setzt die Testshell `CMP207_INSTALLED_SITE` auf den isolierten Installationsbaum unter `joomla6_test/tmp/cmp207-install-<24 Hexzeichen>`. Der Baum enthält das installierte Task-Plugin und für den Lauf mit `--approval` die qualifizierte Systemplugin-Klasse aus DEV.

Der manuelle Lauf verwendet eine deaktivierte Aufgabe und eine synthetische Administratorsitzung. Erwartet werden ausschließlich anonyme Auswahlsummen, `selection_only=true`, `consent_source=unconfigured` und `planned=0`. Fehlende Rechte und der Site-Client dürfen keine Käuferabfrage auslösen. Die Regression prüft die Veröffentlichung von Terminen und Kalendern, die Zuordnung der Tickets, Mehrfachkäufe, widersprüchliche Freigaben, Widerrufe, Abmeldungen und manipulierte Parameter. Im regulären Zeitfenster sind weiterhin neun Muster mit elf Terminkarten renderbar.

**Testumgebung 29.12.2026** · Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 und MySQL 9.7.4. Der manuelle Lauf fand zehn geeignete Käufer mit zehn fehlenden Nachweisen. Die Aufgabe blieb deaktiviert. Die Prüfsummen der Geschäftsdaten blieben gleich. Es gab null Mailer-Aufrufe und null Reservierungen. Drei synthetische Sandbox-Fälle mit widersprüchlichen Zahlungsnachweisen wurden ausgeschlossen. SMTP und Freigabeentscheidungen waren simuliert.

Joomla aktualisierte das geprüfte Mustermail-Paket 0.0.33 auf das TEST-Update 0.0.33. Alle 36 installierten Dateien stimmten mit dem Archiv überein. Die Plugin-Einstellungen und die deaktivierte Aufgabe blieben erhalten. Die Regression mit `--approval` bestand mit den installierten Dateien. Die Browserprüfung bestand in 18 Layoutfällen und mit drei CodeMirror-Feldern. Der lokale Test belegt weder die FCV-Empfängerauswahl noch eine Versandfreigabe.

## FCV-Belegform und Buchungszuordnung

Die [Regression](../com_copymypage/event-mailing.php) verwendet nach der Mustermail dieselben zufällig präfixierten Tabellen für 46 synthetische Buchungen. Die Startbefehle und die Isolationsprüfung stehen oben. Jede Variante prüft die tatsächlichen Termine pro Käufer mit simulierten Freigaben sowie den anonymen Probelauf ohne Freigaben. Der Kontrollfall erwartet 37 geeignete Käufer und 47 Karten. Die Änderung des Hosts, das Entfernen von `intent` oder das Entfernen von `invoice_number` führt jeweils zu 46 ungeklärten Zahlungen und null geeigneten Käufern. Die Kombination der FCV-Merkmale wird zusätzlich über den deaktivierten Joomla-Task geprüft.

**Testumgebung 30.12.2026** · Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 und MySQL 9.7.4. DEV und das installierte Vorprüfungs-ZIP 0.0.33 bestanden die Regression ohne beziehungsweise mit `--approval`. Der manuelle Lauf lieferte `window=early`, `selection_only=true`, `consent_source=unconfigured`, `eligible=0`, `unclear_payment=46` und `planned=0`. Die Käuferprüfung löste keine Mailübergabe und keine Reservierung aus. SMTP und Zahlungsantworten waren simuliert.

Der [native Checkout-Test](../com_copymypage/native-dpcalendar-cleanup-mysql.php) mit `--installed-candidate --driver=mysqli --suite=native-paid-checkout` bestand im lokalen TEST. In einer ergänzenden Simulation ersetzte der native Callback die gespeicherte Order-ID durch die Capture-ID. Die Buchungsintegrität blieb auch nach Austausch von Beleg und Transaktionskennung gültig. Die Ablehnung beider FCV-Varianten belegt daher keine Erkennung der Vertauschung. Für die operative Auswahl fehlt ein unabhängiger Nachweis der ursprünglichen Zuordnung. Es entstand kein neues ZIP.

## #207 · FCV-Terminerinnerung · Schritt 1

**Testumgebung 30.12.2026** · DEV-Plugin in der isolierten Joomla-TEST-Laufzeit mit Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 und MySQL 9.7.4. Die früheren Abschnitte dokumentieren die damalige Neujahrsaktion. Für die Terminerinnerung gilt die [aktuelle Entscheidung in #207](https://github.com/marc-heinrich/CopyMyPage/issues/207) mit DPCalendar als alleiniger Quelle für den Zahlungsstatus.

Nach der Isolationsprüfung und der CLI-Initialisierung unter „Ausführung“ im Repository-Stamm die [PHP-Regression](../com_copymypage/event-mailing.php) starten. Für den zweiten Lauf mit `--approval` den PowerShell-Block unter „Phase 2a“ verwenden. Die Tests simulieren die Joomla-Anmeldung, Webcron und SMTP. Die Datenbank enthält für den Lauf eigene zufällig präfixierte Tabellen mit synthetischen Buchungen.

- `& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php` · Exitcode 0, 1.835 Prüfungen bestanden.
- Mit [Testfreigabe und CLI](../com_copymypage/event-mailing-approval.php) · Exitcode 0, 2.822 Prüfungen bestanden. CLI-Hilfe und `new-id` ebenfalls erfolgreich.
- PHP-Lint für alle sieben geänderten PHP-Dateien bestanden.

**Soll und Ist** · 46 Buchungen, sieben Tage Vorlauf, leere Historie und angenommene erfolgreiche Übergabe je Fälligkeitstag. Die Regression prüft jede Karte beim zugehörigen Käufer und die Summen des deaktivierten Joomla-Tasks. Die erste Zahl je Spalte ist das Soll, die zweite das Ist.

| Versandtag 2027 | Fällige Adressen | Bereits berücksichtigt | Neue Erinnerungen | Karten |
| --- | ---: | ---: | ---: | ---: |
| 16.01. | 14 / 14 | 0 / 0 | 14 / 14 | 21 / 21 |
| 23.01. | 11 / 11 | 3 / 3 | 8 / 8 | 10 / 10 |
| 24.01. | 14 / 14 | 3 / 3 | 11 / 11 | 12 / 12 |
| 30.01. | 8 / 8 | 4 / 4 | 4 / 4 | 4 / 4 |
| **Saison** | **47 / 47** | **10 / 10** | **37 / 37** | **47 / 47** |

Der feste Sollvergleich nutzt die simulierte Zeit vor Saisonbeginn. Der manuelle Joomla-Aufruf wird mit der Prognose zur tatsächlichen Laufzeit verglichen. Am 30.12. lieferten beide dieselbe Tagesplanung. Die Saisonzeile summiert die fälligen Adressen je Tag. Über die Saison sind es 37 unterschiedliche Käuferadressen.

Geprüft sind auch die Berliner Zeitgrenzen, Sommerzeit, ein ausgefallener Tag, kurzfristige Buchungen, Mehrfachkäufe, Seitenwechsel, Kontonachweise, Gastkäufe, widersprüchliche Identitäten und die öffentliche Sichtbarkeit. Die SQL-Prüfung meldete null Zugriffe auf Zahlungsfelder. Der Probelauf erzeugte null Mailübergaben und null Reservierungen. Die Simulation der bereits berücksichtigten Adressen läuft ausschließlich im Speicher. Die dauerhafte Saisonsperre gehört zu Schritt 3.

## #207 · FCV-Terminerinnerung · Schritt 2

**Testumgebung 31.12.2026** · Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28, MySQL 9.7.4, Node.js 26.15.1 und Edge 159.0.4402.78. Die Regression verwendet das DEV-Plugin in der isolierten Joomla-TEST-Laufzeit. Der Testaufbau simuliert Benutzer, Webcron, SMTP und die HTTP-Antworten im Browser. Der PHP-Lauf prüft den Joomla-Vorschauhandler zusätzlich direkt mit Administratorrechten, POST und Sitzungstoken.

| Lauf | Ergebnis | Exitcode |
| --- | --- | ---: |
| `event-mailing.php` | 1.953 Prüfungen bestanden | 0 |
| `event-mailing.php --approval` über den PowerShell-Block unter Phase 2a | 2.940 Prüfungen bestanden | 0 |
| `event-mailing.php --editor` | 1.971 Prüfungen bestanden | 0 |
| `event-mailing-browser.cjs` mit `--editor --source` und mit `--editor` | Je 18 Layoutfälle, acht Live-Kombinationen und 13 Vorschauanfragen bestanden | 0 |
| `event-mailing.php --roundtrip` | 103 Prüfungen für Speichern und Wiederöffnen bestanden | 0 |

Die Regressionen aus Schritt 1 bestätigten den Sollplan an allen vier Tagen mit 37 Erinnerungen und 47 Karten für die 46 synthetischen Buchungen. Der Probelauf und die Vorschau erzeugten keine Mailübergaben oder Versandmarker. Die PHP-Syntax, die Formular-XML, die fünf Sprachfassungen sowie die JS- und CSS-Quellen mit ihren Min-Dateien bestanden die Prüfung.

Die Browserprüfung rendert Joomlas originale Scheduler-Ansicht mit den installierten Atum-, Choices- und CodeMirror-Dateien. Die Vorschau zeigt fiktive Empfänger. Der Browser reicht die Eingaben über eine lokale Simulation an denselben PHP-Renderer weiter. Geprüft sind auch Tastaturbedienung, Vollbild, Fehlerfokus, der Wechsel zwischen den Vorlagen, die Reaktion auf ungespeicherte Eingaben und die Darstellung mit und ohne Bilder. Die Mailansichten wurden bei 320, 390 und 1.024 Pixeln geprüft, die Aufgabenmaske bei 320, 390 und 1.440 Pixeln.

Die PHP-Prüfung deckt zusätzlich die Countdown-Grammatik bei 1, 3, 7 und 25 Tagen, die Anrede ohne Vornamen, die beiden Gastkontakte, die terminbezogenen Kontohinweise und die einmalige Gruppeninformation ab. Eine geänderte Auswahl, ein anderer Vorlauf oder ein geänderter Betreff macht die alte Testfreigabe ungültig. Veraltete Vorlagen werden im Formular angezeigt und vor dem Speichern beanstandet.

Die lokalen Abnahmebilder und Mailbeispiele liegen in `_local/dev0.0.33/terminerinnerung-207/`. Die Prüfung der Webcron-Zulassung im Systemplugin 0.0.32 und die tatsächliche Zuordnung der Berichtsziele gehören zu Schritt 3.
