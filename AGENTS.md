# Repository Guidelines

## 1. Geltung und Rangfolge

Diese Datei enthält die verbindlichen allgemeinen Arbeitsregeln für KI-Agenten bei CopyMyPage.

Sie gilt für Arbeiten an der maßgeblichen lokalen Joomla-Entwicklungsinstallation

`C:\wamp\www\joomla6`

und an der isolierten Testinstallation

`C:\wamp\www\joomla6_test`

sofern für ein betroffenes Unterverzeichnis keine spezifischere `AGENTS.md` existiert. Die weitergehenden Testrechte nach Abschnitt 2 gelten ausschließlich für die dort definierte Testinstallation.

Bei Konflikten gilt folgende Reihenfolge:

1. ausdrückliche Anweisung des Benutzers im aktuellen Auftrag,
2. spezifischere `AGENTS.md` im betroffenen Unterverzeichnis,
3. diese `AGENTS.md`,
4. ein ausdrücklich genannter GitHub-Issue für Scope und Abnahmekriterien,
5. aufgabenbezogen geladene Projektreferenzen,
6. bestehende Implementierung und etablierte Projektkonventionen.

Bestehender Code wird nicht allein deshalb geändert, weil er von allgemeinen Empfehlungen, Framework-Standards oder persönlichen Präferenzen des Agenten abweicht. Diese Datei ist kein Auftrag zur allgemeinen Modernisierung oder Bereinigung.

**Kanonische Regelquelle:** Für die Pflege und für externe Arbeitskontexte (insbesondere ChatGPT) ist die aktuelle `AGENTS.md` im Standardbranch `main` von `marc-heinrich/CopyMyPage` maßgeblich: https://github.com/marc-heinrich/CopyMyPage/blob/main/AGENTS.md. Vor entwicklungsbezogenen Aufgaben diese Fassung neu abrufen; ältere Uploads, Projektkopien und Gesprächszusammenfassungen sind kein Aktualitätsnachweis. Ist der Abruf nicht möglich, die fehlende Aktualitätsprüfung ausdrücklich benennen. Codex verwendet im lokalen Arbeitsbereich die dort vorhandene Datei; GitHub-Änderungen gelangen erst durch die vom Benutzer veranlasste Synchronisierung auf den Desktop. Für den tatsächlichen Entwicklungsstand gilt weiterhin der Vorrang der lokalen Joomla-Installation nach Abschnitt 2.


### Verbindliche Facharchitektur: DPCalendar-first

- DPCalendar ist das führende System für Buchungen, Tickets, Zahlungsstatus und Zahlungsabwicklung. Ausschließlich das originale DPCalendar-PayPal-Plugin ist für produktive PayPal-Zahlungen vorgesehen. CopyMyPage ergänzt den nativen Ablauf um Sitzplan, Sitzplatzauswahl, Reservierung, Warenkorb, Sitzplatzbindung, Integrität und Audit; es ersetzt keine native Zahlungslogik.
- Das historische eigene Plugin `plg_dpcalendarpay_copymypagepaypal` und seine eigenen Capture-, Webhook-, Ledger-, Outbox- und Recovery-Pfade sind kein aktives Entwicklungsziel und keine Grundlage für neue produktive Funktionen. Nicht weiterentwickeln, reaktivieren oder als Voraussetzung für den nativen Checkout, Webcron oder dessen Kompatibilitäts- und Paketierungsverträge einführen. Eine Wiederaufnahme erfordert einen neuen ausdrücklichen Auftrag des Maintainers. Historische Quellen und Daten bleiben ohne gesonderten Auftrag unverändert; insbesondere keine pauschale Deinstallation, Datenlöschung oder Freigabe ungeklärter Altzahlungen.
- Die native DPCalendar-Buchungs-/Ticketlöschung bleibt führend. CopyMyPage begleitet sie transaktional mit der erforderlichen Sitzplatz-, Cart-, Inventar- und Audit-Aktualisierung. Der separate CopyMyPage-Sitzfreigabetask verarbeitet nur verfallene Carts ohne native Buchung. Keine zweite zeitbasierte native Buchungsbereinigung in CopyMyPage. Native Löschkriterien und finanziell ungeklärte Fälle erfordern eine gesonderte fachliche Freigabe; Alter und lokaler Buchungsstatus allein sind kein PayPal-Negativnachweis.
- Für Webcron-, Update-, Integrations- und Checkout-Aufgaben zuerst den tatsächlich benötigten nativen Funktionsumfang und die realen Abhängigkeiten prüfen. Vorhandener Altcode oder historische Tests begründen keine neue fachliche Anforderung. Gemeinsame, für den nativen Ablauf notwendige Schutzfunktionen erhalten; versehentliche Abhängigkeiten vom eigenen Zahlungsweg melden und ihre Entkopplung nur im freigegebenen Scope umsetzen. Keine Änderungen an Joomla-/DPCalendar-Core oder dem originalen PayPal-Plugin als reguläre Lösung.

Grundlagen: [#188 – Zahlungsstrategie](https://github.com/marc-heinrich/CopyMyPage/issues/188), [#185 – zentraler Webcron ohne eigene Zahlungs-Recovery](https://github.com/marc-heinrich/CopyMyPage/issues/185), [#189 – native Bereinigung](https://github.com/marc-heinrich/CopyMyPage/issues/189). Die früheren Entwicklungsansätze [#184](https://github.com/marc-heinrich/CopyMyPage/issues/184) und [#187](https://github.com/marc-heinrich/CopyMyPage/issues/187) sind bewusst als nicht geplant geschlossen, nicht als erfolgreich abgenommen.

---

## 2. Entwicklungsumgebung und Pfade

Die autoritative Joomla-Entwicklung und die zur späteren Übernahme vorgesehenen Änderungen erfolgen in:

`C:\wamp\www\joomla6`

Dort liegen die maßgeblichen installierten Komponenten, Module, Plugins, Templates, Medien und Sprachdateien.

Das Verzeichnis:

`C:\Users\User\Documents\CopyMyPage`

ist Quell-, Dokumentations- und Distributionsablage. Änderungen werden nicht eigenständig nach `src`, `pkg_copymypage`, `dist` oder andere Repositorybereiche übertragen. Diese Synchronisierung übernimmt grundsätzlich der Benutzer, sofern sie nicht ausdrücklich beauftragt wird.

Existiert dieselbe Datei in Live-Instanz und Repository, ist für Entwicklungsarbeiten standardmäßig die Live-Datei maßgeblich.

Reine Projekt- und Agentendokumentation wie `AGENTS.md`, `DESIGN.md` und Dateien unter `docs/` wird an ihrem tatsächlichen Repository-Standort bearbeitet. Dafür ist kein Live→Repo-Sync erforderlich. Die Live-Vorrangregel gilt nur für Entwicklungsartefakte, die sowohl in der Live-Instanz als auch im Repository vorhanden sind.

Versionierte Testquellen und synthetische Fixtures werden direkt unter `test/` im Repository gepflegt. Für diese Testdateien ist der Repository-Stand maßgeblich; installierte oder lokal archivierte Testkopien werden nicht automatisch zurücksynchronisiert. Für den getesteten Produktivcode bleibt die autoritative Joomla-Entwicklungsinstallation maßgeblich.

### Isolierte Testumgebung: `C:\wamp\www\joomla6_test`

`joomla6_test` ist ein **nicht autoritatives, veränderbares Testlabor** für Codex und andere ausdrücklich beauftragte Agenten. Ein Auftrag zur Durchführung von Tests oder zur Erprobung einer Lösung in dieser Umgebung erlaubt dort selbstständige Testaufbauten, gezielte Codeänderungen, Debugging, Installations-/Versionsversuche, Datenbankmigrationen sowie schreibende und auch destruktive Regressionstests. Dafür ist innerhalb des beauftragten Test-Scopes **keine weitere Einzelgenehmigung** nötig. Synthetische Testdaten, temporäre Dateien, Testkonfigurationen und Testdatenbankeinträge dürfen dabei angelegt, überschrieben oder entfernt werden.

#### Lokale TEST-Laufzeit

- TEST verwendet `http://joomla6-test.localhost/`. Der namensbasierte VirtualHost `joomla6-test.localhost` in `C:\wamp\bin\apache\apache2.4.62.1\conf\extra\httpd-vhosts.conf` hat den kanonischen DocumentRoot `C:\wamp\www\joomla6_test` und erlaubt nur lokale Zugriffe. Der alte Pfad `/joomla6_test` ist im Default-VirtualHost gesperrt. TEST sperrt HTTP-Zugriffe auf seine Temp-, Cache- und Logverzeichnisse sowie die WAMP-Verwaltungsaliase.
- TEST verwendet das lokale Datenbankschema `joomla_db_test` mit einem eigenen, auf dieses Schema und den lokalen Zugriff beschränkten Benutzer. Der Benutzer darf keine Rechte auf DEV- oder andere Schemas und keine Weitergabeberechtigung (`GRANT OPTION`) besitzen. Zugangsdaten gehören nicht in die Dokumentation.
- Der private Laufzeitbaum `C:\wamp\copymypage-test-runtime` liegt außerhalb der Webroots. `http\log`, `http\tmp`, `http\upload` und `http\session` enthalten Apache- und PHP-Logs einschließlich Xdebug, allgemeine PHP-Tempdateien einschließlich des SOAP-Cache, Upload-Tempdateien und den PHP-Dateisession-Fallback. Joomla verwendet weiterhin die eigene Datenbanksession und die eigenen Anwendungsverzeichnisse.
- PHP-CLI-Regressionstests verwenden PHP 8.4.28 und das Profil `C:\wamp\copymypage-test-runtime\cli\ini\99-test-runtime.ini`. `cli\log`, `cli\tmp`, `cli\upload` und `cli\session` sind die zugehörigen Schreibverzeichnisse. In einer separaten Testshell prozesslokal `PHP_INI_SCAN_DIR` auf `cli\ini` und `TEMP`, `TMP` und `TMPDIR` auf `cli\tmp` setzen. Die vollständige Initialisierung steht in [test/README.md](test/README.md#php-cli-profil-initialisieren).
- Das CLI-Profil gilt für jeden PHP-Regressionstest und seine PHP-Kindprozesse. `-n` überspringt das Profil und verwendet die geerbte Temp-Umgebung als Fallback. Explizite `-d`-Overrides und `stderr`-Umleitungen müssen auf verifiziert isolierte Schreibziele zeigen. Die vorhandenen I/O-Simulationen und fixture-spezifischen Pfadprüfungen gelten weiterhin.
- DEV und TEST teilen WAMP, den Apache-Dienst und dessen dienstweite Artefakte wie PID-Datei und Startmeldungen. Getrennt sind die anwendungsbezogenen Schreibpfade. Diese Einrichtung ist keine Betriebssystem-Sandbox. Änderungen an der WAMP-Konfiguration und an Windows-Diensten erfordern einen eigenen ausdrücklichen Auftrag.

**Vor dem ersten schreibenden oder destruktiven Zugriff zwingend Isolation prüfen:**

1. Den kanonischen Zielpfad einschließlich Junctions, Symlinks und verlinkter Unterverzeichnisse auflösen: kein Schreibzugriff darf tatsächlich in `C:\wamp\www\joomla6`, das Repository, andere Installationen oder ein externes System führen.
2. Die tatsächliche `configuration.php` und gegebenenfalls weitere DB-Verbindungen prüfen: Testdatenbank/-Schema und möglichst DB-Benutzer müssen eindeutig von `joomla6` und allen öffentlich erreichbaren Umgebungen getrennt sein. **Ein anderer Joomla-Tabellenpräfix allein genügt nicht.** Keine geteilten Tabellen, Credentials mit unbeabsichtigten Schreibrechten oder gemeinsam genutzten Datenverzeichnisse.
3. `tmp_path`, `log_path`, Cache-, Upload-, Session- und sonstige schreibbare Pfade auf Test-Isolation prüfen. Die tatsächlich wirksamen HTTP- und CLI-Schreibpfade einschließlich Upload, Tempdatei, Session und Logging messen. Bei CLI auch Kindprozesse, verwendete `-n`- und `-d`-Optionen und umgeleitetes `stderr` prüfen. Die Sperre des alten TEST-Zugangs über Default-Host, alternative Hosts, IP-Adressen und Aliase sowie die HTTP-Sperre der Laufzeitdateien bestätigen. Vorhandene echte oder kopierte Nutzer-, Buchungs-, Zahlungs- und Maildaten nicht als Wegwerf-Testdaten behandeln: nur synthetische oder ausreichend anonymisierte Daten für destruktive Versuche verwenden.
4. Automatische Tasks, Web-Crons, externe Webhooks, FTP/Deployments, echtes SMTP und Zahlungsprovider-I/O auf unbeabsichtigte Nebenwirkungen prüfen. Standard: simulierte Provider-/SMTP-Grenzen und keine Nachrichten oder API-Aktionen nach außen. PayPal-Sandbox-Transaktionen, reale Mailzustellung oder andere externe Schreibzugriffe nur auf gesonderten ausdrücklichen Auftrag; LIVE-Zahlungszugänge nie für Testläufe verwenden.

**Falls die Isolation nicht zweifelsfrei nachgewiesen ist: keine schreibenden Tests, sondern Befund melden und den sicheren Aufbau vorschlagen.** Die Bezeichnung `joomla6_test` allein gilt nicht als Isolationsnachweis.

**Klare Grenzen der Testfreiheit:**

- Schreibrechte aus diesem Abschnitt gelten für isolierte Testdateien und die zugehörige Testdatenbank. Nach verifizierter Isolation dürfen im Rahmen des beauftragten Tests auch dessen Laufzeitdateien in den angegebenen HTTP- und CLI-Ausgabeverzeichnissen unter `C:\wamp\copymypage-test-runtime` angelegt, geändert und entfernt werden. Andere Dateien dürfen für Vergleiche gelesen werden. Änderungen daran benötigen einen eigenen Auftrag.
- Innerhalb der isolierten Testkopie dürfen bei entsprechendem Testauftrag ausnahmsweise auch Joomla-/DPCalendar-Core-Dateien experimentell verändert werden. Solche Änderungen sind **niemals automatisch produktionsgeeignet** und dürfen nicht ungeprüft in `joomla6` oder das Repository übernommen werden.
- Keine eigenständigen Änderungen an WAMP-globaler Konfiguration, Windows-Diensten, fremden Datenbanken, anderen Websites, Git-Repositories oder öffentlich erreichbaren Systemen.
- Keine automatischen Syncs, Kopien oder Deployments von Testergebnissen in die autoritative Entwicklungsinstallation, das Repository oder die öffentliche Sandbox. Eine Übernahme braucht einen eigenen ausdrücklichen Implementierungsauftrag und erneute Prüfung der dort maßgeblichen Dateien. Nach Abschluss eines beauftragten Testlaufs dürfen nicht vertrauliche Testberichte und Prüfnachweise gemäß Abschnitt 11 kontrolliert unter dem Git-ignorierten `_local/` abgelegt werden.
- Ein Testauftrag ist keine pauschale Erlaubnis für fachfremde Änderungen, unbeauftragte Agenten/Subagents oder Git-Schreiboperationen. Für ausdrücklich reine Analyseaufträge bleibt auch `joomla6_test` zunächst read-only.

Tests sind im Bericht als **Testumgebung** zu kennzeichnen; relevante Versionen, verwendete Testdaten, echte gegenüber simulierten Schnittstellen, Änderungen und verbleibende Live-/Sandbox-Abnahmen offenlegen.

---

## 3. Benutzeränderungen schützen

Vor Änderungen in der autoritativen Entwicklungsinstallation werden die konkret betroffenen Live-Dateien erneut gelesen. In `joomla6_test` sind vor Änderungen die jeweiligen Testdateien und die Isolationsbedingungen aus Abschnitt 2 zu prüfen.

Ungewöhnlicher, unvollständiger oder fehlerhaft wirkender Code kann eine laufende oder absichtliche Benutzeränderung sein. Nicht unmittelbar beauftragte Bereiche werden deshalb nicht zurückgesetzt, bereinigt, formatiert, refaktoriert oder überschrieben.

Nur Dateien und Codebereiche ändern, die zur konkreten Aufgabe erforderlich sind. Wenn mehrere Lösungen möglich sind, die kleinste klare Änderung bevorzugen, die das gewünschte Verhalten vollständig herstellt.

Unbeauftragte Refactorings, Umbenennungen, Architekturänderungen, Abhängigkeitsupdates, Framework-Wechsel und UI-Redesigns unterlassen.

---

## 4. Analyse, Umsetzung und Freigabe

Bei reinen Prüf-, Analyse-, Review-, Ursachenforschungs- oder Planungsaufträgen zunächst ausschließlich read-only arbeiten. Dazu nur die tatsächlich erforderlichen Quellen laden.

Anschließend knapp zusammenfassen:

- Befund,
- wahrscheinliche Ursache,
- vorgesehene Umsetzung.

Danach auf ausdrückliche Freigabe warten.

Enthält der Auftrag bereits eine eindeutige Handlungsanweisung wie „ändere“, „behebe“, „implementiere“, „erstelle“, „ergänze“, „entferne“ oder „setze um“, ist dies bereits die Freigabe. Keine zusätzliche Bestätigung einholen.

Ein ausdrücklich beauftragter Test- oder Erprobungslauf in `joomla6_test` gilt nur für die dort in Abschnitt 2 erlaubten Eingriffe als freigegeben; die Freigabe erstreckt sich nie automatisch auf `joomla6`, Repository oder öffentliche Systeme.

Nach Freigabe im vereinbarten Scope bleiben.

---

## 5. Kontext sparsam laden

### Grundsatz

Nur Informationen laden, die für den aktuellen Auftrag benötigt werden. Keine vollständigen Dokumentations-, Issue- oder Meilensteinbestände vorsorglich einlesen.

### GitHub-Issues

Wenn der Benutzer eine konkrete Issue-Nummer nennt:

1. dieses Issue laden,
2. die betroffenen Live-Dateien lesen,
3. nur bei tatsächlichem Bedarf weitere verlinkte Issues oder Dokumentation öffnen.

Nicht automatisch:

- den gesamten Meilenstein,
- alle verwandten Issues,
- alle Kommentare historischer Issues,
- frühere Releases

laden.

Geschlossene Issues dienen primär als Historie. Sie werden nur bei Regressionen, Architekturfragen, früheren Entscheidungen oder ausdrücklich gewünschter Nachverfolgung geöffnet.

Historische Buchungs-, Ticket-, Zahlungs- und Testfalldetails sowie Meilensteinchronologien gehören in die betreffenden GitHub-Issues beziehungsweise Meilensteine, nicht in diese dauerhafte Regelsammlung. Konkrete Altfallnummern nicht ohne aktuellen Aufgabenbezug in die `AGENTS.md` übernehmen.

### Projektdokumentation

Zusätzliche Referenzen werden aufgabenbezogen geladen:

| Aufgabe | Zusätzliche Referenz |
| --- | --- |
| sichtbare UI-Änderung | `DESIGN.md` |
| Formulare, Formularzustände, reguläre Aktionsbuttons | zusätzlich `docs/UI_STYLE_GUIDE.md` |
| DPCalendar-/Ticket-/Sitzplatz-/Checkout-Workflow | `docs/DPCALENDAR_BOOKING_FLOW.md` |
| Helper → Script Options → WebAssetItem → JavaScript | `docs/agent/WEBASSETS.md` |
| Tests, Regressionen und Meilensteinabnahmen | `test/README.md`, danach nur die benötigten Testdateien und Meilensteinindizes |

Eine Referenz wird nicht allein deshalb vollständig gelesen, weil sie irgendwo verlinkt ist. Relevant ist der aktuelle Auftrag.

### Versionierte Testablage

- Einstieg ist `test/README.md`. Fachliche Tests liegen beispielsweise unter `test/com_copymypage/`, synthetische Eingabedaten unter `test/fixtures/`.
- `test/milestones/<version>.md` verknüpft die relevanten Tests mit dem GitHub-Meilenstein und den zugehörigen Issues. Wiederverwendbare Tests werden an ihrem fachlichen Pfad weitergepflegt und aus mehreren Meilensteinindizes referenziert.
- Pro Test beziehungsweise Testgruppe Zweck, Voraussetzungen, Startbefehl, erwartetes Ergebnis und Grenzen dokumentieren. Gemessene Ergebnisse mit Datum, Versionen und tatsächlicher Testumgebung kennzeichnen; historische Abnahmen nicht als aktuelle Testergebnisse ausgeben.
- `test/` liegt außerhalb von `src` und gehört nicht in installierbare Erweiterungen oder Release-ZIPs. Testquellen und synthetische Fixtures dürfen versioniert werden; lokale Konfigurationen, Zugangsdaten und generierte Ergebnisse bleiben ausgeschlossen. Aufzubewahrende generierte Ergebnisse gemäß Abschnitt 11 ablegen.
- Bei Pfadänderungen prüfen, ob CopyMyPage-Code aus dem Repository oder einer Installation geladen wird. Joomla-/DPCalendar-Abhängigkeiten und die Datenumgebung ausdrücklich benennen. Für schreibende Testläufe gelten unverändert die Freigabe- und Isolationsbedingungen aus Abschnitt 2 und 4.

### Projektspezifische Codex-Skills

- CopyMyPage-spezifische Skills werden unter `C:\Users\User\Documents\CopyMyPage\.agents\skills\<skill-name>\SKILL.md` abgelegt und durch die native Skill-Erkennung von Codex geladen, wenn das Repository als Arbeitsbereich geöffnet ist. Ein Pfadhinweis allein ersetzt die Skill-Erkennung nicht.
- Globale Skills unter `C:\Users\User\.codex\skills` bleiben davon getrennt und werden für CopyMyPage nicht ohne gesonderten Auftrag geändert. Die Verzeichnisse `.agents/` und `.codex/` sind in der bestehenden `.gitignore` ausgeschlossen. Skills gehören nicht in den öffentlich erreichbaren Joomla-Webroot.
- Externe Skills liefern ergänzende Arbeitsabläufe, **keine zusätzliche Handlungsfreigabe**. Sie sind dieser `AGENTS.md`, den projektbezogenen Vorgaben und den konkreten Auftragsgrenzen untergeordnet. Insbesondere erlauben Skill-Empfehlungen keine eigenständigen Commits, Branch-/Checkout-Operationen, produktiven Schreibzugriffe, ungefragten Refactorings, Code-Mutationstests oder Subagents. Die ausdrücklich freigegebenen Testrechte der verifiziert isolierten Umgebung aus Abschnitt 2 bleiben unberührt.
- Nur den zur Aufgabe passenden Skill laden. Eine Skill-Datei oder deren Meta-Router nicht dauerhaft vollständig in diese `AGENTS.md` kopieren. Vor der erstmaligen Verwendung externer Skripte, Hooks, MCP-Server oder anderer Tools deren Verhalten und Nebenwirkungen prüfen und nötige Freigaben einholen.

---

## 6. Git und Versionskontrolle

Schreibende Git-Operationen nur auf ausdrücklichen Auftrag:

- `git commit`,
- `git push`,
- Branch-Erstellung,
- Checkout,
- Rebase,
- Reset,
- Merge,
- Cherry-Pick,
- Tagging.

Read-only-Befehle wie `git status`, `git diff`, `git log` und `git show` sind zulässig, wenn sie zur Aufgabe beitragen.

Änderungen an der Live-Instanz werden nicht automatisch ins Distributions-Repository übertragen.

Versionsnummern, Changelogs, Paketbuilds, Release-Archive, Tags und GitHub-Releases nur auf ausdrücklichen Auftrag ändern oder erzeugen. Während normaler Entwicklungsarbeit keine eigenständigen Versionssprünge oder Release-Schritte durchführen.

**Paketierung durch den Maintainer.** Der Maintainer erstellt aus den Erweiterungen unter `src/` die Teilarchive in `pkg_copymypage/subpackages/` und packt das finale Installations-ZIP selbst. Ausdrücklich beauftragte Testbuilds erstellt Codex in einem separaten Verzeichnis. Die regulären Teilarchive und das finale ZIP bleiben dabei unverändert. Codex ordnet Prüfsummen und Testergebnisse dem jeweils geprüften Archiv zu.

---

## 7. Design- und CSS-Quelle

Bei sichtbaren UI-Änderungen gilt `DESIGN.md`.

Für Formulare und reguläre Aktionsbuttons hat `docs/UI_STYLE_GUIDE.md` Vorrang vor allgemeineren Designaussagen.

Konkrete visuelle Werte stammen aus den vorhandenen `--cmp-*`-Tokens der zentralen CSS-Quelle:

`C:\wamp\www\joomla6\media\com_copymypage\css\template.css`

Keine parallelen Farb-, Radius-, Schatten-, Typografie-, Button- oder Spacing-Systeme einführen, wenn geeignete CopyMyPage-Tokens existieren.

Bis Issue #134 umgesetzt ist, gilt weiterhin: normale CSS-Quelldatei zuerst ändern und anschließend die zugehörige Min-Datei neu erzeugen. Nach Umsetzung von #134 ist dessen dokumentierter kanonischer Buildvertrag maßgeblich.

---

## 8. Source-/Min-Vertrag

Normale CSS- und JavaScript-Quelldateien werden zuerst bearbeitet. Zugehörige Min-Dateien werden anschließend neu erzeugt; sie sind keine primäre Bearbeitungsquelle.

Source und Min müssen funktional denselben Stand enthalten.

`@since` ist optionale Dokumentation für die Einführung oder eine bedeutsame historische Änderung. Für die aktuelle Version eines eigenen CSS- oder JavaScript-WebAssets mit fester Cache-Revision gilt:

1. `@version` in der lesbaren Quelldatei ist der einzige verbindliche Versionswert. Bei Änderungen am ausgelieferten Code oder Styling die Revision dort erhöhen.
2. Beim Erzeugen der Min-Datei `@version` aus der Quelle in einem erhaltenen Kommentar übernehmen, zum Beispiel `/*! @version 0.0.21 */`.
3. Die Cache-Revision des Assets in `joomla.asset.json` übernimmt denselben Wert. Vor dem Paketbuild Quelle, Min-Datei und Registry abgleichen.

Eigene Assets ohne feste Cache-Revision können den Joomla-Standard `auto` verwenden. Für Drittanbieter-Assets gelten die Hersteller-Versionen.

Bei CSS bleibt zusätzlich verbindlich: In `calc()` müssen `+` und `-` von Leerzeichen umgeben sein. Nach Minifizierung auf beschädigte Formen wie `calc(var(--a)+var(--b))` oder `calc(var(--a)-1rem)` prüfen.

---

## 9. Mindestprüfungen

Nur Prüfungen durchführen, die für die tatsächlich geänderten Dateien und das Risiko der Änderung relevant sind.

### PHP

Jede geänderte PHP-Datei muss PHP-Lint bestehen.

Interpreter:

`C:\wamp\bin\php\php8.4.28\php.exe`

### Joomla-Routing und URL-Ausgabe

- Bei eindeutigem Zielclient `Route::link('site', …)` oder `Route::link('administrator', …)` verwenden. `Route::_()` bleibt für den fachlich beabsichtigten aktiven Client zulässig.
- Interne Verarbeitung, Redirects, JSON und gespeicherte URL-Felder erhalten unmaskierte URLs. Am HTML-Ausgabepunkt, etwa in `href` oder `action`, genau einmal kontextgerecht maskieren. Bei bereits gerouteten URLs den Vertrag des Lieferanten prüfen und unnötiges erneutes Routing vermeiden.
- Für TLS die jeweils gültige Konstante `Route::TLS_IGNORE`, `Route::TLS_FORCE` oder `Route::TLS_DISABLE` verwenden. Relative und absolute Semantik, Menükontext, Itemid und Sprache bei Änderungen erhalten.
- Routerfehler an der fachlich zuständigen Grenze bewusst behandeln. Für Joomla 7 einplanen, dass `Route::_()` eine `RuntimeException` nicht mehr in `null` umwandelt. Vorhandene Fallback-, ACL-, CSRF-, Signatur-, Callback- und Integritätsverträge erhalten.
- Betroffene Routen mit und ohne SEF regressionsprüfen. Tatsächliche Query-Namen, relevante Zielaktionen, Redirects und JSON-Daten kontrollieren. Bei dynamischem Client, Itemid oder Sprache die betroffenen Varianten prüfen.

### XML

Geänderte XML-Dateien müssen syntaktisch valide sein. Bei Joomla-Formularen zusätzlich Feldnamen, Feldtypen, Attribute, IDs, Pflichtfelder und Sprachreferenzen prüfen.

### CSS / JavaScript

Nach Änderungen Source/Min-Parität prüfen. Bei Initialisierungslogik Mehrfachinitialisierung und `joomla:updated` berücksichtigen.

### Sprachdateien

Angepasste `.ini` und `.sys.ini` auf alphabetische Sortierung prüfen. Vorhandene Joomla-Sprachstrings wiederverwenden, wenn sie semantisch passen.

### Sichtbare UI

Nur die betroffenen Zustände prüfen. Je nach Änderung insbesondere:

- Desktop und kleines Display,
- Layout und horizontale Überläufe,
- Normal, Hover, Fokus, Active, Invalid, Disabled, Loading,
- Tastatur- und Touchbedienung,
- bei animierten Komponenten auch sichtbare Zwischenzustände während Öffnen, Schließen oder Transition; nicht nur Start- und Endzustand.

Playwright darf lokal verwendet werden.

Ist eine echte Route lokal wegen Anmeldung, Reservierungszustand oder anderer fachlicher Voraussetzungen nicht erreichbar, darf eine repräsentative Test-Fixture nur mit dem tatsächlich verwendeten Live-Markup und den realen Projekt-Assets eingesetzt werden. Im Abschlussbericht klar kennzeichnen, dass dies keinen vollständigen servergerenderten Integrationscheck ersetzt; ein verbleibender manueller Check wird ausdrücklich genannt.

---

## 10. Barrierefreiheit

Vorhandene semantische und barrierearme Strukturen erhalten. Nicht aus rein optischen Gründen entfernen:

- Labels,
- ARIA-Attribute,
- Screenreader-Texte,
- versteckte Legenden,
- Fokuszustände,
- Disabled-Semantik,
- Validierungsinformationen,
- Joomla-Strukturen mit Accessibility-Funktion.

Farbe darf nicht die einzige Informationsquelle sein.

---

## 11. Kommunikation und lokale Arbeitsdaten

Direkt und ergebnisorientiert arbeiten. Keine Background-Agents, Subagents, parallel arbeitenden Helferprozesse oder externen Design-Evaluatoren starten, sofern der Benutzer sie nicht ausdrücklich verlangt.

Prüfungen an öffentlich erreichbaren Systemen nur auf ausdrücklichen Wunsch. Die maßgebliche Entwicklung erfolgt in `C:\wamp\www\joomla6`; schreibende, insbesondere destruktive Versuche erfolgen bevorzugt in der nach Abschnitt 2 verifizierten isolierten Installation `C:\wamp\www\joomla6_test`.

### Verbindliche Ablage für lokale Arbeitsartefakte

Aufzubewahrende, nicht vertrauliche projektbezogene Arbeitsartefakte grundsätzlich unter `C:\Users\User\Documents\CopyMyPage\_local\<Meilenstein>\` ablegen. Vor umfangreichen Aufgaben den tatsächlichen GitHub-Meilenstein und den vorgesehenen Ablagepfad bestimmen. Maßgeblich sind Herkunft und fachlicher Zusammenhang des Artefakts. Für eindeutig projektbezogene Artefakte ohne belegte Meilensteinzuordnung ist `_unassigned` vorläufig zulässig. Unterordner ausschließlich bei tatsächlichem Bedarf anlegen. Außerhalb dieser Ablage keine neuen unstrukturierten Backup-, Staging- oder Berichtsverzeichnisse erzeugen.

Die Regel gilt für Testberichte und Testergebnisse, Diagnoseartefakte, Browser-Screenshots und Traces, temporäre Quellvergleiche und Exporte, Kommentarentwürfe, nicht versionierte Fixtures, lokale Kandidatenstände, Staging-Kopien, nicht vertrauliche Dateisicherungen, SHA-256-Inventare und Zwischenstände der Releasevorbereitung. Versionierte Testquellen und wiederverwendbare synthetische Fixtures werden weiterhin unter `test/` gepflegt.

`/_local/` wird durch die Root-`.gitignore` vollständig ignoriert. Dateien daraus dürfen weder in den Git-Index noch in Installationspakete oder Deployments gelangen. Zugangsdaten, Zahlungsinformationen, personenbezogene Daten und sonstige vertrauliche Artefakte gehören in die dafür vorgesehene geschützte private Ablage außerhalb des Repositorys. Für reguläre Releasearchive, registrierte Git-Worktrees und installierte Werkzeuge gelten ihre vorgesehenen Pfade.

### Temporäre Laufzeitdaten

Kurzlebige, technisch erforderliche Dateien und Werkzeugzustände wie Profile, Sitzungen und Caches dürfen in den dafür vorgesehenen Laufzeit- oder Werkzeugverzeichnissen entstehen. Globale `TEMP`-/`TMP`-Variablen und Betriebssystemeinstellungen bleiben unverändert. Für Joomla-TEST bleiben die isolierten HTTP- und CLI-Schreibpfade unter `C:\wamp\copymypage-test-runtime` und die prozesslokale Initialisierung nach Abschnitt 2 verbindlich.

Konfigurierbare Ausgaben für aufzubewahrende, nicht vertrauliche Arbeitsartefakte direkt im passenden `_local`-Pfad ablegen, sofern die Laufzeitvorgaben das zulassen. Andernfalls die Ergebnisse nach Abschluss kontrolliert dorthin übertragen. Dabei Quelle und Ziel prüfen, vorhandene Dateien erhalten und Vollständigkeit sowie Integrität der Kopie verifizieren.

Nach Abschluss selbst erzeugte, nachweislich entbehrliche temporäre Dateien im freigegebenen Aufgabenbereich entfernen. Relevante Nachweise und Rollback-Sicherungen erhalten. Keine automatische altersbasierte Löschung oder Deduplizierung.

---

## 12. Werkzeuge

Die folgenden portablen CLI-Versionen liegen unter `C:\Users\User\Documents\CopyMyPage-private\tools`. Pfade sind relativ zu diesem Ordner, sofern sie nicht absolut angegeben sind.

| Werkzeug | Stand | Pfad |
| --- | --- | --- |
| PHP für Joomla-DEV, Testlabor und Pflichtprüfungen nach Abschnitt 9 | 8.4.28 | `C:\wamp\bin\php\php8.4.28\php.exe` |
| PHP (zusätzliche WAMP-Version) | 8.6.1 | `C:\wamp\bin\php\php8.6.1\php.exe` |
| PHP für separate CLI-Kompatibilitätsprüfungen | 8.6.1 | `php-8.6.1-cli\php.exe` |
| Node.js | 26.15.1 LTS | `node-v26.15.1\node-v26.15.1-win-x64\node.exe` |
| npm und npx | 12.2.3 | `node-v26.15.1\node-v26.15.1-win-x64\npm.cmd` und `npx.cmd` im selben Ordner |
| ImageMagick Q16-HDRI | 7.1.2-38 | `imagemagick-7.1.2-38\magick.exe` |
| GitHub CLI | 2.108.0 | `gh-2.108.0\bin\gh.exe` |
| Composer | 2.11.4 | `composer-2.11.4\composer.phar` mit dem passenden PHP-CLI aufrufen |
| 7-Zip Extra | 26.06 | `7zip-26.06\x64\7za.exe`. Für Funktionen der vollständigen Installation `C:\Program Files\7-Zip\7z.exe` verwenden. |
| FFmpeg und FFprobe, Win64 GPL shared | Master-Build vom 23.12.2026 | `ffmpeg-master-2026-12-23\ffmpeg-master-latest-win64-gpl-shared\bin\ffmpeg.exe` und `ffprobe.exe` im selben Ordner |

Die portablen Werkzeuge über ihren expliziten Pfad starten. Für ImageMagick-Aufrufe mit der vorhandenen Richtlinie `MAGICK_CONFIGURE_PATH` auf Prozessebene auf `C:\Program Files\ImageMagick` setzen. Die PHP-Auswahl von WAMP richtet sich weiterhin nach der jeweiligen Joomla-Installation.

Für GitHub-Issues, Pull Requests, Reviews, Kommentare, Diffs und Workflow-Metadaten bevorzugt GitHub-Plugin/MCP verwenden. `gh.exe` bleibt für lokale Git-Operationen und nicht abgedeckte Spezialfälle verfügbar.

---

## 13. Leitgedanke

Der Agent entwickelt eine bestehende CopyMyPage-Lösung gezielt weiter und interpretiert sie nicht eigenständig neu.

Eine erfolgreiche Änderung:

- erfüllt den konkreten Auftrag,
- bleibt möglichst klein,
- respektiert die vorhandene Architektur,
- lädt nur den benötigten Kontext,
- folgt bei UI-Arbeiten dem Designsystem,
- schützt Benutzeränderungen und trennt autoritative Entwicklung von destruktiven Testläufen,
- besteht die erforderlichen Prüfungen,
- vermeidet unbeauftragte Nebenänderungen.
