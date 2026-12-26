# CopyMyPage – Tests und synthetische Fixtures

Diese versionierte Ablage enthält Regressionstests und synthetische Eingabedaten außerhalb der installierbaren Erweiterungen. Die Tests werden unter ihren fachlichen Pfaden gepflegt; Meilensteinindizes verknüpfen sie mit den jeweiligen Aufgaben und Abnahmen.

## Einstieg nach Aufgabe

- [Meilenstein CopyMyPage dev0.0.33](milestones/dev0.0.33.md) · Veranstaltungsmailing #207 mit Joomla-Aufgabe, CodeMirror, Empfängerauswahl, simuliertem Testversand, MIME- und Browserprüfung sowie der privaten Freigabe mit synthetischem Webcron-Ziel.
- [Meilenstein CopyMyPage dev0.0.32](milestones/dev0.0.32.md): DPCalendar 11.1.0, Paket- und Upgrade-Abnahme, native Profile, Mail/PDF und Migration.
- [Meilenstein CopyMyPage dev0.0.28](milestones/dev0.0.28.md): Checkout, native Buchungsbereinigung, Sitzplatzfreigabe und Warenkorbuhr.
- [PHP-Serverzeit](com_copymypage/ticket-cart-server-time.php) und [JavaScript-Warenkorbuhr](com_copymypage/ticket-cart-clock.test.cjs): Ablaufzeit und Zeitzonen ohne MySQL.
- [Callback-Bootstrap](com_copymypage/booking-callback-bootstrap.php): Joomla-/DPCalendar-Einstieg mit SQLite im Arbeitsspeicher.
- [Native Cleanup-Integration](com_copymypage/native-dpcalendar-cleanup-mysql.php): echter nativer Task-/Modellablauf mit synthetischen Tabellen und simuliertem Provider-HTTP.
- [Action-Log-Prüfbeleg, Issue #192](com_copymypage/action-log-provider-check.php): JSON-Datentypen, verlustfreie Rekonstruktion und echte Joomla-Ausgabe ohne Datenbankzugriff.
- [Webcron- und Integrationsverträge](#webcron-updatekandidat): Teilbetrieb, unbekannte Profile, Pending, native Updates und Monitoring.
- [Sitzplan-Fixtures](fixtures/seat-layouts/): Testpläne für gezielte lokale Importversuche; keine automatische Installation oder Datenbankbefüllung.

## Quellen und Voraussetzungen

Die hier abgelegten Tests laden CopyMyPage-PHP-Klassen, Formulare und JavaScript-Dateien aus dem benachbarten `src/`. Die autoritative Joomla-Entwicklungsinstallation bleibt maßgeblich für den Produktivcode; vor einer Übernahme von Ergebnissen muss deren Stand mit dem geprüften Repositorystand verglichen werden.

Ausnahmen für die gezielte Prüfung von Issue #192: `action-log-provider-check.php` liest und lädt standardmäßig die autoritative `ReservationCleanupService.php` aus `joomla6`; `--candidate=...` wählt eine andere geprüfte Datei. Der Test führt deren tatsächlichen Audit-Payload-Block mit synthetischen Werten aus und verwendet den Joomla-Helper aus `joomla6_test` (änderbar mit `--joomla-root`). Nur die Sprachplugin-Ermittlung wird im datenbankfreien Test ausgelassen. Die vollständige native Integration prüft denselben Helper einschließlich Sprachplugin-Ermittlung gegen synthetische Tabellen.

`native-dpcalendar-cleanup-mysql.php --cleanup-candidate=...` lädt ausdrücklich diese installierte Cleanup-Klasse aus `joomla6` oder `joomla6_test`. Der ausgegebene Klassenpfad und SHA-256 belegen die Kandidatenwahl. Alle anderen CopyMyPage-Klassen bleiben aus `src/`; `--source-root` wählt weiterhin ausschließlich die nativen Plugins. Es findet kein Quellcode-Sync statt.

Benötigt werden je nach Suite PHP 8.4 mit SQLite beziehungsweise MySQL-Erweiterungen, Node.js sowie installierte Joomla-/DPCalendar-Abhängigkeiten. Referenzumgebung ist Joomla 6.2.0 mit DPCalendar 10.12.4.

`booking-callback-bootstrap.php` und `native-reservation-mysql.php` lesen die Joomla-/DPCalendar-Abhängigkeiten standardmäßig aus `C:/wamp/www/joomla6`. Dafür lässt sich `CMP_TEST_JOOMLA_ROOT` auf einen anderen installierten Bibliotheksstand setzen. Der Bootstrap lädt mit der zusätzlichen Option `--installed-candidate` auch die CopyMyPage-Dateien aus diesem Baum. Bei den übrigen Aufrufen dieser beiden Tests stammt CopyMyPage aus `src/`.

Die MySQL-Suiten sind projektspezifisch an `C:/wamp/www/joomla6_test`, das getrennte Schema `joomla_db_test` und dessen beschränkten lokalen DB-Benutzer gebunden. `native-dpcalendar-cleanup-mysql.php` lädt Joomla-/DPCalendar-Komponentenklassen aus der Testinstallation; die originalen Task-/PayPal-Plugins kommen standardmäßig aus `joomla6` und können mit `--source-root` zwischen den beiden vorgesehenen Installationen gewählt werden. Diese Pfadwahl betrifft die nativen Plugins, während CopyMyPage aus `src/` geladen wird.

Eine frische Repositorykopie allein enthält die Joomla-/DPCalendar-Laufzeitbibliotheken nicht. Bei fehlenden Abhängigkeiten zuerst die dokumentierte lokale Umgebung bereitstellen; keine produktiven Konfigurationsdateien oder Zugangsdaten in `test/` ablegen.

## Ausführung aus dem Repository-Hauptverzeichnis

### PHP-CLI-Profil initialisieren

Vor PHP-Regressionstests eine separate PowerShell-Testsitzung mit dem lokalen TEST-Profil starten. Die Initialisierung gilt auch für PHP-Kindprozesse und für ein aus der Testshell gestartetes `php -S`.

```powershell
$cmpRuntime = 'C:\wamp\copymypage-test-runtime'
$cmpTestPhp = 'C:\wamp\bin\php\php8.4.28\php.exe'
$env:PHP_INI_SCAN_DIR = "$cmpRuntime\cli\ini"
$env:TEMP = "$cmpRuntime\cli\tmp"
$env:TMP = $env:TEMP
$env:TMPDIR = $env:TEMP
& $cmpTestPhp --ini
```

Die Ausgabe muss `99-test-runtime.ini` als zusätzlich geladene Datei zeigen. PHP-Kindprozesse mit `-n` übernehmen die Temp-Umgebung auch ohne INI. Explizite `-d`-Overrides der jeweiligen Fixture und `stderr`-Umleitungen bleiben auf ihre verifiziert isolierten Ziele beschränkt. Vor schreibenden Tests gelten die Laufzeitmessungen und Freigaben aus [AGENTS.md, Abschnitt 2](../AGENTS.md#2-entwicklungsumgebung-und-pfade). Alle folgenden Aufrufe laufen in dieser Testsitzung. Nach den Tests die Sitzung schließen.

Offline-JavaScript-Test mit kontrollierter Uhr und simuliertem DOM:

```powershell
& 'C:\Program Files\nodejs\node.exe' --test test/com_copymypage/ticket-cart-clock.test.cjs
```

PHP-Tests ohne persistente Joomla-Datenbank:

```powershell
$cmpTestDisabledIo = 'curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail'

& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/ticket-cart-server-time.php
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/booking-callback-bootstrap.php
```

Erwartung: Exitcode `0`, bestandene Assertions beziehungsweise `PASS`-Ausgaben und keine ausgehenden Provider-/Mailaufrufe. Der Callback-Test ersetzt Buchungsmodell und SQL-Locks durch Fixtures; er qualifiziert keine MySQL-Sperren.

Gezielte, datenbankfreie Action-Log-Regression mit dem installierten Kandidaten:

```powershell
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/action-log-provider-check.php
```

Erwartung: elf bestandene Fälle für strukturierte, skalare, fehlende und `null`-Prüfbelege, verlustfreies Dekodieren, beide Joomla-Ausgabemodi, Sonderzeichen und Fehler bei ungültigem UTF-8. Dieser Test allein prüft keine Transaktionen oder vollständigen Dashboard-Routen.

Die folgenden Befehle sind **schreibende Integrationsläufe**. Vor ihrer Ausführung sind ein entsprechender Testauftrag und eine frisch geprüfte Isolation nach `AGENTS.md`, Abschnitt 2, erforderlich. Die Suiten erzeugen und entfernen zufällig präfixierte synthetische Tabellen. `native-reservation-mysql.php` startet außerdem eigene PHP-Testworker; das muss vom Testauftrag umfasst sein.

```powershell
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/reservation-cleanup-mysql.php
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/native-reservation-mysql.php
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" test/com_copymypage/native-dpcalendar-cleanup-mysql.php --driver=mysqli
```

Für den nativen Cleanup-Treiber ist auch `--driver=mysql` für PDO MySQL vorgesehen. `--checkout-only` begrenzt den Lauf auf die Checkout-/Scheduler-Matrix. [native-checkout-scheduler-matrix.php](com_copymypage/native-checkout-scheduler-matrix.php) wird durch diesen Treiber eingebunden und ist kein eigenständig startbarer Test.

Für die vollständige Issue-#192-Regression den korrigierten Kandidaten ausdrücklich auswählen; die Suite prüft die tatsächlich gespeicherten Action-Logs und einen echten Audit-Serialisierungsfehler mit vollständigem Rollback. Der ungültige UTF-8-Wert wird nur in einer temporären synthetischen Tabelle erzeugt. Beide Treiber nacheinander prüfen:

```powershell
$cmpCleanupCandidate = 'C:/wamp/www/joomla6/components/com_copymypage/src/Service/ReservationCleanupService.php'
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" -d session.save_path=C:/wamp/www/joomla6_test/tmp test/com_copymypage/native-dpcalendar-cleanup-mysql.php --driver=mysqli "--cleanup-candidate=$cmpCleanupCandidate"
& $cmpTestPhp -d xdebug.mode=off -d zend.exception_ignore_args=1 -d allow_url_fopen=0 -d "disable_functions=$cmpTestDisabledIo" -d session.save_path=C:/wamp/www/joomla6_test/tmp test/com_copymypage/native-dpcalendar-cleanup-mysql.php --driver=mysql "--cleanup-candidate=$cmpCleanupCandidate"
```

### Requalifizierung für Joomla 6.2.0 und 6.2.1

Mit `--runner=tools/hetzner-webcron/scheduler-central.php --runner-expect=qualified` prüft die Matrix das vollständige Profil des aktuellen Runners und die Ablehnung eines fehlenden Quellbaums. Bei einem archivierten Runner bleibt `--runner-expect=archive-rejection` der Standard. Dafür muss dessen erwarteter Quellstand vom verwendeten Kandidaten abweichen.

`--core-root` wählt die Joomla-/DPCalendar-Dateien und den installierten, requalifizierten Zahlungsvertrag. Zulässig ist `joomla6_test` oder ein vorbereiteter Quellbaum unter dessen `tmp/`. Die Datenbankkonfiguration kommt in beiden Fällen aus `joomla6_test/configuration.php`. `--source-root` wählt die nativen Plugins und `--cleanup-candidate` den installierten #192-Kandidaten. Die übrigen CopyMyPage-Klassen kommen aus `src/`.

```powershell
$cmpTestRoot = 'C:/wamp/www/joomla6_test'
$cmpTestConfig = @(
    '-d', 'xdebug.mode=off', '-d', 'zend.exception_ignore_args=1', '-d', 'allow_url_fopen=0',
    '-d', "disable_functions=$cmpTestDisabledIo",
    '-d', "session.save_path=$cmpTestRoot/tmp", '-d', "sys_temp_dir=$cmpTestRoot/tmp"
)
$cmpNativeArgs = @(
    'test/com_copymypage/native-dpcalendar-cleanup-mysql.php',
    "--core-root=$cmpTestRoot", "--source-root=$cmpTestRoot",
    "--cleanup-candidate=$cmpTestRoot/components/com_copymypage/src/Service/ReservationCleanupService.php",
    '--runner=tools/hetzner-webcron/scheduler-central.php', '--runner-expect=qualified'
)
& $cmpTestPhp @cmpTestConfig @cmpNativeArgs --driver=mysqli
& $cmpTestPhp @cmpTestConfig @cmpNativeArgs --driver=mysql
& $cmpTestPhp @cmpTestConfig @cmpNativeArgs --driver=mysqli --suite=payment-mail
& $cmpTestPhp @cmpTestConfig @cmpNativeArgs --driver=mysqli --suite=free-checkout
& $cmpTestPhp @cmpTestConfig @cmpNativeArgs --driver=mysqli --suite=seat-release
```

Für die Vergleichsläufe `--core-root` auf den vorbereiteten 6.2.0-Quellbaum setzen. Die Zahlungs- und Checkout-Fixtures lassen sich auch mit PDO MySQL ausführen. Optional prüft `--seat-task-plugin` eine per SHA-256 zugelassene ältere Task-Revision.

| Suite | Erwarteter Befund |
| --- | --- |
| `payment-mail` | Eigener Capture, Wiederholung ohne zweite Buchung oder Mail, Mail nach Commit sowie kostenlose Bestätigung und Mailunterdrückung. |
| `free-checkout` | Echter Checkout-Einstieg verarbeitet synthetischen Cart und native Tickets. Der simulierte SMTP-Empfänger sieht den Commit. |
| `seat-release` | Regulärer nativer Task gibt nur den abgelaufenen Bestand frei, schützt laufende und gebuchte Plätze und bleibt bei Wiederholung konsistent. |

MySQL- und Joomla-Pfade sind echt. Der Provider- und SMTP-Transport ist simuliert. Der separat dokumentierte [Webcron-Profiltest](../tools/hetzner-webcron/README.md#wiederverwendbare-tests) benötigt keine Datenbank.

## Webcron-Updatekandidat

Die [Architekturdokumentation](../tools/hetzner-webcron/ARCHITECTURE.md) beschreibt den isolierten Kandidaten und seine Betriebsgrenzen. Die folgenden Befehle setzen den Kandidaten in `joomla6_test` und die vorbereiteten Quellbäume `core-6.2.0`, `core-6.2.1` und `core-6.2.2` mit DPCalendar 10.12.4 und den Kandidatendateien voraus. Im regulären Testroot ist DPCalendar 11.0.0 installiert.

```powershell
$cmpPhp = 'C:/wamp/bin/php/php8.4.28/php.exe'
$cmpLab = 'C:/wamp/www/joomla6_test'
$cmpWork = "$cmpLab/tmp/cmp-update-robust"
$cmpRunner = "$cmpWork/webcron/scheduler-central.php"
$cmpIo = @(
    '-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0',
    '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail',
    '-d',"session.save_path=$cmpLab/tmp",'-d',"sys_temp_dir=$cmpLab/tmp"
)
$cmpProfiles = @(
    "--runner=$cmpRunner","--joomla-620=$cmpWork/core-6.2.0",
    "--joomla-621=$cmpWork/core-6.2.1","--joomla-622=$cmpWork/core-6.2.2","--dpcalendar-1100=$cmpLab"
)
& $cmpPhp @cmpIo test/com_copymypage/webcron-integration-contracts.php @cmpProfiles

$cmpNative = @('test/com_copymypage/native-dpcalendar-cleanup-mysql.php','--installed-candidate')
foreach ($cmpVersion in '6.2.0','6.2.1','6.2.2') {
    foreach ($cmpDriver in 'mysqli','mysql') {
        & $cmpPhp @cmpIo @cmpNative "--core-root=$cmpWork/core-$cmpVersion" "--runner=$cmpRunner" --runner-expect=qualified "--driver=$cmpDriver"
        if ($LASTEXITCODE -ne 0) { throw 'Native Regression fehlgeschlagen' }
    }
}
& $cmpPhp @cmpIo @cmpNative "--core-root=$cmpLab" --suite=vendor-block
& $cmpPhp @cmpIo @cmpNative "--core-root=$cmpLab" --suite=seat-release
```

Die gehärtete Vertragsmatrix benötigt die vollständige Generation 2. Sie prüft jede obligatorische Kataloggruppe und jeden Pflichtpfad, unvollständige Deployments, Laufzeitbestätigung und Pending-Evidenz. Für die isolierte Paketstrukturprüfung zusätzlich ausführen.

```powershell
& $cmpPhp @cmpIo test/com_copymypage/webcron-packaging.php "--site=$cmpWork/core-6.2.2" "--private=$cmpWork/webcron"
```

Die Paketprüfung erstellt vier kurzlebige Test-ZIPs für die Manifestzuordnungen und vergleicht die Kandidatenbytes. Sie prüft den Paketinhalt für die betroffenen Pfade und löscht die Test-ZIPs. Die Testmatrix und die Paketprüfung führen keine DB- oder Netzoperationen aus. Sie arbeitet bei Fehlerproben mit temporären Kopien der tatsächlichen Quellen. Die native Matrix lädt mit `--installed-candidate` auch den CopyMyPage-Anwendungs- und Systemplugin-Code aus dem ausgewählten Baum. Sie schreibt nur in zufällig präfixierte synthetische Tabellen in der isolierten Testdatenbank. `--suite=vendor-block` prüft auf installiertem DPCalendar 11 die Ablehnung von nativer Löschung und Callback ohne Datenänderung sowie den inaktiven PayPal-Provider. `--suite=free-checkout` und `--suite=payment-mail` prüfen getrennt die kostenlose Bestellung und den eigenen Capture-/Mailpfad. `--suite=seat-release` führt den realen Sitzplatz-Task aus.

Ergänzende Provider-Installer-Probe je DB-Treiber. Der 10.12.4-Stand muss unter der CMP-Wartungsmarke vor der Aktivierung qualifizieren. Der 11.0.0-Stand muss die drei Installationspfade ohne Schema- oder Datenänderungen ablehnen. Der Treiber nutzt Installations-Postflight und die echte additive Zahlungs-SQL mit synthetischen Tabellen.

```powershell
foreach ($cmpDriver in 'mysqli','mysql') {
    & $cmpPhp @cmpIo @cmpNative "--core-root=$cmpWork/core-6.2.2" "--driver=$cmpDriver" --suite=provider-install
    & $cmpPhp @cmpIo @cmpNative "--core-root=$cmpLab" "--driver=$cmpDriver" --suite=provider-install
}
```

Für reale Updates arbeitet [joomla-core-update-fixture.php](com_copymypage/joomla-core-update-fixture.php) auf einer frisch in `$cmpWork/core-upgrade` oder `core-upgrade-phase2-<8 Hexzeichen>` aufgebauten synthetischen Site. Sie braucht einen neu erzeugten Präfix `cmpup` plus acht Hexzeichen und abschließenden Unterstrich, die getrennte Testdatenbank, deaktiviertes Joomla-Mail und lokale Temp-/Log-/Sessionpfade. Keine realen Buchungs- oder Nutzerbestände kopieren. Für den Aufruf `session.save_path` auf `$cmpWork/core-upgrade/tmp` setzen. Den qualifizierten CopyMyPage-Quellstand in diesen Baum übernehmen. Für jedes verifizierte Joomla-Updatepaket `--phase=extract --package=… --sha256=…`, danach `--phase=finalise` und `--phase=inspect` ausführen. Die Extraktion und SQL-Finalisierung nutzen native Joomla-Methoden. Für DPCalendar-ZIPs `--phase=install-extension --package=… --sha256=…` und danach `--phase=inspect` ausführen. `--site` und `--runner` sind in allen Phasen Pflicht. Bei fehlgeschlagener Installation den Testzustand inklusive Wartungsmarker bis zur Diagnose erhalten.

Für die Generation-2-Messung wurden die vorhandenen Betriebs- und Wrapper-Tests als temporäre Kopien unter `$cmpWork/phase2-operations` ausgeführt. Die PHP-Kopie nutzt die ursprüngliche `cron-config.json.example` aus `tools/hetzner-webcron/` und prüft Integritätsmanifest und 16 Pflichtgruppen anstelle des früheren Minimal-Katalogs. Die Shell-Kopie antwortet im PHP-Double auf `config-shell-v2`. Das Wrapper-Skript selbst kommt unverändert aus dem Kandidatenverzeichnis.

```powershell
$env:CMP_WEBCRON_TEST_DIR = "$cmpWork/webcron"
$env:TMPDIR = '/c/wamp/copymypage-test-runtime/cli/tmp'
& $cmpPhp @cmpIo "$cmpWork/phase2-operations/operations-test.php"
& 'C:/Program Files/Git/bin/bash.exe' "$cmpWork/phase2-operations/wrapper-test.sh"
```

Bei kompatiblen Ständen wird `healthy` erwartet. Eine offene Joomla-Installation wird als `maintenance` mit abweichender registrierter Version sichtbar. Der Major-Update-Gegenlauf kann erwartetes `degraded` liefern. Die erwarteten Zulassungen sind pro Routine zu prüfen. Dieses Verfahren aktualisiert keine freigegebenen Profile. Der Linux-Test benötigt echtes Linux und verwendet bei gesetztem `CMP_WEBCRON_TEST_DIR` den angegebenen Kandidaten. Der Bash-Wrapper-Test mit Doubles prüft Argumente, Exitcodes und Protokollierung.

## Native Kompatibilität für Issue #195

Für die Durchläufe gilt die oben beschriebene CLI-Initialisierung. Die ursprüngliche Matrix verwendete Joomla 6.2.2 und DPCalendar 11.0.0 im regulären Testroot. Der aktuelle Testroot enthält DPCalendar 11.1.0. Für die Vergleichsversionen separate verifizierte Quellbäume unter TEST-`tmp/` verwenden. Alle Bäume benötigen denselben isolierten CopyMyPage-Kandidaten und die zur jeweiligen DPCalendar-Version gehörenden originalen Task- und PayPal-Plugins. Für dev0.0.32 gilt zusätzlich die folgende Dreiversionenmatrix.

```powershell
$cmpPhp = 'C:/wamp/bin/php/php8.4.28/php.exe'
$cmpLab = 'C:/wamp/www/joomla6_test'
$cmpRuntime = 'C:/wamp/copymypage-test-runtime'
$env:PHP_INI_SCAN_DIR = "$cmpRuntime/cli/ini"
$env:TEMP = "$cmpRuntime/cli/tmp"
$env:TMP = $env:TEMP
$env:TMPDIR = $env:TEMP
$cmpWork = "$cmpLab/tmp/<verifizierte-10.12.4-Quellbäume>"
$cmpTen = @('6.2.0','6.2.1','6.2.2' | ForEach-Object { "$cmpWork/core-$_" })
$cmpIo = @(
    '-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0',
    '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,socket_sendto,mail'
)
$cmpNative = @('test/com_copymypage/native-dpcalendar-cleanup-mysql.php','--installed-candidate')
foreach ($cmpSource in @($cmpLab) + $cmpTen) {
    $cmpPeer = if ($cmpSource -eq $cmpLab) { $cmpTen[-1] } else { $cmpLab }
    foreach ($cmpDriver in 'mysqli','mysql') {
        $cmpArgs = @("--core-root=$cmpSource","--driver=$cmpDriver")
        & $cmpPhp @cmpIo @cmpNative @cmpArgs --suite=task-approval
        if ($LASTEXITCODE -ne 0) { throw "Task-Freigabe fehlgeschlagen: $cmpSource ($cmpDriver)" }
        foreach ($cmpSuite in '--suite=free-checkout','--suite=native-paid-checkout','--suite=seat-release','--suite=compatibility-rejection') {
            $cmpFocused = @('--simulate-task-approval',$cmpSuite)
            if ($cmpSuite -eq '--suite=compatibility-rejection') { $cmpFocused += "--comparison-root=$cmpPeer" }
            & $cmpPhp @cmpIo @cmpNative @cmpArgs @cmpFocused
            if ($LASTEXITCODE -ne 0) { throw "Native Regression fehlgeschlagen: $cmpSuite ($cmpSource, $cmpDriver)" }
        }
        & $cmpPhp @cmpIo @cmpNative @cmpArgs --simulate-task-approval
        if ($LASTEXITCODE -ne 0) { throw "Native Löschmatrix fehlgeschlagen: $cmpSource ($cmpDriver)" }
    }
}
```

Der Treiber gibt Klassenpfade und SHA-256 der geladenen Kandidaten- und Herstellerdateien aus. `--simulate-task-approval` legt die Freigabe der synthetischen Task-Definition ausschließlich unter dem privaten CLI-Temporärpfad ab. Die Suite `task-approval` prüft ohne automatische Freigabe den fehlenden, falschen und nach Definitionsänderung veralteten Freigabewert. Die Sitzfreigabe-Fixture prüft Pfad und separat dokumentierten SHA-256 des #194-Taskplugins. Die vollständige Matrix enthält die Checkout-Matrix mit unabhängigen PayPal-Sollwerten und den Zulassungsprüfungen des nativen Webcrons. Der Generationsheader gehört zum älteren privaten Runner, dessen Tests ausdrücklich über `--runner` gewählt werden.

Die Prüfungen verwenden zufällig präfixierte Tabellen in der isolierten Testdatenbank und simulierte PayPal- und SMTP-Grenzen. Die HTTP-Browserabnahme erfolgt separat. Die CLI-Matrix benötigt keine aktivierten Zahlungsplugins oder Scheduler-Tasks der Testinstallation.

## DPCalendar 11.1.0 und dev0.0.32

Nach der CLI-Initialisierung und verifizierter TEST-Isolation drei originale Herstellerstände (Joomla 6.2.2, DPCalendar 10.12.4, 11.0.0, 11.1.0) vorbereiten. Jeder Baum enthält die qualifizierten CopyMyPage-Klassen und seine originalen DPCalendar-Plugins. Pfade in den folgenden Befehlen auf die tatsächlich geprüften Bäume setzen. Für die nativen Tests wird ausschließlich die isolierte TEST-Datenbank mit zufälligen synthetischen Tabellen verwendet.

```powershell
$cmpRoots = [ordered]@{
    dp10  = 'C:/wamp/www/joomla6_test/tmp/<10.12.4>'
    dp110 = 'C:/wamp/www/joomla6_test/tmp/<11.0.0>'
    dp111 = 'C:/wamp/www/joomla6_test/tmp/<11.1.0>'
}
$cmpIo = @('-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0',
    '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,socket_sendto,mail')
& $cmpTestPhp @cmpIo test/com_copymypage/native-integration-profile-regression.php `
    "--dp10=$($cmpRoots.dp10)" "--dp110=$($cmpRoots.dp110)" "--dp111=$($cmpRoots.dp111)"
foreach ($cmpSource in $cmpRoots.Keys) {
    $env:CMP_TEST_JOOMLA_ROOT = $cmpRoots[$cmpSource]
    & $cmpTestPhp @cmpIo test/com_copymypage/booking-callback-bootstrap.php --installed-candidate
    foreach ($cmpDriver in 'mysqli','mysql') {
        $cmpArgs = @("--core-root=$($cmpRoots[$cmpSource])","--driver=$cmpDriver",'--installed-candidate','--simulate-task-approval')
        foreach ($cmpPeer in $cmpRoots.Keys | Where-Object { $_ -ne $cmpSource }) {
            & $cmpTestPhp @cmpIo test/com_copymypage/native-dpcalendar-cleanup-mysql.php @cmpArgs `
                --suite=compatibility-rejection "--comparison-root=$($cmpRoots[$cmpPeer])"
        }
        Remove-Item Env:CMP_TEST_MAIL_STYLE -ErrorAction SilentlyContinue
        foreach ($cmpSuite in 'free-checkout','native-paid-checkout') {
            & $cmpTestPhp @cmpIo test/com_copymypage/native-dpcalendar-cleanup-mysql.php @cmpArgs "--suite=$cmpSuite"
        }
        $cmpStyles = if ($cmpSource -eq 'dp111') { 'plaintext','html','both' } else { 'html' }
        foreach ($cmpStyle in $cmpStyles) {
            $env:CMP_TEST_MAIL_STYLE = $cmpStyle
            foreach ($cmpSuite in 'free-checkout','native-paid-checkout') {
                & $cmpTestPhp @cmpIo test/com_copymypage/native-dpcalendar-cleanup-mysql.php @cmpArgs "--suite=$cmpSuite"
            }
        }
        Remove-Item Env:CMP_TEST_MAIL_STYLE -ErrorAction SilentlyContinue
        if ($cmpSource -ne 'dp111') {
            & $cmpTestPhp @cmpIo test/com_copymypage/dpcalendar-mail-migration.php `
                "--driver=$cmpDriver" "--old-root=$($cmpRoots[$cmpSource])" "--target-root=$($cmpRoots.dp111)"
        }
    }
}
Remove-Item Env:CMP_TEST_JOOMLA_ROOT -ErrorAction SilentlyContinue
```

- [`native-integration-profile-regression.php`](com_copymypage/native-integration-profile-regression.php) prüft den vollständigen nativen Quellkatalog der 11.1.0-Integration. Gleichwertige Profil-Tupel werden akzeptiert, unterschiedliche Tupel unter fremder Versionszuordnung abgelehnt. `--previous-catalog=<Pfad>` vergleicht zusätzlich alle früheren Profilgruppen mit der verifizierten vorherigen JSON-Datei. Der Test liest ausschließlich Dateien.
- `compatibility-rejection` verwendet einen tatsächlich unterschiedlichen Hersteller-Quellfingerabdruck für die temporäre Mischprobe. Die Ablehnung unbekannter Quellen, widersprüchlicher DB-Registrierungen und historischer Einstiegspunkte bleibt geprüft.
- `booking-callback-bootstrap.php --installed-candidate` lädt die installierten CopyMyPage-Klassen; ohne Argument bleiben die Repository-Klassen maßgeblich. Die Fixture bildet die Joomla-/DPCalendar-Registrierungen und das Core-Schema in SQLite nach und unterstützt die typisierten Callback-Ereignisse. Erwartet werden 15 Fälle je Herstellerstand.
- `CMP_TEST_MAIL_STYLE` aktiviert in den zwei Checkout-Suiten die echte native Rechnung und fünf Ticket-PDFs. Die Fixture prüft Dateiformat, isolierten Pfad, SHA-256 der sechs MIME-Anhänge, Löschung der temporären PDFs sowie Mailformat und bei bezahlten Buchungen den Kalenderanhang. Ohne diese Variable bleiben die ursprünglichen Gruppenmail- und synthetischen Anhangstests verfügbar. Provider und SMTP sind in beiden Fällen simuliert.
- [`dpcalendar-mail-migration.php`](com_copymypage/dpcalendar-mail-migration.php) führt die unveränderte Hersteller-Update-Methode 11.1.0 mit der alten Manifestversion und sieben synthetischen Mailvorlagen aus. Erwartet werden acht Assertions einschließlich Wiederholung je Treiber und Ausgangsversion. Der Test weist die gezielte Mailmigration nach; die vollständige Joomla-Installation eines Herstellerarchivs bildet eine gesonderte Abnahme.

Jeder Aufruf muss Exitcode 0 und bestandene Assertions melden. Die gemessenen Ergebnisse und Grenzen sind im [Meilenstein dev0.0.32](milestones/dev0.0.32.md) dokumentiert.

## Routing-Regression für Issue #205

[`routing-regression.php`](com_copymypage/routing-regression.php) prüft den AGB-URL-Vertrag der installierten Checkout-Klasse und das gerenderte Warenkorb-Layout. Voraussetzung ist ein nach AGENTS.md verifizierter Joomla-Klon unter `joomla6_test/tmp/` mit eigenen synthetischen Tabellen, installiertem CopyMyPage-Kandidaten und einem veröffentlichten synthetischen AGB-Artikel mit Volltext. Der Test verwendet die genannte Artikel-ID und zwei synthetische Veranstaltungs-IDs. Er öffnet keinen Checkout und benötigt keinen J2Commerce-Shop.

Nach der [PHP-CLI-Initialisierung](#php-cli-profil-initialisieren) aus dem Repository-Hauptverzeichnis ausführen. Pfad und Artikel-ID auf den eigenen synthetischen Klon setzen.

```powershell
$cmpRoutingPhp = 'C:/wamp/bin/php/php8.4.28/php.exe'
$cmpRoutingRoot = 'C:/wamp/www/joomla6_test/tmp/<synthetischer-klon>'
$cmpRoutingArticle = 1
$cmpRoutingOptions = @(
    '-d','xdebug.mode=off','-d','zend.exception_ignore_args=1','-d','allow_url_fopen=0',
    '-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_connect,socket_sendto,mail'
)
foreach ($cmpRoutingMode in 'nonsef','sef') {
    & $cmpRoutingPhp @cmpRoutingOptions test/com_copymypage/routing-regression.php $cmpRoutingRoot $cmpRoutingMode $cmpRoutingArticle
    if ($LASTEXITCODE -ne 0) { throw "Routing-Regression fehlgeschlagen: $cmpRoutingMode" }
}
```

Erwartet werden pro Modus sieben bestandene Assertions. Der Test prüft die Artikeldeduplizierung, Snapshot-Zuordnung, rohe AGB-Route, Zielartikel und die relative oder absolute URL-Form. Ein simulierter Routerfehler belegt, dass das Layout den J2Commerce-Fallback direkt rendert. Die echte Bestellübersicht, #191 mit Source und Min in beiden SEF-Modi, tatsächliche HTTP-Fehlergrenzen und die #195-Checkout-/Zahlungsmatrix bleiben Teil der Integrationsabnahme. [Abnahme dev0.0.31](milestones/dev0.0.31.md)

## Ergebnisse und Pflege

Gemessene Ergebnisse gehören mit Datum, Quellenstand, Treiber, Testdaten und simulierten beziehungsweise echten Schnittstellen in den zugehörigen Meilensteinindex. Ein historisch bestandener Test belegt keine erneute Ausführung nach einer Änderung.

`test/` ist für Git vorgesehen und bleibt außerhalb des Build-Eingangs `src/`. Lokale Konfigurationen sowie erzeugte Dateien unter `test/artifacts/`, `test/coverage/` und `test/results/` bleiben über `.gitignore` ausgeschlossen. Bestehende Tests unter `tools/hetzner-webcron/tests/` bleiben an ihrem bisherigen, separat dokumentierten Platz.
