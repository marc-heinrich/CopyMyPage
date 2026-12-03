# CopyMyPage dev0.0.29

## Nativer Webcron · Issue #194 · 03.12.2026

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
