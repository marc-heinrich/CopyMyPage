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
