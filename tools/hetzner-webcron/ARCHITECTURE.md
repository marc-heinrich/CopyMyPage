# Webcron- und Integrationsverträge

**Historischer Phase-2-Entwurf.** Die aktuelle Betriebsanleitung beschreibt den schlanken nativen Webcron aus #194. [Aktuelle Betriebsanleitung](README.md#aktuelle-betriebsanleitung-für-den-nativen-webcron)

Stand 3. Dezember 2026. Isolierter Testkandidat für CopyMyPage dev0.0.29. Die Betriebsdokumentation des bisherigen Runners und die Anleitung für dessen produktiven Einsatz gelten bis zur gesonderten Freigabe weiter.

## Ursache und Checkout-Befund

Der bisherige Runner bildete aus dem Hash von Joomla `TaskModel.php` mit `array_search()` eine Versionsnummer und verglich sie mit dem Manifest. Joomla 6.2.2 enthält in den betroffenen vier Dateien dasselbe Scheduler- und Mail-Paar wie 6.2.1. Die Suche liefert trotzdem 6.2.1. Der Runner bricht daher vor dem ersten Request ab. Mehrere Versionsnamen für ein identisches Profil würden dieselbe Mehrdeutigkeit erzeugen. Das vorangegangene Update von 6.2.0 auf 6.2.1 hatte dagegen tatsächlich die vier Dateien geändert.

Der installierte `PaymentIntegrationContract.php` hat seine eigene versionsgebundene Prüfung. Das betrifft kostenlose native Erstellung und Bestätigung im `PaymentMailScope`, den eigenen PayPal-Capture vor Autorisierung eines POST, die Finalisierung über das native BookingModel und den Postflight des eigenen PayPal-Plugins. Eine bereits bewiesene Zahlung bleibt im Ledger. Ein nativer DPCalendar-PayPal-Checkout aus dem bisherigen Code verwendet einen eigenen Weg ohne diesen Mail-Scope. Die Wiederholungs- und Löschsperren dieser Route lagen bereits in `NativeReservationService`, im Systemplugin und im Buchungsmodell. Die Übertragung bereits gespeicherter Outbox-Nachrichten benutzte die Buchungsmail-Quellprüfung bisher nicht.

Auf DPCalendar 11.0.0 haben sich zusätzlich alle sechs ursprünglich geschützten DPCalendar-Buchungs- und Maildateien geändert. Der Hersteller liefert typisierte Zahlungsereignisse und neue Elternmethoden für Payment-Plugins. Der bestehende CopyMyPagePayPal-Adapter definiert noch die alten Positionsparameter und Rückgabetypen. PHP kann die Klasse deshalb bei Vendor-11-Bootstrap nicht sicher laden. Der neue Provider-Bootstrap prüft den Elternvertrag vor der Klassenauflösung. Auf einem unbekannten Vertrag registriert er keine Zahlungsereignisse. Änderungen rund um Dispatcher, Buchung und Ticketmodell müssen vor einer Freigabe von Vendor 11 fachlich geprüft werden.

Der separate Notfallkandidat unter `C:/wamp/www/joomla6_test/tmp/cmp-update-robust/recovery/PaymentIntegrationContract.php` bindet das bisherige Joomla-Mailpaar an die freigegebenen Quellkombinationen. Alle bestehenden DPCalendar- und PHPMailer-Sollwerte bleiben Teil der Prüfung. SHA-256 `c48c92b02e9ec8e36be00299c578206a16774b63791afa63527248e8dddb4690`. Der Kandidat gilt für die bisherige Helferstruktur und DPCalendar 10.12.4. Er beseitigt die eigenständige Checkout-Sperre. Für die Wiederherstellung des bisherigen zentralen Runners ist eine gesonderte Änderung erforderlich.

## Abhängigkeiten

Jede Zeile für einen Scheduler-Task setzt die gemeinsame Infrastruktur voraus. Sie umfasst den authentifizierten Joomla-Webcron, Scheduler/TaskModel/Task, Routinen-Events, die CopyMyPage-Systemintegration beim Joomla-Boot sowie TaskNotification für native Historie. Dazu gehören die Scheduler-Tabellen, Präfix, native Sperren, die persistierten Zähler und das Log. Der Shell-Wrapper und die privaten Dateien stellen Exklusivität, Fristen, Cursor, Pending-Evidenz und Betriebsdiagnose sicher.

| Aufgabe oder Eintrittspunkt | Zusätzliche Abhängigkeiten und Entscheidung |
| --- | --- |
| Joomla Session GC | `task/sessiongc`, Session-Handler und Tabellen. Bei eingeschalteter Task-Benachrichtigung zusätzlich Joomla-Mail. |
| Joomla Action-Log-Löschung | `task/deleteactionlogs`, Action-Log-Tabellen. Bei Benachrichtigung zusätzlich Joomla-Mail. |
| Joomla Global Check-in | `task/globalcheckin`, Joomla-Tabellen mit Checkout-Spalten. Bei Benachrichtigung zusätzlich Joomla-Mail. |
| Joomla Logrotation | `task/rotatelogs`, Joomla-Logpfad. Bei Benachrichtigung zusätzlich Joomla-Mail. |
| Joomla Offline/Online | `task/sitestatus`, Site-Konfiguration. Der Dispatcher prüft Offline erneut vor weiteren Aufgaben. Bei Benachrichtigung zusätzlich Joomla-Mail. |
| Joomla Request-Aufgabe | `task/requests`, native HTTP-Schnittstelle und die im definierten Task enthaltene Konfiguration. Aktive Definitionen und ausgehende Zielkonfiguration bei Migration inventarisieren. |
| Joomla Bildprüfung | `task/checkfiles`, Dateizugriff und Joomla-Mail. |
| Joomla Datenschutz-Einwilligung | `task/privacyconsent`, Benutzer-/Einwilligungsdaten und Joomla-Mail. |
| Joomla Update-Benachrichtigung | `task/updatenotification`, Update-Feed und Joomla-Mail. |
| Sitzplatzfreigabe | CopyMyPage-Taskplugin, ReservationCleanupService, Cart-/Seat-/Event- und Inventartabellen. Die Freigabe nutzt den eigenen Transaktionspfad. Der Runner prüft vor der Ausführung die DPCalendar-Metadaten auf Konsistenz. |
| Native DPCalendar-Buchungslöschung | Nativer Task und geprüfte Löschdefinition, NativeCleanupTask, MVC-Factory und Booking-/TicketModel-Adapter, Booking-/Ticketmodelle und Tabellen von DPCalendar, ReservationCleanupService, gemeinsamer DB-Lock, Savepoint, ACL des gespeicherten Task-Eigentümers, Seats, Action-Log und ggf. ausschließlich lesender Zahlungsstatus. Die Schutzprüfung liegt vor dem nativen Aufruf und bei manueller verwalteter Löschung in der Anwendung. |
| Payment-Recovery | CopyMyPage-Taskplugin, PaymentReconciliationService, eigener Zahlungsledger, unveränderte GET-only-Aufräumsemantik, atomare Finalisierung und persistierte Outbox. Der kombinierte Task braucht alle eingeschalteten Verträge. Ein gespeicherter Outbox-Job lässt sich unabhängig von einer Neurenderung versenden. |
| Kostenloser Checkout | OrderCheckoutService, native Buchungs- und Ticketpipeline, Sitzplatzbindung, PaymentMailScope mit Render-Ereignis, Transaktion, Outbox-MIME und Post-Commit-Transport. |
| Eigener PayPal-Zahlungsweg | Vertragsprüfung vor Laden des DPCalendar-Elternplugins und vor einem neuen Start, BookingIntegrity/PaymentAttemptRepository, PayPalOrdersClient, beweisgebundener Capture mit dauerhafter Identität, native Finalisierung im Mail-Scope und Outbox. |
| Nativer DPCalendar-PayPal-Zahlungsweg | Site-Controller, DPCalendar PaymentPlugin und PayPal, Event-Kette sowie Systemplugin und NativeReservationService. Verwaltete Starts und Callbacks prüfen die Verträge vor dem nativen Provider-Listener. |
| Capture, Finalisierung und wiederholte Callbacks | Geschützte Buchungszuordnung, DB-Sperren und Ledger-Zustände bleiben maßgeblich. Eine unklare Capture-Antwort erlaubt keinen neuen Auftrag. Die native Callback-Route bindet weiterhin Token, Zahlungsauftrag und Buchung. |
| Outbox-Versand | Persistierter MIME-Umschlag, Empfänger- und Beweisbindung, Mail-/PHPMailer-/SMTP-Vertrag und bereits vorhandenes Lease-/Unknown-Verhalten. Zulassung vor dem Lease. |
| CopyMyPage-/Provider-Installer | Der Komponenteninstaller besitzt den bestehenden PaymentSchema-Vertrag. Der Provider-Postflight prüft Vendor-Mail und die Elternschnittstelle vor Schema-Setup. Uninstall behält seinen bisherigen Ablauf. |
| Andere DPCalendar-/Drittanbieter-Routinen | Die zentrale Queue sperrt sie bis zur Aufnahme eines geprüften Profils. Eigenständige Geschäftsregeln werden aus der jeweiligen nativen Erweiterung abgeleitet. |
| Native Joomla-Benachrichtigungen | TaskNotification speichert die Historie und kann im selben Ablauf mailen. Auch Fehler-, Orphan- und Fatal-Benachrichtigungen zählen als Abhängigkeit. Ein Task wird bei inkompatibler Joomla-Mail nur weitergeführt, wenn alle Zustelloptionen ausdrücklich aus sind oder ihre geprüften Defaults aus sind. |

## Auswahl der Betriebsform

| Variante | Ergebnis |
| --- | --- |
| Bestehender nativer HTTPS-Aufruf pro Task | Behält Web-SAPI, native Aufgabenhistorie, Sperren, Request-Grenzen, Webcron-Authentifizierung und das bewährte Unsicherheitsmodell. Der Dispatcher muss weiterhin Joomla-DB- und Protokollkontrakte prüfen. Gewählte Betriebsform. |
| `scheduler:run --id` oder `--all` | Dokumentierte öffentliche Schnittstelle. Joomla 6.2.2 übergibt lokal in `TasksRunCommand` `allowDisabled` und `allowConcurrent`. `--all` liefert bei mehreren Tasks keinen Einzel-Exitstatus. Unterschiedliche Web-/CLI-Kontexte betreffen ACL, Ereignisse und Mail. Separate Qualifizierung wäre nötig, bevor ein Teil der Sicherheitsvorkehrungen entfallen kann. |
| Eigener lokaler Scheduler-Adapter | Ein direkter Aufruf des Joomla-Schedulers würde Core-Bootstrap und eine zusätzliche verantwortliche Ausführungsgrenze einführen. Ein eigener Scheduler müsste native Buchung, Sperren, Offline und Historie nachbilden. Für den aktuellen Betrieb fehlt ein nachgewiesener Vorteil. |

[Joomla-Anleitung zur CLI und ihrem Nebenläufigkeitsverhalten](https://guide.joomla.org/user-guide/scheduled-tasks/run-task-from-cli)

## Zulassung und Zustände

Der private Katalog `source-profiles.json` und die Anwendungsdatei `integration-profiles.json` enthalten freigegebene Tupel je Vertrag. Der Leser vergleicht alle gemeinsam gebundenen Dateien. Kein Hash wählt eine Manifestversion aus. Joomla-Version, DPCalendar-Version und PHP-CLI-Version stehen in der Diagnose. Ein Manifest-/Datenbankunterschied ist ein Konsistenzbefund, der von der Quellzulassung getrennt bleibt.

Die meisten Altprüfungen bleiben als Sicherheitsverträge erhalten. Vier Joomla-Scheduler-Dateien beziehungsweise -Pfade schützen Trigger, Zustandsführung und Ausführung. Das gemeinsame Profil deckt zusätzlich Event/TaskTrait und TaskNotification ab. Das separate Joomla-Mailpaar schützt Renderreihenfolge und Transport. Die DPCalendar-Maildateien schützen den Versand innerhalb des nativen Save-Pfads. Booking-/Ticketlöschung und die Integration ins Systemplugin sind eigenständig. Die CopyMyPage-Taskdefinitionen, ihre IDs und für native Bereinigung der genehmigte Definitionshash bleiben geprüft. Die feste Zahl 21, das Laufzeit-Reflection auf die Payment-Konstante und die Manifest-Gleichheit mit dem Profil entfallen. Unbekannte kritische Dateien und Mischungen bleiben gesperrt.

| Bisherige Quellprüfung | Vertrag und Schutz im Kandidaten |
| --- | --- |
| `ScheduleRunner.php`, `Scheduler.php`, `TaskModel.php`, `Task.php` | Gemeinsames Scheduler-Profil. Der Paarabgleich bleibt auch bei neuen Manifestversionen erhalten. Konfigurations- und DB-Prüfungen schützen Trigger, native Sperren, Historie und Schemazustand. |
| `CopyMyPage.php` des Systemplugins | Gemeinsamer Boot-Vertrag. Sein Austausch kann auch andere Routinen beeinflussen, weil das Plugin auf jedem Webcron-Request Ereignisse und MVC-Ersatz registriert. |
| `CopyMyPage.php` des Taskplugins | Separate Zuordnung zu Freigabe und Payment-Recovery. Ihre auszuführenden Routinen greifen auf verschiedene Anwendungsdienste zu. |
| `PaymentReconciliationService.php` und `PaymentIntegrationContract.php` | Zugeordnete Recovery- und Anwendungsguards. Der fest im Runner codierte Recovery-Hash und der lesende Bootstrap der Checkout-Klasse entfallen. |
| `NativeCleanupTask.php`, `NativeCleanupMVCFactoryProvider.php`, `ReservationCleanupService.php` und natives Task-`DPCalendar.php` | Löschvertrag für Task-Erkennung, ACL und Wrapper um das native Modell. ReservationCleanupService ist zusätzlich für Sitzfreigabe relevant. Die nativen Booking-/Ticketmodelle und Tabellenklassen sind als Quellen im Löschvertrag aufgenommen. |
| DPCalendar-`BookingModel.php`, `MustacheMailTemplate.php`, `NotificationMailTrait.php`, `SendNewBookingMail.php`, `SendPaidBookingMail.php`, `SendNotificationMail.php` | Gemeinsames Buchungs-/Mailprofil. Die Quellzulassung schützt Umfang, Kontext und Zeitpunkt des Renderens sowie die Transaktionsgrenze. |
| Joomla-`MailTemplate.php`, `Mail.php` und `PHPMailer.php` | Joomla-Mailprofil und Transportprofil. Abhängige Task-Benachrichtigungen behalten bei Bedarf einen Satz aus Scheduler- und Mail-Paar. Bereits erstellte Outbox-Nachrichten brauchen den verwendeten Mail-/SMTP-Transport. PHPMailers `SMTP.php` ist dafür zusätzlich erfasst. |

Der Katalog erlaubt Standardroutinen ausdrücklich. Neue Routinen und neue semantische Vendor-Quellen werden erst nach Prüfung ihrer fachlichen Grenzen aufnehmbar. Die bestehende Freigabe für native Löschung kontrolliert weiterhin den aus Taskdefinition, Eigentümer, Parametern und Zeitregeln gebildeten Hash. Änderung einer genehmigten Definition wird als Integritätsproblem behandelt. Konfigurationshash, native Zähler und Ausführungshistorie bleiben eigenständige Prüfungen.

Die Normalisierung prüft zuerst die PHP-Syntax. Der Fingerabdruck verwendet anschließend die kontextunabhängige PHP-Tokenklassifikation und verwirft freie PHP-Leerraumtokens und gewöhnliche Kommentare. PHPDoc, Stringinhalt, eingebettete Ausgabe und andere Tokens bleiben vollständig signifikant. Bei `__LINE__` und `__halt_compiler()` gilt die bytegenaue Prüfung. Die Kataloge sind überprüfte Berechtigungsdaten und gehören mit dem jeweiligen Code in denselben kontrollierten Deployment-Schritt. Den Vergleichscode in Anwendung und Runner aus derselben Datei bereitstellen und die Bytegleichheit vor Auslieferung prüfen. Quellenherkunft und Paketprüfung bleiben eigenständige Nachweise. Automatisierte Tests können Unterschiede aufzeigen, erteilen aber keine neue Zulassung.

| Zustand | Verhalten |
| --- | --- |
| `healthy` | Alle aktiven, vom Runner erfassten Aufgaben sind zugelassen. Erst ein vollständig beobachteter Lauf ist ein erfolgreicher Heartbeat. |
| `degraded` | Mindestens eine Aufgabe blockiert, mindestens eine andere verfügbar. Exit 24 bei sonst erfolgreichem Lauf. Diagnose zeigt Aufgaben-ID, Vertragsname, Invariante, Dateipfad und verfügbare IDs ohne Taskparameter oder Personendaten. |
| `blocked` | Gemeinsamer Vertrag, Schema, Konfiguration oder jede relevante Funktion blockiert. Keine Requests. |
| `maintenance` | Update-Markierung oder absichtlicher Offline-Zustand. Joomla-Offlinesignale behalten das bisherige Wrapper-Verhalten. |
| `uncertain` | Pending, nicht abgeschlossener Request oder harte Zeitgrenze. Vollständige Evidenz prüfen, bevor eine weitere Ausführung zulässig wird. |

Neue Kompatibilitäts- und Zustandsereignisse landen im privaten Operationslog. `cron-health.json` hält den letzten Zustandswechsel. `cron-operations.php health` erkennt anhaltend eingeschränkte oder fehlende Läufe anhand des letzten Abschlusses. Die zuvor optionale Healthchecks-Schnittstelle unterscheidet weiter erfolgreiche und fehlgeschlagene Läufe. Ein dauerhaft aktivierter, unabhängiger Wächter ist Voraussetzung für eine Benachrichtigung, falls der Wrapper überhaupt nicht startet. Bei aktivierter Überwachung dient der Erfolgsping nur als Heartbeat.

Der lesende Preflight liefert den Betriebszustand im JSON-Feld `state`. Ein Exitcode 0 bestätigt dabei die Erstellung der Inventur. Bei automatisierter Abnahme daher auch `state`, `pending_request` und die nativen Sperren auswerten.

## Phase 2 · Strukturvertrag und Integrität

Beide Generation-2-Kataloge haben genau `schema: 2` und `contracts`. Der gemeinsame PHP-Leser bestimmt Katalognamen, Prüfgruppen und Pflichtpfade. Er validiert alle Gruppen vor jeder Zulassung. Jede Variante einer Gruppe muss ein vollständiges SHA-256-Tupel sein. Doppelte JSON-Schlüssel, doppelte Tupel, unbekannte Gruppen und Pfade, falsche Typen und leere Prüfmengen sperren die Zulassung. Eine deklarative Vendor-Revision kann nach Prüfung ein ganzes Tupel hinzufügen oder ersetzen. Die PHP-Strukturgeneration bleibt dabei gleich.

Jede Anwendungszeile setzt Dateiintegrität, strukturelle Katalogvalidität und den aktuellen registrierten Joomla-Schemastand voraus. Die Zuordnung ist in `IntegrationSourceProfiles::ENTRIES` festgelegt.

| Eintrittspunkt | Zusätzliche Pflichtverträge |
| --- | --- |
| Kostenloser Checkout und Finalisierung | `booking_mail`, `joomla_mail`, `mail_transport`, `outbox_transport` |
| Eigener Checkout, Start, Capture und administrative Vorbereitung | `booking_mail`, `joomla_mail`, `mail_transport`, `owned_provider` |
| Eigener Provider-Bootstrap | `owned_provider` vor Instanziierung der Vendor-Unterklasse |
| Verwalteter nativer Zahlungsstart und Callback | `native_payment`, `booking_mail`, `joomla_mail`, `mail_transport` |
| Persistierter Outbox-Job | `outbox_transport` vor Lease und Transport |
| Provider-Postflight | `booking_mail`, `joomla_mail`, `mail_transport`, `owned_provider` vor Schema-Setup |
| Automatische native Löschung / manuelle Modelllöschung | `native_deletion` und bei Scheduler-Aufruf zusätzlich `native_deletion_task` |
| Manuelle beleggebundene Freigabe | `native_deletion` und `native_payment` vor Providerabfrage |
| Sitzfreigabe | Konsistenter registrierter DPCalendar-Stand und CopyMyPage-Quellen. Der Pfad setzt kein kompatibles DPCalendar-Buchungs- oder Zahlungsprofil voraus. |
| Kombinierter Recovery-Task | `booking_mail`, `joomla_mail`, `mail_transport`, `outbox_transport`. Zentral ist bei vorgeschriebenem Ledger-Opt-in auch `owned_provider` erforderlich. Der direkte GET-only-Ledgerpfad prüft `owned_provider` und `booking_mail`. |

`integration-integrity.json` bindet die gemeinsam auszuliefernden CopyMyPage-Dateien bytegenau. `runner-integrity.json` bindet die fünf privaten Code-/Wrapperdateien und den SHA-256 des Site-Manifests. Die Manifeste enthalten keinen eigenen Hash. Die Kopien des Profilvergleichs sind bytegleich. Die Kataloge werden unabhängig von den Code-Manifesten strukturell validiert. Der Runner erfasst ihre tatsächlichen Bytes im Dispatch-Nachweis. Manifeste und Kataloge sind vertrauenswürdige Betriebsdaten. Der Schutz setzt kontrollierte Schreibrechte und geprüfte Deploymentquellen voraus.

Der private Wrapper nutzt `config-shell-v2`. Der frühe Runner-Bootstrap prüft die PHP-Abhängigkeiten vor dem Laden. Der authentifizierte zentrale Webcron-Aufruf liefert die erwartete Site-Generation über `X-CMP-Cron-Generation`. Ein hoch priorisierter Listener prüft im Webprozess Schema und Installation und bestätigt diese Generation vor dem nativen Joomla-Listener. Fehlende, mehrdeutige oder abweichende Bestätigung hält die Anfrage in Pending. Joomla behält Authentifizierung, Ausführung und Historie. Direkte native oder Lazy-Aufrufe ohne Runner-Header bleiben möglich, wobei die verwalteten Fachpfade ihre eigenen Guards durchlaufen.

Die Bestätigung belegt die ausgeführte Guard-Schnittstelle, die beobachteten Metadaten und den verifizierten Diskstand. Bereits geladenes PHP außerhalb dieser Guard-Schnittstelle kann trotz passender Disk-Hashes alten Code ausführen. Unkoordinierte automatische Updates können zwischen Guard und Aktion beginnen. Bei Altcode ohne Listener ist der fehlende Bestätigungsheader erst nach dem Request erkennbar. Kontrollierte Updates benötigen eine Triggersperre, das Auslaufen aktiver Requests und nach lokalem Hostingverfahren neu geladene Web-PHP-Worker. PHP-SAPI- und Linux-Zielabnahme bleiben gesondert.

## Updates, Migration und Rückfall

Vor geplanter Aktualisierung die eigene `.cmp-update-in-progress`-Markierung setzen, neue Cronläufe suspendieren, laufende Task-Ausführung und Locks auslaufen lassen und Pending offen klären. Joomla hinterlässt während einer nativen Webaktualisierung `administrator/components/com_joomlaupdate/update.php`. Der Kandidat prüft diesen Marker, die in der Datenbank registrierten Versionen und das jüngste Joomla-MySQL-Schema. Betroffene Quellstände werden vor dem Dispatch erneut geprüft. Bei Abweichung nach einem Request bleibt Pending auch dann bestehen, wenn bereits ein Historieneintrag vorliegt. Die Anwendungsprüfung vergleicht zusätzlich die im Prozess geladene Joomla-Version mit dem Manifest auf Disk.

Eine Disk-Prüfung kann bereits im Webprozess geladene PHP-Klassen, einen noch nicht sichtbaren Dateiaustausch und Nebenwirkungen unbekannter Installer nicht beweisen. Bei Erweiterungsupdates und kontrolliertem Deployment Wartungsmarke für die ganze Dauer verwenden. Nach Abschluss OPcache/Web-PHP nach dem Hosting-Verfahren neu laden, CLI- und Weblaufzeit vergleichen und erst anschließend ein konsistentes Preflight und die fachlichen Proben ausführen. Unkoordinierte manuelle oder CLI-Aufrufe bleiben für Systemtasks ein Betriebsrisiko. Fachlich kritische CopyMyPage-Pfade prüfen sich auch beim direkten Eintritt.

1. Alten Wrapper, Runner, Operationsdatei und betroffene CopyMyPage-Dateien in einem privaten Backup sichern. Taskdefinitionen und vorhandene Pending-Evidenz inventarisieren. Source-Profile und DB-Schema auf dem Ziel lesen. Die freigegebenen Aufgaben-IDs und alle Benachrichtigungseinstellungen prüfen.
2. Unter Wartungsmarke den Kandidaten nach individueller Freigabe in die vorgesehenen Verzeichnisse übernehmen. Beide Kataloge zusammen mit dem passenden Code mit kontrollierten Rechten bereitstellen. Native Löschung und Payment-Recovery separat anhand der bestehenden Opt-in- und Abnahmebedingungen behandeln.
3. Vor dem ersten Scheduler-Trigger Preflight, native Sperren, Exklusivität und die Versions-/Schema-Evidenz prüfen. Provider und tatsächliche SMTP-Zustellung sind getrennte Abnahmen. Einen harmlosen nativen Task einzeln beobachten und ein vollständig zuordenbares natives Log prüfen. Heartbeat und Zustandswechsel sowie ausbleibende Läufe über den betriebsseitigen Monitor prüfen.
4. Bei Rückfall zum letzten gemeinsam qualifizierten Stand zurückkehren. Bei unbekannter Joomla-Version kann der ursprüngliche globale Guard erneut blockieren. In diesem Fall den alten Runner suspendiert halten. Pending-Datei, bestehende Logs und Lock-Inode erhalten. Eine DB-/Vendor-Rückstufung braucht eigene Sicherung und Freigabe.

Für den kontrollierten Dateiaustausch die vollständige Generation in einem separaten Stagingbereich vorbereiten und beide Manifeste, beide Kataloge, die Kopien des Profilvergleichs und die vorgesehenen Zielpfade verifizieren. Den stabilen Laufzeitordner mit Lock, Pending und Logs erhalten. Bei einem dateiweisen Austausch die Triggersperre und den Marker bis nach vollständiger Verifikation und Web-PHP-Neuladung halten. Ein Umbenennen je Datei ist kein atomarer Gesamtwechsel. Bei Abbruch unter der Sperre den vollständigen geprüften vorherigen Dateisatz wiederherstellen oder die kontrollierte Aktivierung beenden.

Das Komponentenmanifest nimmt Site-Katalog und Site-Integritätsmanifest unter `site/src/Service/` über die deklarierte Quellstruktur auf. System- und Taskklassen liegen in den jeweiligen Plugin-`src`-Ordnern. Das Provider-Plugin liefert `services/provider.php`, `src/` und den über `<scriptfile>` deklarierten Installer. Der private Runner benötigt `source-profiles.json` und `runner-integrity.json` zusammen mit den privaten Skripten. Auf FCV ist das private Verzeichnis `/usr/home/fernbr/private/copymypage-cron`, der Joomla-Webroot `/usr/www/users/fernbr`. Der [Phase-2-Testindex](../../test/milestones/dev0.0.29.md) enthält das Zielinventar und die Prüfergebnisse.

Die Paketdatei listet das Provider-Unterpaket derzeit vor System- und Taskplugin. Vor einer Paketübernahme muss der Provider nach der Komponente und diesen beiden Plugins installiert werden. Die vorhandene Paketdefinition wurde für Phase 2 nur gelesen. Während der kontrollierten CMP-Wartungsmarke darf der vollständig qualifizierte Provider-Postflight das additive Schema prüfen. Ein nativer Joomla-Core-Update-Marker und eine unvollständige Generation sperren auch diesen Einstieg.

Für kompatible Updates mit vertrauten Verträgen fällt die manuelle Anpassung der Versionsliste weg. Bei einer echten Änderung bleibt die fachliche Requalifizierung des betroffenen Vertrags, die Prüfung der Herkunft und eine deklarative Katalogänderung. Weitere operative Risiken und aktuelle Testergebnisse stehen in der Testübersicht.
