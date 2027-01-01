# ABH Solutions 1.0 – Kundenabnahme
Stand: 31.12.2026 · geschützte Testwebsite · ABH Core 0.9.18.4

## Rundgang für die Kundenabnahme
Testwebsite: https://abhsolutions.mast-ueberrascht.de/

- [ ] Startseite: Orientierung, Angebote, NUTZI und Navigation ausprobieren.
- [ ] Fahrzeuglösungen/Fahrzeugfinder: Fahrzeug auswählen, Details und Verfügbarkeit prüfen.
- [ ] Sales Wizard: Bedarf eines Kunden eingeben, Rückfragen und Plausibilitätshinweise prüfen. Keine echten personenbezogenen Daten verwenden.
- [ ] Sales Cockpit: Beratung fortsetzen, passende Fahrzeuge prüfen und PDF herunterladen.
- [ ] Systempartner Center: Redaktionelle Inhalte und Herstellerfreigaben abstimmen.
- [ ] NUTZI: Fachfragen zu Fahrzeug, Aufbau und Ausstattung stellen; Quellen, Einschränkungen und Rückfragen bewerten.
- [ ] Profitraining: Termine, Jahresarchiv, Lernmodule und Selbsttests prüfen.
- [ ] Aktuelles: Nachrichten und Quellen redaktionell beurteilen.
- [ ] Kontakt, Anmeldung, Impressum und Datenschutz prüfen. Keine echten Anfragen an Hersteller während der Abnahme senden.

## Vor der Live-Schaltung noch verbindlich prüfen
- [x] Desktop und tatsächliche 390-/768-Pixel-Chrome-Renderings (Startseite und sieben Kernseiten; Navigation, Fahrzeugvergleich, NUTZI-Dialog und Formularpflichtfelder geprüft). Keine physische iOS-/Android-Prüfung; mobiler Fahrzeug-PDF-Download am 01.01.2027 erfolgreich wiederholt. Wizard und Cockpit melden Download gestartet, unabhängiger Dateinachweis offen.
- [x] SMTP-Grundtest: tatsächlichen Eingang der genehmigten Testmail an die Agentur bestätigt (31.12.2026).
- [x] ABH-Serienversand: 11/11 Mail-Aufrufe akzeptiert und nach manueller Novamira-Freigabe vom SMTP-Zähler als versendet erfasst; Postfacheingang der Testmails durch Martin bestätigt, keine unabhängige Einzelzählung. Fahrzeugfinder/NUTZI native Vorlagen, fünf Profitraining-Mails mit bereinigten Testdatensätzen, zwei Partnerportal-Muster; keine echten Partner-Geschäftsprozesse ausgelöst. Details: [Versandabnahme](../release-notes/1.0-final-email-acceptance.md).
- [ ] Fahrzeugverfügbarkeit, Herstellerdaten und Systempartner-Produkte redaktionell freigeben. Systempartner- und Produktentwürfe bleiben unveröffentlicht.
- [ ] NUTZI-Wissensquellen, Hersteller-Crawl-Rechte und offene FAQ-Entwürfe prüfen; keine ungeprüften Inhalte freischalten.
- [ ] Nächstes Profitraining mit verbindlichem Termin und Anmeldung veröffentlichen; Jahresrückblicke und Medienrechte abstimmen.
- [ ] Rechtstexte, Betreiberangaben, Datenschutz/Cookies/Einwilligungen sowie Bildrechte vom Verantwortlichen freigeben.
- [x] Vollständige aktuelle UpdraftPlus-Sicherung der Testdomain, 31.12.2026 07:20 CET, Dropbox-Upload fehlerfrei bestätigt (vor SMTP-Neukonfiguration; aktuelle Sicherung vor Migration erstellen).
- [x] Isolierte Entpackprüfung der Core- und NUTZI-Installationsarchive (01.01.2027); kein vollständiger Datenbank-/Medien-Restore. [PDF- und Restore-Protokoll](../release-notes/1.0-final-pdf-restore-check.md).
- [ ] Vor Live-Migration eine separate Sicherung der Hauptdomain (hier unverändert gelassen) und Rücksicherung auf isolierter Umgebung nachweisen. Plugin-ZIP allein ist keine Datensicherung.
- [ ] Migrationsfenster, DNS/SSL, E-Mail und Rückfallplan schriftlich abstimmen; separate Go-Live-Freigabe einholen.
- [ ] Erst nach Go-Live-Freigabe: Datenbank, Medien, Plugins, Themes und URLs mit serialisierungssicherem Verfahren migrieren; Links, Login, Permalinks, Cache, Formularversand, PDF und NUTZI erneut prüfen.
- [ ] Testdomain weiterhin passwortgeschützt und noindex halten; Suchmaschinenfreigabe nur auf der freigegebenen Hauptdomain.

## Freigabe
- Kundenabnahme Design/Funktionen: ____________________
- Redaktionelle Freigabe: ____________________
- Technische Freigabe einschließlich Mail und Geräteprüfung: ____________________
- Separater Go-Live-Termin und Freigabe: ____________________

Die Hauptdomain wurde nicht bearbeitet. Dieses Dokument ist eine Abnahmecheckliste, keine bereits erteilte Freigabe.
