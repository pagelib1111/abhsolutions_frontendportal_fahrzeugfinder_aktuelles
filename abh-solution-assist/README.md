# ABH Solutions – Solution Assist

WordPress plugin (`0.6.0`) for a floating, responsive service assistant with a visual style inspired by Schleeh Assist 1.0.1 and adapted to ABH Solutions.

## Included

- Floating assistant and `[abh_solution_assist]` shortcode.
- Clear routes to the vehicle finder, ABH-Profitraining, monthly offer and manufacturer news.
- Guided use-case orientation: the visitor selects a transport task and receives a first, transparent suggestion based on the six ABH partners' stated specialties. The result is not presented as a binding technical recommendation.
- Guided ABH contact form with optional manufacturer selection, validation, spam honeypot and rate limit.
- Private request records in WordPress, status and internal-note fields, and email routing to a configured manufacturer or the central ABH address.
- Request overview dashboard with counts by status, newest leads and email-delivery status.
- Branded HTML emails for the ABH team and the customer; the confirmation explicitly says that no appointment or offer is confirmed yet.
- Published FAQ entries as the only knowledge source for answers.
- Optional NUTZI answers using `ABH_NUTZI_API_KEY` and `ABH_NUTZI_MODEL` in `wp-config.php`. AI is off by default; when enabled, the visitor must opt in before a question is sent to the AI service. It receives only the question and published FAQ text, has a per-IP request limit and is instructed not to invent price, availability, dates or technical facts.
- Responsive layout, keyboard access, focus return, live status messages and reduced-motion support.
- Filter hooks reserved for integration with the ABH vehicle finder and offer-of-the-month data.

## Install

1. Install the supplied `ABH-Solution-Assist-0.5.1-Installation.zip` from **Plugins → Installieren → Plugin hochladen**, or zip the `abh-solution-assist` directory and upload it.
2. Activate **ABH Solutions – Solution Assist**.
3. Open **ABH Assist → Einstellungen** in WordPress and set the URLs, central inquiry email and manufacturer email addresses.
4. Add approved public answers under **ABH Assist → Wissensdatenbank**.
5. To place the launcher inside a page, use `[abh_solution_assist]`. Turn off the global floating launcher in settings if you do not want a second instance.

## NUTZI configuration

AI is optional and disabled by default. After privacy and data-processing review, define constants in `wp-config.php` and enable NUTZI in the plugin settings:

```php
define('ABH_NUTZI_API_KEY', 'replace-with-a-server-side-secret');
define('ABH_NUTZI_MODEL', 'your-approved-model');
```

The API key is never printed into page source. When AI is enabled, the public form displays a note that the question is transferred to the AI service. Do not enter personal data into the question field.

## Integration hooks

- `abhsa_vehicle_context($vehicle_id)` and the `abhsa_vehicle_context` filter reserve a hand-off for vehicle context.
- `abhsa_offer_context()` and the `abhsa_offer_of_month_context` filter reserve a hand-off for the current monthly offer.
- `abhsa_assist_phone` filter supplies a public phone number when integrated by the site.

This build uses configurable page links for vehicle finder, training, offer and news. Its guided orientation uses the six manufacturers' provided specializations. The exact live-data bridge to the separate ABH platform plugin can be connected when its vehicle and offer field contracts are available.

## Important configuration

The six known manufacturers are preloaded: Ackermann, Flexmo, Hahlbrock, Junge, Kress and Schoon. Their email addresses were not included with the project data and must be entered by an administrator. A missing manufacturer address falls back to the central ABH contact. Prices are always described as available on request.

## Homepage integration (0.4.0)

Place `[abh_nutzi_homepage]` in the homepage section. The service bar includes four links, responsive layout, editable heading, placeholder, labels and accent color. Set existing vehicle, training and offer URLs in ABH Assist settings, and the new contact URL. The FAQ dialog opens with the question prefilled and automatically submits in local FAQ mode. AI mode requires explicit consent and a second submit. If the floating launcher is disabled, the homepage still provides the question dialog. The bar overlaps the preceding section by 45px (25px on mobile); the containing section must allow visible overflow.

## Release notes

### 0.5.1

- Explicit settings submenu registered before custom post type menus.
- Direct settings link on the installed plugins screen.
- Existing settings and URL paths preserved; no migration or reset.

### 0.5.0

- Widget is mounted directly under body to escape theme stacking contexts; homepage input styling overrides Flatsome focus shadows.
- Local retrieval with weighted FAQ title matches, normalization, synonyms, typo tolerance and conservative fallback; direct navigation for offers, training and vehicle finder.
- Offer details are read only if a future module supplies the existing context hook. No automatic live data import or site indexing.
- Existing optional OpenAI mode falls back to local answers on errors or rate limits; server requires explicit consent. No additional providers or persistent search analytics yet.
- Homepage shortcode and existing settings unchanged. Check all configured target paths after upgrade.

### 0.4.0

Homepage service bar shortcode and direct question integration, preserving existing options and knowledge entries. 

### 0.3.3

Das Fragefenster übernimmt die Gestaltung des Beratungsfensters einschließlich Formularbreite, Kopfbereich und Senden-Button.

### 0.3.2

Redesigned responsive question dialog with a multiline field, editable sample questions and distinct answer, loading and feedback states.

### 0.3.1

„Frage an ABH“ öffnet ein eigenes Dialogfenster mit Fragefeld und hervorgehobener Antwort.

### 0.3.0

Neue Oberfläche mit gruppierten Aktionskacheln für ABH-Produkte, Profitraining und Kontakt.

### 0.2.1

Der globale Button initialisiert sich nach dem Aufbau der Seite. Das Fragefeld wird auch mit dynamischer ID erkannt.

### 0.2.0

- Added guided use-case orientation mapped to the six known manufacturer specialties.
- Added a lead dashboard with status totals, newest inquiries and mail status.
- Added HTML-styled inquiry and customer confirmation emails.
- Added phone contact setting, follow-up date field and privacy-policy link.
- Added explicit opt-in before NUTZI sends a visitor question to the AI service.

### 0.1.0

- Initial ABH-specific assistant, inquiry handling, admin records, FAQ knowledge base and optional NUTZI connection.


## 0.6.0
Reads the platform monthly offer context, links directly to the selected published vehicle, and reports when no offer is released for NUTZI. No external API required.

## 0.7.0 Alpha 1 (ABH Core 0.9.11)
NUTZI remains local by default. Published, unprotected catalogue data can answer named vehicle and product questions, with missing fields explicitly marked and no technical approval. Context is only an optional public page type/object ID, never wizard answers. Product category suggestions are not compatibility matching. The source panel distinguishes documented catalogue links from available editorial sources. Existing optional external AI stays opt-in and disabled on the current test domain. New editorial metadata for topic, keywords, source label, URL, documentation date. Deployment explicitly adds 20 platform/consultation FAQ entries and 10 draft review prompts (no technical norms claimed). Previously published and draft FAQs remain unchanged.
