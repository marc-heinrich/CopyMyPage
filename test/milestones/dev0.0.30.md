# CopyMyPage dev0.0.30

Stand 13.12.2026. Übergabe an den Maintainer für die manuelle Erstellung des Installationspakets.

## Releaseumfang

- **#195.** Nativer DPCalendar-Vertrag für 10.12.4 und 11.0.0. Die gemeinsame Übernahmeeinheit umfasst die Vertragsprüfung, den Profilkatalog, den Checkout und den Reservierungsdienst. Der kostenpflichtige Ablauf verwendet das originale DPCalendar-PayPal-Plugin. [Issue #195](https://github.com/marc-heinrich/CopyMyPage/issues/195)
- **#191.** Die bereits in 0.0.29 ausgelieferte SVG-Härtung bleibt mit Loader-Revision 0.0.18 enthalten. Der Loader entfernt SVG-Teilbäume aus Antwortfragmenten vor der DOM-Einfügung, einschließlich SVG in verschachtelten Templates. [Issue #191](https://github.com/marc-heinrich/CopyMyPage/issues/191)
- Die 14 regulären Erweiterungsmanifeste und das Paketmanifest sind in DEV und im lokalen Distributionsbaum auf 0.0.30 gesetzt. Die lokale Paketablage ist Git-ignoriert. In DEV bleiben die installierten Joomla-Metadaten bei CopyMyPage 0.0.28. Das CopyMyPage-Schema steht auf 0.0.20. Der DEV-Herstellerstand ist Joomla 6.2.1, Joomla-Schema 6.2.1-2026-11-13, DPCalendar 10.12.4 und PHP 8.4.28.

## Quellen, Sicherung und Prüfungen

Die aktuelle AGENTS.md auf GitHub main (Blob 0cc85504dbcdda4024e54429fe01d424a7c01817) stimmt nach Normalisierung der Zeilenenden mit der lokalen Regeldatei überein. Ausgangspunkt war der saubere lokale Arbeitsbaum auf main bei eac47f1. Die 30 Manifeste wurden zunächst einzeln kopiert und anhand von SHA-256 verifiziert. Die Prüfung nach dem Schreiben bestätigt ausschließlich den Wechsel der jeweiligen XML-Versionsangabe und die XML-Gültigkeit aller 30 Dateien. [Sicherungsinventar mit Pfaden und Prüfsummen](/C:/Users/User/Documents/CopyMyPage-private/backup/dev0.0.30-a23beec5/manifests.csv)

| Rekursiver Abgleich | Vorher | Nachher |
| --- | ---: | ---: |
| IDENTICAL | 871 | 871 |
| DIFFERENT | 0 | 0 |
| DEV_ONLY | 20 | 20 |
| REPO_ONLY | 42 | 42 |
| Gesamt | 933 | 933 |

Der Nachher-Abgleich enthält genau die 15 geänderten Manifestpaare. Gegenüber dem 0.0.29-Inventar kommen acht DEV-only-Dateien hinzu. Sieben sind lokale Testkopien unter components/com_copymypage/tests. Die achte ist eine bytegleiche lokale Kopie der Hero-CSS-Datei unter modules/mod_copymypage_hero/media, zusätzlich zum manifestierten Ziel media/mod_copymypage_hero. Die bisherigen Ausnahmen bestehen aus zwei DEV-Sitzplan-Fixtures, zehn zusätzlichen zentralen DEV-Sprachdateien, 39 lokalen Medienvorlagen und drei historischen privaten Webcron-Programmen auf Repository-Seite. Der Paket-Eingang enthält die lokalen DEV-Kopien nicht. [Vollständiges Dateiinventar vorher](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/dev-repo-before.csv) · [Vollständiges Dateiinventar nachher](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/dev-repo-after.csv)

Der Schutzabgleich bestätigt 129 vorhandene ZIPs, 28 Dateien des historischen Plugins auf beiden Seiten, 3.099 inventarisierte Herstellerdateien und 14 weitere geschützte Pfade, darunter die Integritätskataloge, der historische Zahlungsdienst und die Update-/Changelog-Metadaten. Der alte installationsweite Integritätskatalog fehlt in DEV und Repository bereits am dokumentierten Ausgangsstand. In TEST blieb der vorhandene Katalog bytegleich. [Schutzinventar vorher](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/protected-before.csv) · [Schutzinventar nachher](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/protected-after.csv)

### #195 · Kandidatenintegrität und frühere Regressionen

Jede Datei stimmt in DEV, TEST und Repository mit dem dokumentierten Phase-5-Hash überein. PHP 8.4.28 meldete gültige Syntax für die vier PHP-Dateien in allen drei Bäumen. Der installierte Profilparser las den JSON-Katalog und bestätigte elf Vertragsgruppen mit den jeweils vorgesehenen Herstellertupeln. [15 Datei-/Hash-Prüfungen](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/issue-195-after.csv)

| Datei unter components/com_copymypage/src/Service | Erwarteter Phase-5-SHA-256 |
| --- | --- |
| IntegrationSourceProfiles.php | 19c4f539238e49898823db8d39f448acbf7958bb675d89dd1e208074c8bc4ed0 |
| PaymentIntegrationContract.php | 63f5dbb3f0e999e4488ff3c9e60f6c8d7958cab9202d8284e42bd05cc9f19799 |
| OrderCheckoutService.php | d0416edfba1572cb419a0457ea52948c2ec4f78d1b8ae0509b95319e2d880cb9 |
| NativeReservationService.php | 1c8d4f43b2538f1d80d33624342f5af43790e084497904f2dfe6843d6b24e1b1 |
| integration-profiles.json | f111003f85d4a1e5251444072bad6eff2767d1f7aeeb6bf6876229af580065f6 |

Historisch am 13.12.2026 bestätigt sind je 617 Assertions mit mysqli und PDO MySQL für Joomla 6.2.0, 6.2.1 und 6.2.2 mit DPCalendar 10.12.4 sowie Joomla 6.2.2 mit DPCalendar 11.0.0. Die Matrix nutzte synthetische Daten und simulierte Zahlungs-/Mailgrenzen. Die damalige lokale Browserabnahme nutzte zwei synthetische Veranstaltungen, je fünf Tickets, einen kostenlosen Ablauf und einen 65-EUR-Ablauf mit simuliertem PayPal-Transport. Phase 5 übernahm dieselben fünf Dateien autoritativ in DEV. Diese Ergebnisse sind Vorabnahme und wurden für diese Releasevorbereitung per Dateihash zugeordnet. [Phase 4](dev0.0.29.md#issue-195--lokale-regressionsabnahme-phase-4--13122026) · [Phase 5](dev0.0.29.md#issue-195--autoritative-übernahme-phase-5--13122026)

### WebAssets

307 Komponenten-Mediendateien, einschließlich der Assetregistry, sind bytegleich mit den Einträgen des anhand von dist/update.xml verifizierten veröffentlichten 0.0.29-Archivs. Für alle 29 eigenen Assets mit fester Revision stimmen Source-@version, Min-@version und Registry überein. 58 eigene JavaScript-Dateien wurden syntaktisch geparst. Die JavaScript- und CSS-Source-/Min-Paare wurden mit Terser beziehungsweise clean-css im Speicher verglichen. Die Loader-Min-Datei ließ sich mit Terser 5.51.2 bytegenau reproduzieren. UIkit 3.25.31 wurde einschließlich RTL-CSS und Icons nachvollzogen. Der vollständige Vergleich aller 844 Eingabedateien der 14 Teilarchive mit 0.0.29 ergibt 825 bytegleiche Dateien. Die übrigen 19 sind die 14 Versionsangaben und die fünf qualifizierten #195-Dateien. [Archivvergleich der Teilpaketquellen](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/subpackage-source-vs-0.0.29.csv) · [Archivvergleich der Medien](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/assets-archive-0.0.29.csv) · [Source-/Min-Protokoll](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/asset-parity.json)

### #191 · Fragmentregression

Die historische Browserfixture vom 24.11.2026 prüfte installierte Source und Min unter Chromium, Firefox und WebKit mit synthetischen Fragmenten und ohne Joomla-Datenbank. Sie belegte die Entfernung der SVG-Knoten und den Erhalt von Rechtstexten, HTML-Formatierung, SVG-Bildern über img, UIkit-Icons und Fokus. [Historischer Browsernachweis](https://github.com/marc-heinrich/CopyMyPage/issues/191#issuecomment-7141434165)

**Aktuelle Abnahme am 13.12.2026.** Chromium 148.0.7778.96 mit Playwright 1.60.0 unter Joomla 6.2.2, DPCalendar 11.0.0 und PHP 8.4.28. Der TEST-Zugriff war auf den lokalen VirtualHost beschränkt. DB-Rechte, Pfadauflösung, HTTP-Upload, Dateisession, Temp und Logging sowie die isolierte CLI-Umgebung einschließlich Kindprozess mit -n und stderr wurden erneut geprüft. Die alternativen TEST-Zugänge und die verwalteten Laufzeitpfade waren über HTTP gesperrt.

- Je fünf Prüfungen mit Source und Min bestanden. Die echten TEST-Artikel 1 und 2 lieferten HTTP 200. Der gerenderte Datenschutz-Link in der Registrierung und der ältere Modal-Link des Kontaktmoduls öffneten den Datenschutzartikel. Der AGB-Artikel wurde über die Drawer-/Modal-API mit der echten Artikelroute geladen. Der Bedingungslink der Bestellübersicht ist durch die frühere #195-Browserabnahme belegt und wurde in diesem Lauf ohne aktive Reservierung über die Artikelroute geprüft.
- Die harmlose Fixture verwendete die servergerenderte AGB-Antwort und ergänzte animiertes Inline-SVG im normalen Inhalt sowie in verschachtelten Templates. Beide Varianten ließen auch nach wiederholtem Öffnen keine gelieferten SVG-Teilbäume zurück. HTML im Template, Links, Bilder einschließlich SVG über img, Absätze, Hervorhebungen, Liste und Tabelle, Schließen-Icon und Fokusrückgabe blieben funktionsfähig. Die Joomla-Registry lieferte die tatsächliche Min-Datei unter Revision 0.0.18 aus.
- Der MFA-Link öffnete nach Anmeldung mit einem synthetischen Konto das echte Joomla-Dokument im iframe. Der Warenkorb wurde im selben Authentifizierungskontext über die Drawer-API auf seiner tatsächlichen Route im Dokumenttransport geöffnet.
- Das Kontaktformular lief über einen temporären, lokal beschränkten Joomla-Testeinstieg mit SMTP-Simulation auf Loopback. Es wurde kein Formular abgesendet und es gab keinen SMTP-Verbindungsversuch. Der Einstieg und das Testkonto wurden entfernt. Die Konfigurationsdatei blieb bytegleich. Die beim ersten abgebrochenen Versuch gesetzten TEST-Datenbankoptionen wurden anhand der Vorprüfung und der synthetischen Referenzkonfigurationen wiederhergestellt. Für diese erste Rücksetzung ist kein Bytevergleich verfügbar. Der erfolgreiche Lauf stellte seine zuvor gesicherten Testoptionen exakt wieder her.

[Aktuelles Browserprotokoll](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/fragment-regression.json)

## Paketvertrag und Maintainer-Inventar

Die beiden Paketmanifeste und Installer-Skripte stimmen jeweils mit DEV überein. Die zehn deklarierten Sprachdateien existieren und sind zu den installierten Dateien bytegleich. Das Auslieferungsinventar umfasst genau eine Komponente, ein Site-Template, zehn Site-Module und zwei Plugins. Die vorhandenen 14 Staging-ZIPs enthalten 0.0.29 und dienen ausschließlich als Inventar. [Paketinventar mit Archivpfaden](/C:/Users/User/Documents/CopyMyPage-private/reports/dev0.0.30-a23beec5/package-inventory.csv)

Die linke Spalte ist der Zielname unter subpackages/ im Gesamtpaket. Der jeweilige Ordner im Repository liefert den Inhalt des Teilarchivs. Der Maintainer kann die bereits beim 0.0.29-Archiv verwendete Verzeichnisebene beibehalten.

| Teilarchiv | Typ, ID und Bereich | Manifest im lokalen Repository | Installiertes Manifest relativ zu DEV |
| --- | --- | --- | --- |
| com_copymypage.zip | component · com_copymypage | src/com_copymypage/copymypage.xml | administrator/components/com_copymypage/copymypage.xml |
| tpl_copymypage.zip | template · copymypage · site | src/tpl_copymypage/templateDetails.xml | templates/copymypage/templateDetails.xml |
| mod_copymypage_dev.zip | module · mod_copymypage_dev · site | src/mod_copymypage_dev/mod_copymypage_dev.xml | modules/mod_copymypage_dev/mod_copymypage_dev.xml |
| mod_copymypage_hero.zip | module · mod_copymypage_hero · site | src/mod_copymypage_hero/mod_copymypage_hero.xml | modules/mod_copymypage_hero/mod_copymypage_hero.xml |
| mod_copymypage_gallery.zip | module · mod_copymypage_gallery · site | src/mod_copymypage_gallery/mod_copymypage_gallery.xml | modules/mod_copymypage_gallery/mod_copymypage_gallery.xml |
| mod_copymypage_navbar.zip | module · mod_copymypage_navbar · site | src/mod_copymypage_navbar/mod_copymypage_navbar.xml | modules/mod_copymypage_navbar/mod_copymypage_navbar.xml |
| mod_copymypage_team.zip | module · mod_copymypage_team · site | src/mod_copymypage_team/mod_copymypage_team.xml | modules/mod_copymypage_team/mod_copymypage_team.xml |
| mod_copymypage_tickets.zip | module · mod_copymypage_tickets · site | src/mod_copymypage_tickets/mod_copymypage_tickets.xml | modules/mod_copymypage_tickets/mod_copymypage_tickets.xml |
| mod_copymypage_alert.zip | module · mod_copymypage_alert · site | src/mod_copymypage_alert/mod_copymypage_alert.xml | modules/mod_copymypage_alert/mod_copymypage_alert.xml |
| mod_copymypage_counts.zip | module · mod_copymypage_counts · site | src/mod_copymypage_counts/mod_copymypage_counts.xml | modules/mod_copymypage_counts/mod_copymypage_counts.xml |
| mod_copymypage_contact.zip | module · mod_copymypage_contact · site | src/mod_copymypage_contact/mod_copymypage_contact.xml | modules/mod_copymypage_contact/mod_copymypage_contact.xml |
| mod_copymypage_footer.zip | module · mod_copymypage_footer · site | src/mod_copymypage_footer/mod_copymypage_footer.xml | modules/mod_copymypage_footer/mod_copymypage_footer.xml |
| plg_system_copymypage.zip | plugin · copymypage · system | src/plg_system_copymypage/copymypage.xml | plugins/system/copymypage/copymypage.xml |
| plg_task_copymypage.zip | plugin · copymypage · task | src/plg_task_copymypage/copymypage.xml | plugins/task/copymypage/copymypage.xml |
| Gesamtpaket | package · pkg_copymypage | pkg_copymypage/pkg_copymypage.xml | administrator/manifests/packages/pkg_copymypage.xml |

~~~text
pkg_copymypage/
├── pkg_copymypage.xml
├── script.php
├── language/
│   ├── de-DE/{pkg_copymypage.ini,pkg_copymypage.sys.ini}
│   ├── en-GB/{pkg_copymypage.ini,pkg_copymypage.sys.ini}
│   ├── es-ES/{pkg_copymypage.ini,pkg_copymypage.sys.ini}
│   ├── fr-FR/{pkg_copymypage.ini,pkg_copymypage.sys.ini}
│   └── it-IT/{pkg_copymypage.ini,pkg_copymypage.sys.ini}
└── subpackages/
    ├── com_copymypage.zip
    ├── tpl_copymypage.zip
    ├── mod_copymypage_dev.zip
    ├── mod_copymypage_hero.zip
    ├── mod_copymypage_gallery.zip
    ├── mod_copymypage_navbar.zip
    ├── mod_copymypage_team.zip
    ├── mod_copymypage_tickets.zip
    ├── mod_copymypage_alert.zip
    ├── mod_copymypage_counts.zip
    ├── mod_copymypage_contact.zip
    ├── mod_copymypage_footer.zip
    ├── plg_system_copymypage.zip
    └── plg_task_copymypage.zip
~~~

Das historische CopyMyPage-PayPal-Plugin ist weder deklariert noch im aktuellen Staging gelistet. Der Build-Quellcode filtert es sowohl bei der Erstellung der Teilarchive als auch beim Einsammeln vorhandener ZIPs. Da der Einsammler sonstige Staging-ZIPs übernimmt, ist die obige Liste die Sollmenge für die manuelle Paketierung. Herstellerextensionen, Testquellen, private Betriebsdateien und Diagnoseartefakte sind außerhalb des Paketinputs. Die vorhandenen statischen Herstellerassets gehören weiterhin zur Komponente. [Paketmanifest](/C:/Users/User/Documents/CopyMyPage/pkg_copymypage/pkg_copymypage.xml:18) · [Build-Vertrag](../../tools/build-release.php)

## Changelog-Vorschlag

- **Kompatibilität.** DPCalendar 11.0.0 wird für den nativen Ticket- und Buchungsablauf unterstützt. DPCalendar 10.12.4 bleibt qualifiziert. [#195](https://github.com/marc-heinrich/CopyMyPage/issues/195)
- Die Integration berücksichtigt die versionsabhängigen Zahlungs-, Mail- und Löschverträge. Die Zahlungsabwicklung erfolgt weiterhin über das originale DPCalendar-PayPal-Plugin.
- **Sicherheitsprüfung.** Die bestehende SVG-Härtung für dynamisch geladene Datenschutz- und AGB-Fragmente wurde für den Releasekandidaten überprüft. [#191](https://github.com/marc-heinrich/CopyMyPage/issues/191)

## Vorbereitete Upgrade- und Betriebsabnahme

| Upgrade | Quelle unter dist/ | SHA-256 laut lokalem veröffentlichtem Update-Metadatum | Ausgangsvertrag |
| --- | --- | --- | --- |
| 0.0.28 → 0.0.30 | pkg_copymypage-dev0.0.28.zip | c4a93c5087a52d3b288e07be0fb65969b49e422c4bfd9f90c35a6f4eec211213 | 15 deklarierte Teilarchive, einschließlich des historischen Plugins. Im synthetischen Ausgangsstand das Plugin deaktiviert lassen und seinen Zustand erfassen. |
| 0.0.29 → 0.0.30 | pkg_copymypage-dev0.0.29.zip | ac7856d357b9bc714815471df196875fbb022eb430a68bb447476b1daa6e7228 | 14 deklarierte Teilarchive. Mit einem sauberen 0.0.29-Ausgangsstand ohne Altplugin beginnen. |

1. Erst das fertige Maintainer-Archiv mit festgehaltenem SHA-256 öffnen und die 14 Teilarchive, die zehn Paketsprachen, die 15 Versionsangaben, die fünf #195-Dateihashes und die Loader-Revision kontrollieren. Danach sind beide Upgradepfade freigegebene Kandidaten für Installationsläufe.
2. Zwei getrennte synthetische Joomla-Installationen unter TEST mit getrennten Tabellenbeständen im isolierten TEST-Schema bereitstellen. Beide Übergänge zuerst mit Joomla 6.2.1 und DPCalendar 10.12.4 gegen den DEV-Herstellerstand prüfen. Je Lauf den zugehörigen Ausgangsstand aus der Tabelle im Joomla-Administrator-Kontext installieren und Erweiterungsregistrierung, Schema, Buchungs-/Ticket-/Sitzdaten sowie gegebenenfalls das historische Plugin protokollieren. Für PHP samt Kindprozessen gilt das private PHP-CLI-Profil. Provider und SMTP bleiben simuliert. [CLI-Initialisierung](../README.md#php-cli-profil-initialisieren)
3. In jedem Ausgangsstand ausschließlich das fertige 0.0.30-Paket im Joomla-Administrator-Kontext installieren. Erwartet werden 0.0.30 im Komponenten- und Paketregister und weiterhin Schema 0.0.20. Bestehende Testbuchungen, Ticketbindungen, Inventar und historische Zahlungsdaten müssen erhalten bleiben. Beim Update von 0.0.28 Dateien und Deaktivierung des Altplugins prüfen. Beim Update von 0.0.29 prüfen, dass das Altplugin fehlt.
4. Die vorhandene #195-Matrix für native Vorschau, kostenlosen und kostenpflichtigen Ablauf, Sitzfreigabe, Löschschutz und Mailgrenze mit installierten Kandidatendateien ausführen. Einen Paket- und Funktionscheck auf dem bereits qualifizierten Joomla-6.2.2-/DPCalendar-11.0.0-Stand ergänzen. Die #191-Fragmentregression mit tatsächlich paketierten Assets einschließlich des AGB-Links aus der Bestellübersicht wiederholen. [Befehle für #195](../README.md#native-kompatibilität-für-issue-195)
5. Historischer Nachweis für die Paketgrenze ist die isolierte 0.0.29-Paketprobe vom 04.12.2026 unter Joomla 6.2.1, DPCalendar 10.12.4 und PHP 8.4.0 mit synthetischen Datensätzen. Beide neuen Upgrade-Ergebnisse und die externe Betriebsabnahme mit den tatsächlich vorgesehenen Anforderungen werden nach dem Maintainer-Build separat dokumentiert. [Frühere Paketprobe](dev0.0.29.md#isolierte-paketprobe-vor-freigabe)

## Finale Paket- und Upgradequalifikation am 14.12.2026

**PACKAGE QUALIFICATION FAILED**

Die veröffentlichte `update.xml` kündigt **0.0.30** mit der passenden SHA-256 an. Ihr Downloadlink unter `releases/latest/download` lieferte über HTTP 200 das Archiv **0.0.29**. GitHub meldete `dev0.0.29` als Latest und `dev0.0.30` als Pre-Release. Joomla TEST zeigte das Angebot 0.0.30 im Update-Register an. Die separat aufgerufene Joomla-Prüfroutine `InstallerHelper::isChecksumValid()` bestätigte das getaggte 0.0.30-Archiv mit `HASH_VALIDATED` und wies das vom Feed gelieferte Archiv mit `HASH_NOT_VALIDATED` zurück. Damit griff die vereinbarte Installationssperre. Für die Wiederaufnahme muss die veröffentlichte 0.0.30-Download-URL das verifizierte Archiv liefern. [Update-Feed](https://update.copymypage.de/update.xml) · [GitHub Latest](https://github.com/marc-heinrich/CopyMyPage/releases/latest) · [Pre-Release dev0.0.30](https://github.com/marc-heinrich/CopyMyPage/releases/tag/dev0.0.30)

### Veröffentlichte Archive und Distributionsquellen

| Quelle | Bytes | Gemessener SHA-256 |
| --- | ---: | --- |
| GitHub-Tag dev0.0.30 und lokales Maintainer-Archiv | 26.592.109 | `418304fee2c97bcb46830c630ccd16f5a1482e9194c04ef5835e25f6de2b0f66` |
| Download über den 0.0.30-Feedlink und GitHub-Tag dev0.0.29 | 26.589.975 | `ac7856d357b9bc714815471df196875fbb022eb430a68bb447476b1daa6e7228` |
| GitHub-Tag dev0.0.28 | 26.588.625 | `c4a93c5087a52d3b288e07be0fb65969b49e422c4bfd9f90c35a6f4eec211213` |

- **69 von 70 Paket- und Feedprüfungen bestanden.** Die drei getaggten Originalarchive stimmen jeweils mit der GitHub-Asset-Prüfsumme, dem jeweiligen Sollwert der veröffentlichten `update.xml` und den lokalen Archiven unter `dist/` überein. Alle drei bestanden den ZIP-Integritätstest mit 7-Zip 26.06. Die veröffentlichten historischen Paketmanifeste enthalten 15 Teile einschließlich des Altplugins für 0.0.28 und 14 Teile ohne Altplugin für 0.0.29. [Archivprüfungen](../../_local/dev0.0.30/release/paketqualifikation/package-checks.json) · [ZIP-Integrität](../../_local/dev0.0.30/release/paketqualifikation/zip-integrity.txt) · [GitHub-Metadaten](../../_local/dev0.0.30/release/paketqualifikation/github-release-metadata.json)
- Das getaggte 0.0.30-Archiv enthält 14 reguläre Teilarchive, 15 Manifeste auf 0.0.30, zehn deklarierte Paketsprachen und den Installer `script.php`. 844 Dateien in den Teilarchiven und zwölf Paketdateien sind bytegleich mit den freigegebenen Distributionsquellen. Alle fünf #195-Dateien treffen die oben aufgeführten Phase-5-Hashes. Loader-Source, Min-Datei und Joomla-Assetregistry weisen Revision 0.0.18 aus. Die Prüfungen der Pfade und des Sollinventars ergaben null unerwartete, doppelte oder unsichere Pfade und null Treffer für ausgeschlossene Testquellen, lokale Arbeitsartefakte oder das historische PayPal-Teilarchiv. [Dateiinventar mit SHA-256](../../_local/dev0.0.30/release/paketqualifikation/package-inventory.csv)
- Das Paketmanifest bindet den Changelog über `changelogurl` ein. Die externe XML-Datei enthält 0.0.30 und ist bytegleich mit `dist/pkg_copymypage.xml`. SHA-256 `00ed5b4e0c4f452cb7447dd74a3c6270e2d226dbd9a73a58840a0b2a9`. Die veröffentlichte `update.xml` ist bytegleich mit `dist/update.xml`. SHA-256 `c3814e174feea2493cbd10fa44b712389f00c1101ea785907414eabe2c3b7608`. [Veröffentlichter Changelog](https://update.copymypage.de/changelogs/pkg_copymypage.xml) · [Joomla-Prüfsummenergebnis](../../_local/dev0.0.30/release/paketqualifikation/joomla-checksum.json)

### Isolationsprüfung und Ausgangsstand in TEST

Die aktuelle `AGENTS.md` auf GitHub main und die lokale Fassung stimmen im Git-Blob `4f51ab025e266fa687c3fccc047572a873247851` überein. Die Pfadprüfung in `joomla6_test` und im privaten Testlaufzeitbaum ergab null Reparse Points. 24 lokale HTTP-Zugriffsprüfungen bestanden. Der TEST-VirtualHost lieferte die statische Kontrollseite, während Standardhost, alternative Hosts, lokale IP-Zugriffe und Verwaltungs- und Laufzeitpfade die geprüften Zugriffe sperrten. Unter PHP 8.4.28 wurden tatsächlicher HTTP-Upload, temporäre Datei, Dateisession und Logmarke in den privaten HTTP-Pfaden gemessen. Die CLI-Messung mit PHP 8.4.28 bestätigte `99-test-runtime.ini`, Tempdatei, Logging und den isolierten Temp-Fallback eines `-n`-Kindprozesses samt separatem `stderr`. [HTTP-Messung](../../_local/dev0.0.30/release/paketqualifikation/http-isolation.json) · [CLI-Messung](../../_local/dev0.0.30/release/paketqualifikation/cli-isolation.json)

Die lesende DB-Prüfung mit MySQL 9.1.0 bestätigte auf `localhost` das eigenständige Schema `joomla_db_test` und ausschließlich lokale, auf dieses Schema begrenzte Rechte ohne `GRANT OPTION`. Der bestehende TEST-Stand meldete Joomla 6.2.2, DPCalendar 11.0.0, CopyMyPage-Paket und -Komponente 0.0.29 sowie CopyMyPage-Schema 0.0.20. Das historische PayPal-Plugin 0.0.28 und das native PayPal-Plugin waren deaktiviert. Die Prüfung erfasste den nach dem früheren Browserabbruch vorhandenen Zustand. Mail, FTP, Proxy, Scheduler-Auslöser und alle erfassten Scheduler-Tasks waren deaktiviert. Joomla benutzte die Datenbanksession. Die erfassten Werte und die SHA-256 der TEST-Konfiguration waren vor und nach den Laufzeitproben identisch. [TEST-Ausgangsstand](../../_local/dev0.0.30/release/paketqualifikation/test-state-before.json) · [TEST-Abschlussstand](../../_local/dev0.0.30/release/paketqualifikation/test-state-after.json)

### Ausstehende Installations- und Funktionsabnahme

| Beauftragter Lauf | Ergebnis am 14.12.2026 |
| --- | --- |
| Joomla 6.2.1 / DPCalendar 10.12.4, 0.0.28 → 0.0.30 | Durch Feedabweichung vor dem synthetischen Aufbau und der Installation gestoppt |
| Joomla 6.2.1 / DPCalendar 10.12.4, 0.0.29 → 0.0.30 ohne und mit deaktiviertem Altplugin | Durch Feedabweichung vor dem synthetischen Aufbau und der Installation gestoppt |
| Joomla 6.2.2 / DPCalendar 11.0.0, Paket- und Funktionslauf | Durch Feedabweichung vor der Installation gestoppt |
| #195-Matrix mit installiertem Paket und #191 über den tatsächlichen AGB-Link | 0 neue Funktionsassertionen. Die Checkout-, Provider-, Lösch-, Sitzfreigabe- und Mail-/ICS-Matrix sowie der Browserlauf einschließlich Wiederaufruf nach Redirect-Timeout stehen aus. |

Der Stopp erfolgte vor Joomla-Installationen und Datenänderungen. Damit bleiben auch Erweiterungsregistrierung, Schema, Bestandserhalt, Altplugin- und Konfigurationsvergleich **nach einem Upgrade** offen. Der synthetische HTTP-Upload, das temporäre PHP-Probeprogramm, die Dateisession, die Tempdateien und die separaten `stderr`-Dateien wurden entfernt. Die Messprotokolle, Prüflingskopien sowie die Logmarken in den vorgesehenen Laufzeitlogs bleiben als Nachweise erhalten. Der bestehende TEST-Kandidat und DEV wurden für Versions- und Schutzabgleiche ausschließlich gelesen. Die gemessenen Nachweise liegen unter [`_local/dev0.0.30/release/paketqualifikation/`](../../_local/dev0.0.30/release/paketqualifikation/).

### Nachprüfung des GitHub-Downloadpfads am 14.12.2026 um 19:21 Uhr MEZ

**Feedprüfung bestanden.** Nach der Änderung der GitHub-Release-Einstellung meldet GitHub `dev0.0.30` als Latest und `prerelease=false`. Der Link der erneut abgerufenen `update.xml` unter `releases/latest/download` liefert mit HTTP 200 nun 26.592.109 Bytes. Die gemessene SHA-256 `418304fee2c97bcb46830c630ccd16f5a1482e9194c04ef5835e25f6de2b0f66` stimmt mit dem Feed, der GitHub-Asset-Prüfsumme, dem getaggten Download und dem Maintainer-Archiv überein. Damit ist der zuvor gemessene Feedfehler behoben. Die Upgrade- und Funktionsläufe stehen weiterhin aus. [Messprotokoll der Nachprüfung](../../_local/dev0.0.30/release/paketqualifikation/github-pfad-nachpruefung-33a8a328/result.json)

## Fortsetzung mit dem versionsgebundenen Pre-Release-Feed am 14.12.2026

**PACKAGE QUALIFICATION FAILED.** Der korrigierte Feed und die Upgradepfade bestehen. Der AGB-Link aus der aktiven Bestellübersicht lädt bei deaktiviertem Joomla-SEF den vorgesehenen Artikel nicht.

GitHub meldete `dev0.0.30` als Pre-Release. Der Link aus der erneut abgerufenen `update.xml` enthielt den Tag `dev0.0.30` und lieferte HTTP 200 und 26.592.109 Bytes. Die gemessene SHA-256 `418304fee2c97bcb46830c630ccd16f5a1482e9194c04ef5835e25f6de2b0f66` stimmte mit Feed, GitHub-Asset, Maintainer-Archiv und dem bereits inventarisierten Original überein. Joomla bewertete den über den korrigierten Feed geladenen Prüfling mit `HASH_VALIDATED`. Die 69 zuvor erfolgreichen Paket- und Metadatenprüfungen gelten für diese identischen Bytes fort. [Feed-Nachprüfung](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/feed-verification.json) · [Joomla-Prüfsumme](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/joomla-checksum.json)

Die lokale `AGENTS.md` stimmte erneut mit GitHub main (Blob `4f51ab025e266fa687c3fccc047572a873247851`) überein. Die erneute Isolationsprüfung bestätigte 24 HTTP-Zugriffsprüfungen, die wirksamen Schreibpfade für HTTP und CLI samt `-n`-Kindprozess und das lokale TEST-Schema `joomla_db_test` auf MySQL 9.1.0 mit beschränkten Rechten. Apache und CLI verwendeten PHP 8.4.28. Der nach dem früheren Browserabbruch vorhandene TEST-Zustand wurde vorab erfasst. Jeder Installationslauf erhielt einen eigenen Dateibaum unter TEST-`tmp/` und einen eigenen synthetischen Tabellenbestand im TEST-Schema. Die Joomla- und DPCalendar-Dateibäume stammten aus den vorhandenen qualifizierten TEST-Quellen. Der Joomla-Installer registrierte CopyMyPage aus den publizierten Originalarchiven. [TEST-Ausgangsstand](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/test-state-before.json) · [HTTP-Messung](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/http-isolation.json) · [CLI-Messung](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/cli-isolation.json)

### Installierte Pakete und Bestandserhalt

| Isolierter Aufbau | Tatsächlicher Installationsablauf | Historisches PayPal-Plugin nach 0.0.30 |
| --- | --- | --- |
| Joomla 6.2.1 / DPCalendar 10.12.4 | 0.0.28 → 0.0.30 | Registriert und deaktiviert, 14 Dateien bytegleich |
| Joomla 6.2.1 / DPCalendar 10.12.4 | 0.0.29 → 0.0.30 | Im Ausgangs- und Zielstand abwesend |
| Joomla 6.2.1 / DPCalendar 10.12.4 | 0.0.28 → 0.0.29 → 0.0.30 | Seit 0.0.28 vorhanden, vor und nach dem Zielupgrade deaktiviert, 14 Dateien bytegleich |
| Joomla 6.2.2 / DPCalendar 11.0.0 | Neuinstallation 0.0.30 | Abwesend |

Die Installationen liefen mit `Installer::install()` und die Versionsübergänge mit `Installer::update()` im Joomla-Administrator-Kontext aus dem geprüften lokalen Archiv. Das umging die unveränderte Uploadgrenze für den Administrator-Formularupload von 2 MiB. Es wurden 15 reguläre Registrierungen auf 0.0.30, 14 Zuordnungen zum Paket und CopyMyPage-Schema 0.0.20 pro Aufbau gemessen. Registrierungs-IDs, Altplugin-Status und -Daten, Buchung, je fünf Tickets und Sitzplatzbindungen, Cart, Inventar, synthetischer Zahlungsversuch und Mail-Outbox-Eintrag blieben je Upgrade erhalten. Die erfassten Joomla- und Erweiterungsoptionen waren vor und nach den Upgrades identisch. [Installations- und Bestandsprüfungen](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/installed-verification.json)

Die Dateiprüfung verglich 840 installierte Ziele pro Joomla-6.2.1-Aufbau und 856 unter Joomla 6.2.2 / DPCalendar 11.0.0 byteweise mit dem Archiv. Die 6.2.1-Aufbauten hatten die Joomla-Sprache en-GB. Joomla kopiert die 16 zentralen Paket- und Template-Sprachdateien für de-DE, es-ES, fr-FR und it-IT erst bei vorhandenen Ziel-Sprachverzeichnissen. Unter Joomla 6.2.2 / DPCalendar 11.0.0 lagen alle fünf Zielsprachen vor und alle 856 Ziele stimmten. Die ursprüngliche Archivprüfung umfasst die zehn deklarierten Paketsprachdateien unabhängig davon. [Installiertes Dateiinventar und Sprachabgleich](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/installed-verification.json)

### Browserregression für #191 und Wiederholung des kostenlosen Checkouts

Chromium 148.0.7778.96 lief auf dem über Loopback bereitgestellten synthetischen Aufbau mit Joomla 6.2.2, DPCalendar 11.0.0 und den vom Installer kopierten CopyMyPage-Dateien. Die JS-Tests öffneten den tatsächlich gerenderten AGB-Link aus einer aktiven Bestellübersicht. Der synthetische Joomla-Artikel enthielt gewöhnliches HTML, einen Link sowie harmlose Inline-SVGs einschließlich verschachtelter Templates. Der Loopback-Server lief im privaten PHP-CLI-Profil. Der Browser war auf den lokalen Ursprung beschränkt. Zahlungs- und Mailtransporte blieben gesperrt.

- **Ohne SEF wie im regulären TEST fehlgeschlagen.** Sechs von sieben Assertions bestanden. Der ausgelieferte AGB-Link erzeugt Query-Parameternamen wie `amp;view` und `amp;id`. `OrderCheckoutService` übernimmt die von `Route::_()` für HTML maskierte URL, und das Bestellübersichts-Template maskiert sie erneut für `href`. Joomla antwortete nach dem Klick mit HTTP 200, lieferte aber den AGB-Artikel nicht. Die DOM-URL und die tatsächlich angefragte Fragment-URL mit `tmpl=component` sind im Protokoll erfasst. Der Fehler ist mit der installierten Min-Datei reproduziert. [Browsernachweis ohne SEF](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/browser-1797274562836.json)
- **Mit SEF wie in DEV 35 von 35 Assertions bestanden.** Der AGB-Link öffnete den echten Joomla-Artikel. Sowohl die installierte Min-Datei als auch die separat über HTTP geprüfte Paket-Source unter Revision 0.0.18 entfernten die gelieferten SVG-Teilbäume vor der DOM-Einfügung. HTML, Links, Template-Text und die Rückgabe des Fokus blieben erhalten. Der Browser zeigte die native PayPal-Option und 65,00 EUR im bezahlpflichtigen Ablauf sowie 0,00 EUR ohne Provider im kostenlosen Ablauf. [Browsernachweis mit SEF](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/browser-1797274612606.json)
- **Kostenloser Checkout mit unterbrochener Navigation.** Der erste echte HTTP-POST antwortete mit 303. Die Probe unterließ zunächst das Folgen der Weiterleitung und wiederholte den identischen POST. Die Datenbank zeigte vor und nach der Wiederholung dieselbe aktive 0-EUR-Buchung, fünf Tickets und fünf Sitzplatzbindungen sowie denselben konvertierten Cart. Die Abschlussroute lieferte HTTP 200 und zeigte „Booking completed“. [Checkout- und Wiederholungsnachweis](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/browser-1797274612606.json)

### Native #195-Regressionsmatrix mit installierten Paketdateien

| Joomla / DPCalendar | Synthetische Aufbauten | Volläufe mit je 617 Assertions | Alle Assertions einschließlich gezielter Läufe |
| --- | ---: | ---: | ---: |
| 6.2.0 / 10.12.4 | 1 | 2 | 1.418 |
| 6.2.1 / 10.12.4 | 3 | 6 | 4.254 |
| 6.2.2 / 10.12.4 | 1 | 2 | 1.418 |
| 6.2.2 / 11.0.0 | 1 | 2 | 1.420 |
| Gesamt | 6 | 12 | **8.510** |

Alle 72 Läufe mit mysqli und PDO MySQL bestanden. Davon entfallen 7.404 Assertion-Ausführungen auf die zwölf Volläufe. Die Zählung umfasst Wiederholungen derselben Szenarien auf verschiedenen Aufbauten und Treibern. Die beiden ergänzenden DPCalendar-10.12.4-Aufbauten mit Joomla 6.2.0 und 6.2.2 erhielten ebenfalls das Originalpaket 0.0.30 über den Joomla-Installer. Damit bestanden insgesamt 101 Prüfungen des installierten Zustands. Die CLI-Matrix protokollierte die Pfade und SHA-256 der tatsächlich geladenen installierten CopyMyPage- und Herstellerdateien. [Installationsprüfungen der ergänzenden Aufbauten](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/installed-verification-additional.json) · [Native Matrix der Hauptaufbauten](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/native-matrix.json) · [Ergänzende native Matrix](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/native-matrix-additional.json)

Geprüft wurden kostenlose und kostenpflichtige Buchungen, nativer PayPal-Start, Rückkehr, Abbruch und Wiederholungen mit simuliertem Provider-HTTP, Sitzplatzbindung und Inventar, native Buchungs- und Ticketlöschung samt Bestandsschutz, konkurrierende Datenbankzugriffe, Audit-Rollback, unabhängige Sitzfreigabe, Scheduler-Zulassung und Mail nach Commit einschließlich ICS am simulierten SMTP-Transport. Die Freigaben gelten für diese lokalen, synthetischen Testaufbauten. Hetzner, tatsächliche Providertransaktionen und echte Mailzustellung bleiben außerhalb dieser Abnahme.

### Rücksetzung und Nachweise

Alle sechs synthetischen Dateibäume und 636 zugehörigen Tabellen wurden entfernt. Die Loopback-Browserinstanz wurde beendet. Die temporären Browser- und separaten `stderr`-Dateien wurden entfernt. Das Abschlussprotokoll des bestehenden TEST stimmt mit dem Ausgangsprotokoll überein, einschließlich Konfigurations-SHA-256, CopyMyPage 0.0.29, Schema 0.0.20 und deaktiviertem Altplugin. Die fünf vorhandenen #195-Dateien in DEV und im regulären TEST stimmen weiterhin mit den Phase-5-Hashes überein. Prüfarchive, Vorher-/Nachher-Protokolle, Prüfsummen und Browserbelege sind in der vereinbarten lokalen Nachweisablage erhalten. [Zusammenfassung](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/qualification-summary.json) · [Datenbank-Rücksetzung](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/cleanup-database.json) · [TEST-Abschlussstand](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/test-state-after.json) · [Geschützte Kandidatenprüfsummen](../../_local/dev0.0.30/release/paketqualifikation/fortsetzung/protected-candidate-hashes.json)
