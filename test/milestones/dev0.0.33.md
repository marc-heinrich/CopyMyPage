# dev0.0.33 · Veranstaltungsmailing

[Issue #207](https://github.com/marc-heinrich/CopyMyPage/issues/207) · Phase 1 mit synthetischer Vorschau und versandlosem Probelauf.

## Ausführung

Vor dem Lauf die Isolation nach AGENTS.md prüfen und das CLI-Profil aus [test/README.md](../README.md#php-cli-profil-initialisieren) laden. Die Tests verwenden Joomla 6.2.2, DPCalendar 11.1.0, PHP 8.4.28 und MySQL in TEST. Die CopyMyPage-Klassen und Vorlagen stammen aus DEV. Das PHP-Skript legt die Formular-XML bei Bedarf für die Dauer des Tests in TEST ab, prüft die Übereinstimmung mit DEV und verwendet ausschließlich zufällig präfixierte Testtabellen. Der Joomla-Bootstrap simuliert Anmeldung und Plugin-Auswahl. Das Skript setzt den Mail- und Netzwerkstopp voraus.

[PHP-Regression](../com_copymypage/event-mailing.php) · [Browserprüfung](../com_copymypage/event-mailing-browser.cjs)

```powershell
$cmpTestDisabledIo = 'curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail'
$cmpOptions = @('-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0','-d',"disable_functions=$cmpTestDisabledIo")
$cmpNode = 'C:\Users\User\Documents\CopyMyPage-private\tools\node-v26.15.1\node-v26.15.1-win-x64\node.exe'
$cmpPreviews = (Resolve-Path '_local/dev0.0.33/neujahrsmailing-2027').Path
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php --editor
& $cmpNode test/com_copymypage/event-mailing-browser.cjs $cmpPreviews --editor
& $cmpTestPhp @cmpOptions test/com_copymypage/event-mailing.php --roundtrip
```

Der erste Aufruf läuft eigenständig. Die letzten drei bilden einen zusammenhängenden Test. Der Browser liest die lokal erzeugten Dateien FCV-2027-guest.html und FCV-2027-account.html und nutzt ein temporäres Edge-Profil. Der Editor-Test verwendet die drei von Joomla erzeugten Felder und die lokalen CodeMirror-Module. Nach erfolgreicher Prüfung die beiden selbst erzeugten Dateien cmp207-editors.html und cmp207-edited.json im isolierten CLI-Tempverzeichnis entfernen. Bei jedem Aufruf wird Exitcode 0 erwartet. Der PHP-Lauf endet mit „PASS all checks“. Die Browserprüfung meldet zwölf Layoutfälle und die drei bearbeiteten Editoren.

## Ergebnis am 25.12.2026

**Testumgebung** mit PHP 8.4.28, Joomla 6.2.2, DPCalendar 11.1.0, MySQL 9.7.4, Node.js 26.15.1 und Edge 159.0.4402.78. Der native Joomla-Task, die Formulare, die CodeMirror-Webcomponents, die Scheduler-Sperren und die Datenbank waren echt. Zahlungsantworten, Käuferdaten, Einwilligungen und Zustellzustände waren synthetisch. Die Browserprüfung verwendete die gerenderten Maildateien und die Editorfelder in einem lokalen Formular. Die native Webcron-Prüfung wurde direkt aufgerufen.

- Registrierung, bisherige Aufgabenformulare, Positivliste, Fremdtyp-Sperre, deaktivierte Neuanlage, vier abgeschaltete Benachrichtigungen, manuelle Vorschau und automatische Ausführung bestanden.
- Der Probelauf ermittelte bei 28 fiktiven Buchungen neun geeignete Käufer, elf Karten und null Freigaben. Der zusätzliche Test mit 105 Buchungen prüfte die Zusammenführung über die Seitengrenze hinweg.
- Drei Serverzeitzonen, sechs Zeitpunkte, parallele Sperranforderung, zwei Datenbankverbindungen für die Zustellsimulation und Wiederanlauf bestanden. Ein ungeklärter Fall blieb gesperrt. Acht simulierte Zustellungen wurden in drei Gruppen abgearbeitet. Der vierte Durchlauf bestätigte den Abschluss.
- Mit CRLF-Zeilenumbrüchen belegte die Vorschau 10.400 Bytes und der Probelauf 10.419 Bytes. Mit Emoji und drei HTML-Kommentaren waren es 10.464 und 10.483 Bytes. Die Prüfung der Gesamtgröße akzeptierte 65.535 Bytes und wies 65.536 Bytes ab.
- Die zweifache Vorschau bestand bei 320, 390 und 1.024 Pixeln mit und ohne Bilder. Reduzierte Bewegung deaktivierte beide Animationen.
- Nach dem abschließenden Lauf waren keine temporären Tabellen oder aktiven Aufgaben in TEST vorhanden.

Die Abnahme umfasst die simulierte Zustelllogik, die lokale Prüfung von Zahlungsmerkmalen und die native Scheduler-Integration im isolierten CLI-Bootstrap. Für eine spätere Versandfreigabe sind die Datenquellen für Einwilligungen, Abmeldungen und Testkäufe, die operative Versandsteuerung und die Abnahme in den vorgesehenen Mailclients separat zu prüfen.
