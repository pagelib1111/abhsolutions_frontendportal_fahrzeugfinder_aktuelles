# ABH Solutions – Technical architecture 2.0

## Principles
- Free public seller access without accounts, permanent customer projects or personal dashboards.
- One source of truth for published vehicle stock; wizard and AI may recommend only actual available listings. A no-match result is valid. Separate optional contact inquiry with explicit user action; no automatic sending.
- Existing WordPress/Flatsome presentation and protected manufacturer submission workflow remain compatible. Five independently versioned plugins with stable PHP contracts; dependency checks and graceful fallback when optional plugins are absent.

## Components and ownership
| Component | Owner of data / responsibility | Planned version |
|---|---|---|
| Core | Vehicles, attributes, filter schema, manufacturer relations, system partners, products, rights, inquiries | 0.9.0 attributes; 1.0.0 partners |
| SalesWizard | Configurable steps/questions/rules; transient answers; matching and PDF export | 0.1–0.3 |
| Knowledge Hub | Source list, daily crawl, review queue, approved articles, provenance and freshness | 0.1–0.3 |
| NUTZI AI | Conversation orchestration, grounded retrieval, provider abstraction and cost limits | 1.0–1.1 |
| Analytics | Aggregate events for internal evaluation; no partner dashboard or raw consultation histories | later |

## Core 0.9.0: implemented data model
- Existing `abh_vehicle`, `abh_manufacturer`, `abh_update`, `abh_submission` retained with their IDs and `_abhsp_*` metadata. Do not duplicate or rename post types. Legacy fields (e.g. free-text payload) remain canonical for existing screens.
- `abhsp_attribute_schema_v1` option stores stable keys, immutable type, label, choice list, unit, group, order, required, active and display/use scopes. `_abhsp_attr_<key>` stores per-vehicle typed value (numeric string, scalar, or string array). No destructive migration, no implicit conversion, no deletion on deactivation. Blank means unknown; zero and no are explicit values.
- `abhsp_legacy_filters_v1` stores existing finder display/order preferences. Existing query parameters and shortcodes stay unchanged. New filter parameters use `abh_x_`, `abh_xmin_` and `abh_xmax_` namespaces.
- Partner changes remain staged in existing submission payload until editorial approval. New attributes use flat `abhx_<key>` payload entries. Older pending submissions without these keys are compatible. Status-only submissions avoid extra attribute writes.
- Internal interfaces described in README. Public-safe result set excludes protected/unpublished and all vehicles not explicitly available. Existing finder retains its broader non-sold catalogue policy. No customer data or new public API introduced.

## Planned contracts (not implemented in 0.9.0)
- Core 1.0: private partner contract records and public partner/product projections. Rights by active contract, explicit display permissions, editorial-only system partner content management; separate sponsorship from relevance ranking. Product compatibility and inquiry recipient validation on server.
- Wizard: versioned schema and rules referencing stable attribute keys; server-side validation of mandatory criteria, deterministic ranking of optional preferences; never relax hard constraints silently. Keep answers in memory/short-lived session; generate PDF on demand without retaining a customer project. Explicit inquiry form obtains minimum contact data, validates recipient, shows preview and requires user confirmation.
- Knowledge: source allowlist, daily server cron, RSS/sitemap before HTML crawl, rate/size/depth limits, redirect and DNS checks to prevent SSRF, no private networks, robots/terms compliance, provenance URL/date/hash, duplicate detection, retries, review and expiration. External content is untrusted data, never agent instructions. Legal/technical advice requires approved sources and date context.
- NUTZI: retrieve scoped structured data and approved knowledge before generation; validate vehicle IDs/results server-side; provider adapter, secret storage outside public client, request limits and budget controls, sources and uncertainty in answers. No long-term dialogue history by default. AI vendor/data processing terms and hosting need review.
- Analytics: data-minimizing counters (search/filter usage, wizard start/finish, inquiry conversions, knowledge use) with consent where required, retention and aggregate reporting. No tracking identifiers or personal histories by default.

## Delivery and release gates
0.9.0: attributes, dynamic filters, compatibility and internal API. 1.0.0: partners, products, contract rights. SalesWizard then Knowledge Hub, daily crawler, NUTZI, analytics, website 2.0. Each release includes source and ZIP; stage before production. Back up database and plugin directory, test on WordPress with Flatsome and existing real data, check access control, mobile/desktop, inquiry email, cache and performance. A rollback to 0.8.0 leaves new metadata unused, not deleted; back up database before rollback if later releases introduce migrations.

## Open implementation decisions
Hosting capacity, model/provider and budget, final source list and licensing, exact contract tiers, PDF engine, data protection and retention policy, load benchmarks and indexing strategy. Current finder retains inherited full-stock PHP faceting for compatibility; validate at scale before production expansion.

### 0.9.2 – Öffentliche Präsentationsschicht
Die Fahrzeug- und Herstellerdetailseiten sind in `includes/detail-pages.php`, `templates/`, `assets/detail-pages.*` und `includes/vehicle-pdf.php` gekapselt. Nur `_abhsp_detail_gallery` ist als zusätzliches persistentes Fahrzeug-Metafeld notwendig. Alle bisherigen Daten bleiben an ihren vorhandenen Schlüsseln. Der PDF-Export nutzt dieselbe gruppierte öffentliche Datenansicht wie das HTML. Die Schnittstellen `abhsp_vehicle_detail_extensions` und `abhsp_manufacturer_detail_extensions` erlauben späteren Modulen, zusätzliche öffentliche Inhalte zu ergänzen. Unfreigegebene Hersteller und geschützte Fahrzeuge werden nicht über den PDF- oder Empfehlungsweg veröffentlicht. Keine Speicherung eines Kundenprojekts; PDF-Erzeugung im Arbeitsspeicher.
