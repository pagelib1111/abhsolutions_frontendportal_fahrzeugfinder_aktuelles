# ABH Solutions Plattform

WordPress plugin for the ABH Solutions vehicle finder, manufacturer news and partner portal.

Current package version: **0.9.8-alpha.3** (development preview).

## Current scope

- Shared manufacturer profiles, partner assignments, central moderation and email routing.
- Public vehicle finder, featured vehicle cards, manufacturer news and vehicle inquiry form.
- Partner onboarding with manufacturer selection, email verification and central account approval. Multiple users can belong to the same manufacturer; partner users work entirely in the front end.
- Four-step wizard for vehicles and news with contextual help, grouped technical fields, media management, detailed preview, browser-local text drafts, editable text suggestions and drag-and-drop upload.
- Company dashboard with published entries, items awaiting review, requested corrections, review activity and quick vehicle availability changes that go through central approval.
- Receipt, approval, correction and rejection emails. Approval notices link to the published entry.
- Event cards show date and location and label past events.
- Central editorial dashboard with pending approvals, published vehicles/news, manufacturer and partner overview, manufacturer filters, submitter attribution and central correction of pending and published entries.
- Dedicated ABH editorial-manager role with access to approvals and partner-account decisions without granting general WordPress administration.
- Manufacturer profiles, inquiry routing addresses and specialties can be corrected from the editorial area.
- Public vehicle detail pages include technical facts, availability, price-on-request messaging and a direct inquiry form. News detail pages show manufacturer and event details.
- Finder supports keyword search, existing vehicle filters and sorting; news supports manufacturer, topic and event-period filters. Vehicle cards use clearer calls to action and polished German labels.
- One centrally approved vehicle can be highlighted as “Angebot des Monats”; the label expires automatically at month end, and no public price is shown.
- Central edits are logged with editor and timestamp. New listings retain their submitting partner as author after approval.
- Vehicle inquiries go to the email address stored in the relevant manufacturer profile. An optional copy can go to ABH.
- Prices are never displayed; vehicle listings use “Preis auf Anfrage”.
- Seed records for the six manufacturers are added on activation. Contact email addresses must be entered by ABH.

## Installation

1. Upload the `abh-solutions-platform` folder to `wp-content/plugins/` or upload the ZIP in WordPress.
2. Activate **ABH Solutions Plattform**.
3. In **Einstellungen → ABH Solutions**, set the central moderation email. The central review team can use the **ABH Redaktion** menu; assign the **ABH Redaktion** role to designated reviewers.
4. Edit each profile under **Aufbauhersteller** and add its inquiry email.
5. The plugin creates a published **Herstellerportal** page with login and partner registration. After email confirmation, ABH reviews each account under **ABH Redaktion → Partnerzugänge**. Only approved accounts can use the wizard. Existing installations are checked on the next admin visit too.
6. Add the public finder, featured vehicles, monthly offer and news shortcodes to the desired Flatsome UX Builder pages.

## Shortcodes

- `[abh_fahrzeugfinder]` — filterable vehicle listing.
- `[abh_fahrzeugkarten limit="6" featured="1"]` — up to six featured vehicles.
- `[abh_angebot_des_monats]` — centrally selected monthly offer; automatically expires at month end.
- `[abh_aktuelles limit="6"]` — latest manufacturer updates.
- `[abh_partnerportal]` — login, partner registration and protected submission portal.
- `[abh_fahrzeuganfrage]` — inquiry form for a vehicle detail page; also accepts `vehicle_id="123"`.

## Operational notes

- Unsubmitted drafts are stored in the partner’s current browser and device. Submitted content and its review history are stored in WordPress.
- Confirm the site’s privacy policy URL and configure reliable transactional email delivery before opening registrations.
- Manufacturer inquiry email addresses and final vehicle taxonomy values still need to be supplied.
- The public detail layouts use the active theme’s single template and append ABH details and the inquiry form to the content area.


## 0.5.0
Central monthly offer under ABH Fahrzeuge → Angebot des Monats (administrators) or ABH Redaktion (reviewers). `[abh_monatsangebot]` renders the responsive banner; existing `[abh_angebot_des_monats]` remains a card view. Central configuration supersedes legacy checkboxes after first save. Dates use WordPress local time; cache must expire or be purged on changes. The last 50 saved configurations are listed. NUTZI context provided locally.

## 0.6.0
- `[abh_fahrzeugfinder mode="home" limit="3"]`: compact homepage, four dependent filters, featured ordering and full-view link. Optional `link="/fahrzeugloesungen/"` points to a page containing the full shortcode; otherwise full mode is available on the same page.
- `[abh_fahrzeugfinder]`: full mode, seven filters including availability, keyword, ascending title sort, pagination (12 default). Optional `heading` and `intro` attributes.
- Same-origin GET enhancement updates results, counts and filter options without page reload; regular GET navigation is retained as fallback. No new public endpoint.
- Published, password-free, non-sold vehicles only. Exact facet values. Existing offer and portal unchanged.
- NUTZI 0.6.0 continues linking to the finder; conversational matching is not changed in this platform update.
- The finder queries published vehicles for faceting; benchmark with large inventories. WordPress integration and browser rendering require staging tests.

## 0.7.0 – Aktuelles
- `[abh_aktuelles mode="home" limit="3" link="/aktuelles/"]` kompakte Startseite ohne Filter.
- `[abh_aktuelles mode="full" limit="12"]` Filter, Suche, Seitennavigation, progressive Aktualisierung.
- `[abh_veranstaltungen limit="6"]` kommende Veranstaltungen.
- Nachrichtenkategorien, Anheften, Sichtbarkeitszeitraum für ABH-Listen und NUTZI, Herstellerlogo aus Beitragsbild des Herstellers; Standard-Editor und zentrale Redaktion.
- Lokaler NUTZI-Datenfeed über `abhsa_news_context`; Assist 0.6.0 nutzt diesen noch nicht.
- Sichtbarkeitszeitraum ist kein Zugriffsschutz: direkte Links, WordPress-Archive und REST bleiben vom WordPress-Veröffentlichungsstatus abhängig. Cache beachten.

## 0.8.0 – Hersteller & Redaktion

- `[abh_aufbauhersteller mode="home" limit="6" link="/aufbauhersteller/"]` shows explicitly published and home-enabled manufacturers.
- Create a WordPress page at `/aufbauhersteller/` with `[abh_aufbauhersteller mode="full"]`. Profile links use the `abh_hersteller` query parameter on this page, not public manufacturer post types. Use the same `link` attribute in both shortcodes if the page slug differs.
- Manufacturer public fields and permissions are opt-in. Existing private descriptions, specialties, and inquiry email are not copied to the public profile. Logos and company photos have independent media fields. Optional vehicle/news sections use existing relations. Contact uses a separately approved public HTTP(S) URL.
- Manufacturer search and skills filter use regular GET requests. Manufacturer context is available via `abhsa_manufacturer_context`; Assist must consume it in a later update.
- News fields, category checkboxes and image picker are directly below the classic editor; date/location shown for events and trade fairs. Positive Assist toggle preserves existing negative metadata semantics. Existing news and manufacturer data are retained.
- Compact vehicle and news cards. Existing shortcodes and protected partner portal retained.
- Installation: update in place; clear cache; configure public fields and explicit release flags; create the directory page before testing links. Existing manufacturers are not automatically published to the public directory.
- Full browser/WordPress integration tests remain required; media selection requires WordPress media capabilities.

## 0.9.0 – Core / Attribute & Filter

- Update in place under the unchanged directory `abh-solutions-platform`; new display name ABH Solutions Core. Existing post types, IDs, options, roles, metadata and shortcodes are preserved. No destructive migration; no example data created. Additional attributes use `_abhsp_attr_<key>`; definitions use `abhsp_attribute_schema_v1`, built-in filter settings use `abhsp_legacy_filters_v1`.
- Admin: **ABH Redaktion → Attribute & Filter** or **Einstellungen → ABH Attribute & Filter** (manage_options). Existing filters can be activated/deactivated independently for homepage/full view and ordered. New attributes support text, single selection, multi-selection, numeric ranges and boolean values. Set display label, group, unit, order, required and scopes. New filters are appended to built-in filters, grouped by configured group. Multi-valued attributes allow choosing one value as a finder filter; matches any selected vehicle value. Existing dropdown facets are unchanged; new filter choices reflect values present in published non-sold vehicles in the keyword result set, not cascading across all other new filters.
- Attribute keys and field types remain stable; choice lists may be extended, not shortened. Deactivation hides the field without deleting existing data. The default configuration does not add new attributes; existing filters remain as before.
- New fields are available in vehicle metabox, central editorial form, protected partner submission and approval, detail pages and finder as configured. Partner edits still require approval; status-only changes do not write extra attributes. Required fields apply to new submissions/edit forms; older pending submissions remain approvable without retroactive requirements.
- Existing free-form payload (Nutzlast) stays unchanged. For numeric range filtering create a separate numeric attribute (e.g. Nutzlast in kg); do not automatically parse historic free text. Empty values are not interpreted as zero/no.
- Internal PHP interfaces for future plugins: `abhsp_core_attribute_schema('wizard'|'nutzi')` returns active definitions for the scope; `abhsp_core_vehicle_search($scope, $criteria, $limit, $legacy_criteria)` returns published, unprotected vehicles explicitly marked `available`, excluding missing/unknown availability, sold, reserved and other statuses. Criteria keyed by attribute key: `['value'=>'Diesel']` or `['min'=>'1000','max'=>'3500']`. Optional legacy exact criteria (`base_vehicle`, `body_type`, `vehicle_type`, `application`, `location`, `payload`, `manufacturer_id`). Results contain IDs, URLs, titles, availability and scoped attributes. No new public REST endpoint. The current Assist does not yet consume this interface. Finder retains previous status policy (non-sold).
- For larger inventories the inherited PHP faceting loop should be benchmarked and replaced with indexed query/search if needed. No new dependency on the planned plugins. No customer projects, personal seller accounts, analytics or AI requests introduced in this update.
- Test on staging: back up database and plugin, update in place, confirm existing shortcodes/vehicle counts, create example attributes, save existing vehicle, filter by numeric boundaries/boolean/multi, clear filters and paginate, test partner submit/edit/approval and status-only updates, test mobile, deactivate and reactivate an attribute and verify value retention. PHP/JS syntax and isolated logic tests are not a substitute for WordPress integration tests.

## 0.9.1 – Advanced Vehicle Search
- Einmaliger, additiver Standardkatalog mit 18 optionalen Attributen; bestehende Schlüssel oder gleichnamige Definitionen werden nicht überschrieben. Keine automatischen Fahrzeugwerte.
- Fahrzeugfinder auf Startseite und Unterseite: bisherige vier Hauptfilter standardmäßig sichtbar, weitere Filter in einem nativen aufklappbaren Bereich. Aktive erweiterte Filter öffnen den Bereich automatisch; Zähler zählt Attribute statt einzelner Bereichsgrenzen. Aktive Filter können per Link einzeln entfernt werden.
- Attribute & Filter: „Fahrzeugfinder“ aktiviert das Feld, „Hauptfilter“ bestimmt direkte Sichtbarkeit auf beiden Ansichten (bisheriger home-Schalter), deaktivierter Finder blendet es aus. Optional unbelegte erweiterte dynamische Filter ausblenden. Auswahlwerte bleiben erweiterbar.
- Filter-URLs, Reset, Pagination und AJAX-Formular werden weiter genutzt. Ohne JavaScript funktionieren GET und details/summary.
- Numerische Nutzlast wird separat vom historischen Freitext gepflegt, keine automatische Umrechnung. Fehlende Werte sind nicht Nein/0. Mehrfachwerte am Fahrzeug, je Filter eine Suchauswahl. Standardkatalog enthält fachlich zu überprüfende Beispiele, insbesondere Führerscheinklasse ist kein Rechtsgutachten.
- Vor Produktivinstallation Backup und Integrationstest von Fahrzeugfinder, Redaktion und Partnerportal durchführen.

## 0.9.2 – Vehicle & Partner Experience
- Eigenständige Template-Dateien für öffentliche Fahrzeugdetails und Herstellerprofile. WordPress-Header/Footer bleiben erhalten; Fahrzeug-Blogelemente entfallen.
- Herstellerprofile auf der bestehenden Seite `/aufbauhersteller/?abh_hersteller=ID` werden unabhängig vom Seiteninhalt gerendert. Die Zielseite muss vorhanden sein; eine vollständig leere Übersichtsseite erhält einen automatischen Shortcode-Fallback. Nichtleerer, individueller Übersichtsinhalt bleibt bestehen.
- Fahrzeugdetails: Beitragsbild einmal als Hauptbild, bis zu zwölf zusätzliche Bilder in der Metabox **ABH | Fahrzeug-Bildergalerie** (WordPress-Fahrzeugeditor; auch zentrale Redaktion bei vorhandenen WordPress-Bildrechten). Partnerportal-Einreichungen behalten ihren bisherigen einzelnen Bild-Upload. Zusätzliche Bilder können zentral ergänzt werden. Galerie-Metadaten werden separat gespeichert und bei Einreichungen nicht gelöscht.
- Technische Kurzübersicht und gruppierte Fahrzeugattribute respektieren die Detailfreigabe. Unbekannte Werte werden ausgeblendet, numerische Null und explizites Nein bleiben sichtbar. Die numerische Nutzlast hat bei gleicher Feldbezeichnung Vorrang in der Darstellung; der alte Wert bleibt gespeichert.
- Öffentliches Fahrzeugdatenblatt: echter A4-PDF-Download mit Textdaten, ohne externen PDF-Dienst, ohne Dateispeicherung oder personenbezogene Daten. Keine Fahrzeugfotos im PDF. Nur veröffentlichte und nicht passwortgeschützte Angebote. `?abh_fahrzeug_pdf=1`.
- Anfrage: bestehende E-Mail-Weiterleitung und Datenschutzbestätigung, optionales Unternehmen/Autohaus, Begrenzung der Eingaben, Fehlermeldung bei negativem wp_mail-Ergebnis. Keine Anfrage für verkaufte, unveröffentlichte oder geschützte Fahrzeuge. `wp_mail`-Erfolg ist eine Versandannahme, keine Zustellbestätigung.
- Ähnliche Fahrzeuge: mindestens ein identisches Aufbaumerkmal, Basisfahrzeug oder Einsatzbereich, explizit verfügbar, maximal drei, kein geschützter Eintrag. Keine erfundenen Daten.
- NUTZI: öffnet bei kompatibler aktiver Assist-Oberfläche (0.6.0) das Fragefenster mit Fahrzeugbezug, ohne die Frage automatisch abzusenden. Fallback auf Startseite, falls die Oberfläche nicht eingebunden ist. Keine neue KI-Integration.
- Erweiterungspunkte `abhsp_vehicle_detail_extensions` und `abhsp_manufacturer_detail_extensions`: Ausgabe zusätzlicher öffentlicher Inhalte, z.B. spätere Systemprodukte/Wizard-Einstieg. Die Module selbst sind noch nicht implementiert.
- Keine neue Pflichtmigration. Bestehende Attribute, Filter, Fahrzeug-IDs, Permalinks, Herstellerprofile, Monatsangebote, Nachrichten und Portalfunktionen bleiben erhalten. Preisregel unverändert: Preis auf Anfrage.
- Abnahme: `php tests/detail-pages-smoke.php` im Repository (isolierte WP-Stubs), PHP/JS-Syntax, PDF-Parser, Browser-Testdaten Desktop/Mobil. Live-Flatsome-Integration, Mailzustellung, Cache/CDN-Regeln und die installierte Assist-Version müssen separat geprüft werden. Cache für Hersteller-Query-Parameter und PDF/Anfrage-URLs korrekt konfigurieren.

## 0.9.3 – Herstellerdarstellung
Kompakte Herstellersuche, Ergebnisanzahl, Profilkarten mit Standort und Kompetenzen; leere Unternehmensportraits werden ausgeblendet. Keine Datenmigration.

## 0.9.4 – Vehicle Sales Experience
- Attribute & Filter → Anzeige → Fahrzeugdetailseite: select public highlight attributes and optional sticky navigation. Up to six populated values; no change to stored vehicle data.
- Vehicle-only responsive highlight cards, separate technical and equipment sections, improved maker card and inquiry fields.
- Optional quantity, requested delivery date and contact preference validated server-side and included in the existing email. No new inquiry persistence.
- `abhsp_vehicle_system_products_html` and `abhsp_vehicle_saleswizard_html` filters accept HTML and vehicle ID; empty by default, wizard slot only for available public vehicles. Extensions must enforce their own publication/partner permissions.
- Existing PDF, gallery, NUTZI and manufacturer routes retained. Full WordPress/Flatsome and mail delivery acceptance remains required.

### 0.9.5 – Vehicle Finder Experience
- Eigenständiges Archivtemplate für `abh_vehicle` (`/fahrzeugfinder/`), ohne zusätzliche WordPress-Seite oder Blog-Sidebar.
- Herstellerfilter `abh_manufacturer_id` bleibt bei Suche, Sortierung, Ansichtswechsel und Seitennavigation erhalten. Öffentliche Herstellerprofile liefern Titel und Logo; kein Zugriff auf interne Kontaktdaten.
- Raster-/Listenansicht, Einstiegsbanner, Ergebnisanzahl und bestehende dynamische Filter. Startseitenlink führt standardmäßig zum Archiv.
- Keine Datenmigration. Bestehende Attribute, Angebote und Detailseiten bleiben unverändert. 27 isolierte Tests mit WordPress-Stubs in `tests/finder-archive-smoke.php` (Repository); Live-Integration mit Flatsome separat prüfen.

### 0.9.6 – Sales Document & Inquiry
- **PDF 2.0:** Vehicle attachment image, ABH website logo (custom logo or local Flatsome logo), optional explicit logo selection under Einstellungen → ABH Solutions, released manufacturer logo and public website/contact/location, grouped technical table, compact page planning, clickable vehicle URL, locally generated QR. Image loading is local only; unsupported/missing/oversized media falls back to text/no image. JPEG works directly; other supported formats use GD, Imagick or WordPress image editor, with temporary files cleaned up. No remote QR service, API or permanent PDF storage. QR byte lengths ≤271 supported (versions 5-L, 6-L, 10-L), longer permalinks use shorter WordPress vehicle-ID URL if possible. No private inquiry email or nonpublic attributes in PDF. Test print and scan on the actual site; logo may need manual media selection.
- **Anfragen:** Replaces the old `company_website` honeypot, which could be filled by browser autofill, with a neutral hidden text field and a rate limit (eight sending attempts within a rolling 10-minute window per hashed server-observed IP; shared proxy addresses may share the limit). Nonce, public/unsold vehicle validation and privacy check retained. Validation and `wp_mail` failures return an inline message and keep allowed user inputs in the current request only; no new customer records or persistent draft storage. Successful mail acceptance returns HTTP 303 and a signed, temporary confirmation token without PII. Mail acceptance is not evidence of delivery. Existing manufacturer/central fallback recipient and CC remain unchanged. Actual mail delivery requires testing against a controlled test address; exclude POST requests and signed receipts from page/CDN caching.
- **Fahrzeugfinder:** Manufacturer-only preselection keeps advanced area closed, active manufacturer chip remains visible. Technical attribute groups have independent native `<details>` toggles; active groups open automatically, AJAX preserves manually open groups. List view displays configured, populated public highlights without repeating basic card facts. Grid and existing filter URLs/keys/data unchanged. No migration or destructive update.
- **Tests:** `php tests/sales-document-inquiry-smoke.php` (repository) runs 44 isolated checks with stubbed WordPress and simulated mail. PHP and JavaScript syntax checked. Sample PDF rendered and parsed locally including image and URL; generated QR matrices cross-checked against independent QR implementation at 6 input lengths. No live WordPress/Flatsome or SMTP test performed. Back up, install, clear caches, select PDF logo if necessary, download the Ford Transit PDF, scan QR and click URL, verify form errors/values, send a controlled test mail, verify recipient and CC, then test manufacturer preselection, group toggles and list view with populated data.

### 0.9.7 – Communication Design
- Fahrzeuganfrage und separate Eingangsbestätigung im ABH-Design, tabellenbasiert mit Inline-CSS.
- Hersteller zuerst; Bestätigung nur nach erfolgreicher Annahme durch wp_mail. Fehler der Bestätigung löst keinen erneuten Herstellerversand aus.
- Absendername ABH Solutions, bestehender SMTP-Absender unverändert, bisherige Reply-To- und CC-Zuordnung bleibt auf Herstellermail beschränkt.
- Logos und Fahrzeugbilder via öffentliche Medien-URLs, Text bleibt bei blockierten Bildern lesbar. Keine vollständige freie Nachricht in der Bestätigung an unbestätigte E-Mail-Adressen.

### 0.9.8-alpha.1 – Stabilität und Freigabesicherheit (Entwicklungsstand)

- Neue zentrale Sicherheitsfunktionen in `includes/approval-safety.php` für veröffentlichte Hersteller, gültige Zielobjekte, erlaubte Verfügbarkeiten und Freigabestatus.
- Herstellerkonten können nur Inhalte des eigenen, gültigen Herstellerprofils einreichen und bearbeiten. Administratoren wählen bei Neuanlagen einen Hersteller explizit aus; bei Bearbeitungen gilt die tatsächliche Herstellerzuordnung des Zielobjekts.
- Freigaben erfordern einen offenen ABH-Prüfstatus, die bestehende Berechtigung und Nonce sowie eine aktuelle Formularrevision. MySQL-/MariaDB-Verbindungssperren serialisieren konkurrierende Prüfentscheidungen. Bei fehlender Sperrunterstützung wird der Vorgang abgebrochen, nicht ungeschützt ausgeführt.
- Änderungen an bestehenden Fahrzeugen und Neuigkeiten prüfen zusätzlich den Bearbeitungsstand zum Öffnen des Formulars und zum Einreichungszeitpunkt. Vorherige Einreichungen ohne solche Fingerabdrücke bleiben nach regulärer Eigentümer- und Statusprüfung prüfbar.
- Gelöschte, fremde oder nicht veröffentlichte Zielobjekte führen nicht zur Neuanlage eines Ersatzdatensatzes. Neue freigegebene Inhalte werden zunächst als Entwurf mit Herkunftsreferenz angelegt. Eine bereits gespeicherte Herkunftsreferenz blockiert einen zweiten Anlegeversuch. Das ist keine transaktionale Garantie für alle denkbaren Datenbank-/PHP-Ausfälle; bei unterbrochenen Freigaben muss die Redaktion den Zwischenstand prüfen.
- Reine Statusänderungen (einschließlich Korrekturen) verändern keine Beschreibung, Bilder oder dynamischen Attribute. Beim Status „Verkauft“ wird die Startseitenvormerkung entfernt; die bestehende Monatsangebotslogik berücksichtigt verkaufte Fahrzeuge.
- Ungültige oder fehlende Verfügbarkeiten werden nicht zu „Sofort verfügbar“ umgedeutet. Pflichtattribute werden serverseitig auch ohne Browser-Formularmarker erzwungen. Nachrichtentermine werden kalendergenau geprüft.
- Redaktionelle Freigabelisten folgen dem ABH-Prüfstatus, auch bei älteren Einreichungen mit abweichendem WordPress-Status. Alt-Einreichungen ohne gültige Herstellerzuordnung können nicht freigegeben werden. Keine automatische Löschung, Zuordnung oder Migration bestehender Daten.
- Der Partnerzugangsprozess prüft den gültigen Hersteller, Bestätigungszustand und die Partnerrolle; abgelehnte Bestätigungstokens werden entfernt. Portal-Seiten werden durch WordPress-No-Cache-Header und das LiteSpeed-No-Cache-Signal geschützt. Die reale Cache-/CDN-Konfiguration ist bei der Live-Abnahme separat zu verifizieren.
- Nach einem Update offene Eingabe- und Prüfseiten neu laden; alte Formulare enthalten die neue Revisionskennung noch nicht. Datenbank- und Dateisicherung vor Installation. Kein Portal-Redesign, keine Änderungen an Fahrzeugfinder, PDF oder Assist in dieser Alpha.
- Lokale Abnahme: `php tests/approval-safety-smoke.php` (76 Prüfungen mit isolierten WordPress- und Datenbank-Stubs), PHP-Syntax aller 17 PHP-Dateien, JavaScript-Syntax aller 5 JS-Dateien und ZIP-Integrität. Echte Browser-, Berechtigungs-, Parallelitäts-, Datenbank- und Mailtests auf der Testinstallation stehen aus. Die Alpha ersetzt keine Sicherheitsprüfung der gesamten WordPress-Installation.


### 0.9.8-alpha.2 – ABH Partner Center 2.0

- Replaces only the authenticated portal presentation with a responsive Partner Center: ABH navy hero, dynamic KPI cards, overview, dedicated vehicle/news lists, open reviews and history, correction links and quick status actions. Vehicle and news lists have media cards, keyword search, recent/title sort and pagination (12 entries per page). Counts are queried independently of the visible page and filters.
- Admin manufacturer perspective (`abpc_scope=all` or a valid published manufacturer ID) is a display filter, not an impersonation or permission change. Legacy unassigned content remains visible and explicitly marked in the all-manufacturer administration view; it is not editable in the partner workflow. Partners ignore supplied scope parameters and always use their own valid manufacturer assignment. Pending/anonymous access gates remain unchanged.
- Dashboard is the default view. `abpc_view` selects overview, vehicles, news, reviews or history. New typed forms open only via `abpc_new=vehicle` or `abpc_new=news`; existing `abhsp_edit` and `abhsp_correct` links retain their semantics and revision/nonce inputs. The existing Alpha-1 three-step wizard is reused, not replaced. New-entry local draft keys are split by account, selected dashboard scope and content type; old untyped new-entry drafts are not automatically migrated. Edit/correction draft keys stay compatible. Drafts are local to the browser and do not include files.
- `assets/partner-center.css` is enqueued only for the authenticated portal; no new public page or shortcode needed. Both existing portal pages continue to work. All write handlers, ownership/role checks, approval locks, revision validation, email routing, data schema and cache-protection code from Alpha 1 remain unchanged. No migration or destructive update. Existing frontend single-image upload remains; gallery editing and full wizard redesign are planned for Alpha 3.
- Tests in repository: `php tests/approval-safety-smoke.php` (76 isolated regression checks), `php tests/partner-center-smoke.php [optional-preview-directory]` (48 isolated rendering/permission/query tests), then `python tests/browser-preview.py [preview-directory]` (92 Chromium assertions on static fixture output at 1440/768/390/320 px; Playwright and `/usr/bin/chromium` required). Browser tests use generated fixtures via set_content, not live WordPress requests. PHP/JS syntax and ZIP integrity checked; the complete class outside `shortcode_portal()` is byte-identical to Alpha 1. Live Flatsome styling, WP database query integration, actual browser login, authenticated cache isolation, local-storage lifecycle on the real site, uploads and mail delivery still require acceptance.
- Installation: back up database/files, replace Core with Alpha 2, purge relevant caches as appropriate and reopen portal pages. Verify both test accounts and admin perspective before publishing real content. Alpha 1 remains the rollback release; no live deployment was performed during this build.


### 0.9.8-alpha.3 – Wizard 2.0 & gallery management

- Four steps: basics, details, media, review. Visited steps can be reopened directly; forward navigation revalidates previous required/invalid controls and opens collapsed attribute groups if necessary. Vehicle and news variants use separate fields and media. All 19 configured attributes remain supported without data migration; dynamic groups come from the current Core attribute schema.
- The media step shows the existing main image and allows a replacement, preserving it when no replacement is uploaded. Vehicle galleries support up to twelve supplemental images in addition to the main image, keeping/removing existing images, selecting multiple new files, drag/drop, previews, count and removal before submission. Existing retained images keep their order and new files append in selection order. No drag-reordering or attachment deletion UI is introduced.
- Gallery proposals are saved in the protected submission payload (`_gallery_ids`), not on the public vehicle; the existing `_abhsp_detail_gallery` meta is updated only by the approved full-content flow. Review screen previews the proposed gallery. Corrected submissions retain their own proposed images; older forms without a gallery marker do not modify an existing gallery. Status-only approvals ignore gallery changes. Target and submission revision fingerprints cover gallery metadata/payload. Existing IDs must belong to the authorized target/submission gallery, not arbitrary WordPress media. Invalid or missing images are rejected before content writes. Existing media files are not deleted when removed from the gallery.
- Main and gallery file validation uses actual HTTP upload origin, actual bytes/size, filename/type consistency, image header MIME and dimensions, and WordPress's filetype check. Accepted types JPG/PNG/WebP; max 10 MB per image (or lower server limit), 40 megapixels per image and 40 MB per gallery upload. Selected count is checked to detect missing multipart files. New uploads use WordPress media APIs; if a subsequent gallery upload or insertion fails, newly created attachments are removed where tracked. No absolute transaction across filesystem/database or crash recovery; abandoned or rejected uploads can remain in the media library. WordPress attachment URLs may be accessible directly before editorial approval, so do not upload confidential images. The approval guarantee covers display in the vehicle listing, not private file storage.
- The final review includes text, populated technical details, main image and gallery previews, placement options and explicit confirmation of image rights. It is an informational preview rather than pixel-identical public page. Local text drafts remain compatible with Alpha 2; media selection and retained-image checkboxes are deliberately not persisted. No change to public finder, PDF, access management or navigation.
- Regression fixtures: `php tests/approval-safety-smoke.php` (76 prior + 33 new checks), `php tests/partner-center-smoke.php [preview-dir]` (48 prior + 7 new checks), `python tests/browser-preview.py [preview-dir]` (204 Chromium assertions across four widths). `python tests/upload-validation.py` exercises PHP multipart parsing and actual HTTP uploaded-file provenance via a local CLI server with mocked WordPress filetype function (14 assertions). The tests do not represent a full WordPress media upload, SMTP or production browser-login test. Run real image upload, correction, approval and gallery display tests on the password-protected test site before go-live. Alpha 2 is the rollback version. No production deployment by this build.
