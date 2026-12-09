# Airtable → WordPress Sync Infrastructure

This document describes the data integration between Airtable and WordPress for the Wikitongues site. It is intended for contributors, including anyone maintaining Make.com scenarios or extending the plugin.

---

## Table of Contents

- [Overview](#overview)
- [Architecture](#architecture)
- [Make.com Scenarios](#makecom-scenarios)
  - [Shared conventions](#shared-conventions)
  - [Languages](#languages)
  - [Videos (Oral Histories)](#videos-oral-histories)
  - [Captions (Oral History Captions)](#captions-oral-history-captions)
  - [Lexicons](#lexicons)
  - [Gateway Webhook Router](#gateway-webhook-router)
- [Plugin: wt-airtable-sync](#plugin-wt-airtable-sync)
  - [Authentication](#authentication)
  - [Endpoint](#endpoint)
  - [Upsert logic](#upsert-logic)
  - [Field maps](#field-maps)
  - [Dry-run mode](#dry-run-mode)
  - [Logging](#logging)
- [WordPress Application Passwords](#wordpress-application-passwords)
- [Key Rotation](#key-rotation)
- [WP-CLI Backfill](#wp-cli-backfill)
- [Record Gaps](#record-gaps)
- [Troubleshooting](#troubleshooting)
- [Retired Infrastructure](#retired-infrastructure)
- [Deferred Work](#deferred-work)

---

## Overview

Airtable is the content authoring system. WordPress is the public-facing site. Make.com acts as the transport layer: it watches Airtable for record changes and POSTs the raw payload to a WordPress REST endpoint. The WordPress plugin (`wt-airtable-sync`) owns all field mapping, relationship resolution, and database writes.

**Design principle:** Make.com is a dumb HTTP transport. It does not transform data, resolve relationships, or make business logic decisions. All of that lives in PHP, in version control, and is testable.

---

## Architecture

```
Airtable record modified
        │
        ▼
Make.com scenario (Watch Records trigger, 15-min schedule)
        │
        │  POST /wp-json/wikitongues/v1/sync/{post_type}
        │  Headers: X-WT-Sync-Key, X-WT-Dry-Run
        │  Body: raw Airtable field values (JSON)
        │
        ▼
wt-airtable-sync plugin (WordPress)
        │
        ├─ Authenticate (X-WT-Sync-Key vs WT_SYNC_API_KEY constant)
        ├─ Load field map for post_type (config/field-maps.php)
        ├─ Find existing post (_airtable_record_id → iso_code → title)
        ├─ Create or update WP post
        ├─ Stamp _airtable_record_id postmeta
        └─ Write mapped fields (update_field / update_post_meta)
```

There are **separate Make.com scenario instances for staging and production**. They share the same blueprint structure but have different `wp_base_url` values and different keychains. Never point a production scenario at staging or vice versa.

---

## Make.com Scenarios

Blueprint files are stored at `temp/make.com wt-sync/`. These are exported snapshots — the source of truth is the live Make.com workspace.

### Shared conventions

Every scenario follows the same structural pattern:

1. **Airtable trigger** (`airtable:TriggerWatchRecords`) — watches for records modified since the last run using a `last_modified` formula field. Runs on a 15-minute schedule.
2. **SetVariables module** (`util:SetVariables`) — centralises per-environment config:
   - `dry_run` — `0` for live writes, `1` to preview without touching the DB
   - `wp_base_url` — full origin of the WordPress instance (e.g. `https://wikitongues.org`)
3. **HTTP module(s)** — POST to `{{wp_base_url}}/wp-json/wikitongues/v1/sync/{post_type}` with JSON body.

**Record limit (`maxRecords`):** Controls how many Airtable records are processed per run. Make.com uses a cursor — on each run it fetches up to `maxRecords` records modified after the last processed timestamp, then saves the new cursor. If more records have changed than the limit allows, they are processed in subsequent 15-minute runs. Languages is set to 100; other CPTs should be set to 50–100.

### Languages

- **Airtable table:** Languages
- **WP CPT:** `languages`
- **Blueprint file:** `WT Sync - Languages.blueprint.json`
- **Flow:** Trigger → SetVariables → POST `/sync/languages`
- **Trigger:** the Website Export view, polled hourly, `last_modified` as the trigger field, up to 50 records a run (checked against the live scenario 2026-11-18; the 15-minute and 100-record figures above are out of date for this scenario).
- **What counts as a change:** `last_modified` is `IF({Last Modified}=BLANK(), {Created}, {Last Modified})`, and `Last Modified` watches only specific fields: Ethnologue name, Wikitongues Code, Oral Histories, Lexicon Source, Lexicon Target, External Resources and, since 2026-11-18, Subject [Nation of Origin] and Subject [Territories]. An edit to any other field, or to a link made from the other table's side, never reaches WordPress. Add a field to `Last Modified`'s list before relying on the sync for it. Changing the list doesn't re-stamp existing records, so values edited before the change need a one-off reconcile.
- **Geography payload** (keyed by Airtable record ID; see [Field maps](#field-maps)):
  - `nations_of_origin` ← `{{join(1.`Subject [Nation of Origin]`; ",")}}`: Nations record IDs, comma-joined (the data structure's fields are text; record IDs never contain commas), matched to the territory posts' stamped `_airtable_record_id`. Live in both Languages scenarios since 2026-11-19; before that it sent the names formula.
  - `subdivisions` ← `{{join(1.`Subject [Territories]`; ",")}}`: Territories record IDs, linked to the place posts written by [Territories](#territories). The IDs are also kept on the language (`_subdivision_record_ids`), so a language synced before its places exist is linked when they arrive. Note that Subject [Territories] mixes origin with official-language links (its inverse on Territories is "Subject [Official Languages: ISO 639-3]"); separating them is plan 6.8 phase C.
- **Testing a few records in staging:** the staging scenario's trigger has a formula field. Set it to e.g. `OR({Identifier}='haw',{Identifier}='cha')` with the start point "All", run once, then clear it and reset the start point. `last_modified` is date-only here, so re-saving a record without changing a value doesn't register, and a start point partway through a day misses that day's earlier edits.

### Territories

- **Airtable table:** Territories (the places below a nation: Guam, Hawaii, Catalonia)
- **WP CPT:** `territories` when the record has an ISO 3166-1 code, `subdivisions` otherwise (`Place_Sync`)
- **Scenarios:** "Wordpress Production Sync - Territories" (hourly, production key; watching from 2026-11-19T00:20Z, after the first load) and "Wordpress Staging Sync - Territories" (on demand, staging key). Both read the real base, as the other staging scenarios do. Flow: Watch Records → Settings → POST `/sync/territories` with the "Territories" data structure; no Slack message per record.
- **Mapping:** `airtable_id` ← `{{1.id}}`, `post_title` ← `{{1.Title}}`, `iso_3166_code` ← `{{1.`ISO 3166-1 code`}}`, `nation` ← `{{join(1.`Subject [Sovereignty]`; ",")}}`. Make leaves out empty fields, so a record without a code arrives without `iso_3166_code` and becomes a subdivision.
- **First load: WP-CLI, not Make.** `wp wt sync-territories --file=<csv> [--execute]` runs every row of an export through `Place_Sync`, the same code as the endpoint. The CSV has the columns `airtable_id, post_title, iso_3166_code, nation`, with Nations record IDs in `nation` (export through the Airtable API: the Airtable UI's CSV export shows nation names, not IDs). It previews by default, lists creates, stamps (existing pages matched by title), updates with the changed fields, and type changes, and a second run reports every row unchanged. It is a bulk DB write, so it follows the refresh-first order in `CLAUDE.md`. Locally on 2026-11-19 the 854 records became 804 `subdivisions`, 37 draft `territories` and 13 stamped territory pages.
- **Trigger field:** `last_modified` = `Last Modified` (watching Title, ISO 3166-1 code, Subject [Sovereignty]) or `Created`; added to both bases 2026-11-19. It keeps the time, unlike the Languages table's.
- **Payload:** `airtable_id` (required: places are keyed on it, never on names), `post_title` ← Title, `iso_3166_code` ← ISO 3166-1 code, `nation` ← the Nations record IDs.
- **Behaviour:** finds the post by record ID across both types, so re-runs change nothing; a record that gains or loses its code changes type in place, keeping its post ID and every link to it. An existing post keeps its slug and status (the 13 territory pages that predate the sync are edited in WordPress; their title match is the transition fallback that stamps them, and it only matches posts with no record ID, so two places with the same name, such as Punjab in India and in Pakistan, never share a post). A new `territories` post starts as a draft until it has a WordPress region; a new `subdivisions` post is published (the type is never public). After each write, languages already holding the record ID are relinked; the response reports `relinked_languages`.
- **Date-only cursor:** `last_modified` has no time, so a batch of more than 50 records edited on the same day can straddle the cursor and leave some behind (see the bulk-touching note under [WP-CLI Backfill](#wp-cli-backfill)). After a bulk edit, compare values rather than trusting the sync.

### Videos (Oral Histories)

- **Airtable table:** Oral Histories
- **WP CPT:** `videos`
- **Blueprint file:** `WT Sync - Videos.blueprint.json`
- **Flow:** Trigger → SetVariables → BasicRouter

The Videos scenario uses a `builtin:BasicRouter` to branch on whether a thumbnail attachment is present in the Airtable record:

**Route 1 — thumbnail exists:**
1. `http:ActionGetFile` (M25) — downloads the thumbnail binary from the Airtable attachment URL. Filter: thumbnail URL exists.
2. `http:MakeRequest` POST `/wp/v2/media` (M27) — uploads the binary to the WordPress media library. Uses `contentType: custom` (raw binary body — `contentType: json` causes a buffer-to-string conversion error). Authentication: WordPress Application Password (basicAuth keychain). Content-Disposition: `attachment; filename=thumbnail_{{lower(Identifier)}}.{{last(split(type; "/"))}}` — the extension is derived from the Airtable MIME type field, not the original filename, to produce a predictable WordPress media slug.
3. `http:MakeRequest` POST `/sync/videos` (M5) — syncs all video fields. `video_thumbnail_v2` is set to `{{27.data.id}}` (the newly uploaded attachment ID).

**Route 2 — no thumbnail:**
1. `http:MakeRequest` POST `/sync/videos` (M29) — syncs all video fields. `video_thumbnail_v2` is set to `0`, which clears the ACF image field.

**Why not deduplicate media uploads?** Media deduplication (searching by slug before uploading) was considered and prototyped but removed. Since Airtable thumbnail filenames are not guaranteed to be stable or unique, the slug-based dedup search cannot reliably find existing uploads. The current approach always uploads a fresh attachment on each thumbnail sync. Existing attachment posts accumulate in the media library but do not affect front-end display, which always reads the current `video_thumbnail_v2` ACF field value.

### Captions (Oral History Captions)

- **Airtable table:** Oral History Captions
- **WP CPT:** `captions`
- **Blueprint file:** `WT Sync - Captions.blueprint.json`
- **Flow:** Trigger → SetVariables → Resolve Languages → Resolve Videos → Resolve Creators → POST `/sync/captions`

The Captions scenario uses three **subscenarios** (`scenario-service:CallSubscenario`) to resolve linked Airtable record IDs to values the sync endpoint understands before POSTing. This is the correct architectural pattern for resolving linked records and should be adopted for other CPTs as Airtable computed/lookup columns are removed.

- `Resolve Languages` (SCN_3875258) — resolves the linked Language record
- `Resolve Videos` (SCN_3875631) — resolves the linked Video record
- `Resolve Creators` (SCN_3875755) — resolves the linked Creator record

`post_status` is hardcoded to `publish` in the scenario body — captions do not have a status field in Airtable.

### Lexicons

- **Airtable table:** Lexicons
- **WP CPT:** `lexicons`
- **Blueprint file:** `WT Sync - Lexicons.blueprint.json`
- **Flow:** Trigger → SetVariables → POST `/sync/lexicons`
- **Trigger field:** `last_modified` (a `LAST_MODIFIED_TIME()` formula field in Airtable — must exist in the table for the trigger to work)

### Gateway Webhook Router

Pushes data the **other direction** — WordPress → Airtable — and is separate from the sync scenarios above. Receives webhooks from the download gateway (`download-gateway`'s `WebhookDispatcher`) and writes to the **Downloads** and **People** tables.

- **⚠️ People `Last seen` is a Lookup — never write to it.** As of 2026-09-08 the People table's `Last seen` field is an Airtable **Lookup** (most recent linked Download's `Downloaded at`; sort latest→earliest, limit 1). Lookups are read-only computed fields, so the Make **People upsert/update module must not map anything into `Last seen`** — writing to it makes Airtable return `422 UNKNOWN_FIELD_NAME` and fails the whole run. The scenario only needs to create the Download record and link it to the Person; the lookup then reflects the latest download automatically. (It was previously a writable Date field, which is why the module historically set it — and why it was sparsely populated.)

---

## Plugin: wt-airtable-sync

**Location:** `wp-content/plugins/wt-airtable-sync/`

```
wt-airtable-sync/
├── wt-airtable-sync.php        Plugin bootstrap, hook registration
├── config/
│   └── field-maps.php          CPT field map definitions
└── includes/
    ├── class-sync-api.php      REST route registration and auth
    ├── class-sync-controller.php  Upsert pipeline
    ├── class-field-resolver.php   post_object title → WP post ID resolution
    ├── class-acf-fields.php    Record ID field and the "View in Airtable" link
    └── class-logger.php        Structured logging wrapper
```

### Authentication

Requests are authenticated via the `X-WT-Sync-Key` request header. The value is compared in constant time against the `WT_SYNC_API_KEY` constant defined in `wp-config.php`.

```php
// wp-config.php
define( 'WT_SYNC_API_KEY', 'your-secret-key-here' );
```

If `WT_SYNC_API_KEY` is absent or empty, the endpoint returns **503** (server misconfiguration, not a client error). An admin notice is shown in the WordPress dashboard.

If the key is wrong or missing from the request, the endpoint returns **401**.

In Make.com, `sync_key` is stored in a **keychain** (connection type: API key; header name: `X-WT-Sync-Key`). It is referenced by ID in each HTTP module's `apiKeyKeychain` parameter. It is never stored in the SetVariables module.

### Endpoint

```
POST /wp-json/wikitongues/v1/sync/{post_type}
```

`post_type` must match a key in `config/field-maps.php`. Currently supported: `languages`, `videos`, `captions`, `lexicons`.

**Request headers:**

| Header | Required | Description |
|---|---|---|
| `X-WT-Sync-Key` | Yes | Shared secret, must match `WT_SYNC_API_KEY` |
| `X-WT-Dry-Run` | No | Set to `1` to preview without writing |
| `Content-Type` | Yes | `application/json` |

**Response (live write):**
```json
{ "status": "ok", "action": "created|updated", "post_id": 12345 }
```

**Response (dry run):**
```json
{
  "status": "dry_run",
  "action": "created|updated",
  "post_id": 12345,
  "post_title": "...",
  "post_status": "publish",
  "would_write": { "_airtable_record_id": "recXXX", "iso_code": "eng", ... }
}
```

### Upsert logic

On every POST, the controller attempts to find an existing WP post using a three-step priority lookup:

1. **`_airtable_record_id` postmeta** — stable, preferred. Matched against the `airtable_id` field in the payload.
2. **`iso_code` postmeta** — languages CPT only. Matched against the `iso_code` field in the payload.
3. **`post_title`** — last resort. Exact title match via `WP_Query` with the `title` parameter.

If a match is found the post is updated; if not, a new post is created. After every write, `_airtable_record_id` is stamped on the post so future syncs use the stable ID path.

**Fields absent from the payload are skipped** — no existing values are cleared unless the field is explicitly included in the request body with an empty/null value. This means partial updates are safe.

### Field maps

`config/field-maps.php` defines which payload keys map to which WordPress meta fields for each CPT. Each entry specifies:

```php
'payload_key' => [
    'meta_key'  => string,   // WP postmeta key
    'acf'       => bool,     // true → update_field(); false → update_post_meta()
    'acf_type'  => string,   // ACF field type (drives resolver selection)
    'post_type' => string|array|null, // For post_object fields: the target CPT(s) to search
    'single'    => bool,     // post_object: write the first match instead of a list
    'raw_ids'   => string,   // post_object: postmeta key that also keeps the incoming record IDs
]
```

**Adding a new field:** add an entry to the relevant CPT array in `field-maps.php` and update the Make.com scenario body to include the new payload key. No other code changes required.

**post_object fields** receive Airtable record IDs (preferred) or post titles, as an array or a comma-separated string. `Field_Resolver::resolve()` converts each to a WP post ID before writing: a value shaped like a record ID (`recXXXXXXXXXXXXXX`) is matched against the target post's `_airtable_record_id`, anything else by exact title. Unresolved references are logged as errors and skipped. Send record IDs wherever the target posts are stamped, so renames on either side never break a link (see the idempotency principle in `CLAUDE.md`). Title matching remains as a fallback; a field entry may add `aliases` (incoming name => WordPress title) for it. None is in use.

**Stamping posts the sync doesn't create.** Nations are not synced, so their territory posts get their Airtable record IDs once, from an export: `wp wt stamp-airtable-ids --file=<json> [--post-type=territories] [--execute]`, where the file is `[{"id": "rec…", "name": "<primary field>"}]`. It matches by exact title, never overwrites, reports conflicts, unmatched names and posts left unstamped, and plans nothing on a second run. It is a scripted DB write, so it follows the refresh-first order in `CLAUDE.md`. All 204 Nations match (run on every environment 2026-11-18). The territory pages for ISO-coded places (Guam, Greenland, Hong Kong and others) come from the Territories table instead, through `/sync/territories`.

**Moving posts to a replacement record.** When an Airtable record is replaced by a new one, `wp wt restamp-airtable-ids --file=<json> [--execute]` moves `_airtable_record_id` from the old ID to the new one: `[{"from": "rec…", "to": "rec…", "name": "Guam"}]`. Matched by the old ID only, never by title; dry run by default; a second run reports every move done; a post holding both IDs, or neither, is reported and left alone. First use, December 2026: the 15 coded places Kristen added to Nations (Guam, Hong Kong, Aruba…), whose posts move off their Territories records (`includes/cli/data/coded-places-2026-12.json`, plan 2.2). Until their Territories records are retired, an edit to one makes the Territories sync create a new draft post for it.

**Current field maps by CPT:**

| CPT | Scalar fields | post_object fields |
|---|---|---|
| `languages` | standard_name, alternate_names, writing_systems, linguistic_genealogy, iso_code, glottocode, olac_url, wikipedia_url | nations_of_origin (→ territories, by record ID), subdivisions (→ territories or subdivisions, by record ID; raw IDs kept), speakers_recorded (→ videos), lexicon_source (→ lexicons), lexicon_target (→ lexicons), external_resources (→ resources) |
| `territories` (→ `territories` or `subdivisions`) | iso_3166_code | nation (→ territories, single, by record ID) |
| `videos` | video_title, video_description, video_license, license_link, public_status, dropbox_link, wikimedia_commons_link, youtube_publish_date, youtube_id, youtube_link, video_thumbnail_v2, metadata | featured_languages (→ languages) |
| `captions` | creator, file_url | source_video (→ videos), source_language (→ languages) |
| `lexicons` | dropbox_link, external_link | source_languages (→ languages), target_languages (→ languages) |

### Dry-run mode

Send `X-WT-Dry-Run: 1` to execute all read-only steps (post lookup, post_object title resolution) without making any database writes. The response includes `would_write` — the exact meta values that would have been written.

Use dry-run to validate a new Make.com payload shape against staging or production before enabling live writes. The `dry_run` SetVariables field in every Make.com scenario controls this. Set it to `0` for live operation.

### Logging

The plugin writes structured log entries via `class-logger.php`. Log output goes to the standard PHP error log, visible in:
- **GreenGeeks:** cPanel → Logs → Error Log
- **Local:** `php_error.log` or the MAMP logs directory

Log format: `[wt-sync] {level}: {message}`

---

## WordPress Application Passwords

The Videos scenario uploads thumbnails directly to the WordPress media library via the WP REST API (`POST /wp/v2/media`). This requires a WordPress **Application Password** (separate from the `X-WT-Sync-Key` used by the sync endpoint).

Application Passwords are created at: WordPress Admin → Users → Edit User → Application Passwords.

In Make.com, the Application Password is stored as a **basicAuth keychain** (username = WordPress username, password = Application Password). It is referenced in the `basicAuthKeychain` parameter of the `http:MakeRequest` media upload module.

The sync endpoint (`X-WT-Sync-Key`) and the media upload Application Password are **independent credentials** — rotating one does not affect the other.

---

## Key Rotation

### Rotating `WT_SYNC_API_KEY`

1. Generate a new key (e.g. `openssl rand -hex 32`)
2. Update `wp-config.php` on production (and staging if applicable): `define( 'WT_SYNC_API_KEY', 'new-key' );`
3. In Make.com, update the keychain that holds `X-WT-Sync-Key` for each affected scenario instance (staging and production are separate keychains)
4. Verify by running a scenario manually in dry-run mode and confirming a 200 response

### Rotating the WordPress Application Password (media upload)

1. In WordPress Admin → Users → Edit User → Application Passwords, revoke the old password and generate a new one
2. In Make.com, update the basicAuth keychain used by the Videos scenario's media upload module (M27)

---

## WP-CLI Backfill

When new CPT sync scenarios go live, existing WordPress posts don't yet have `_airtable_record_id` stamped. Without it, the upsert falls back to title matching, which is fragile. The backfill stamps `_airtable_record_id` on existing posts using a CSV export from Airtable.

**Process:**

1. Export the Airtable table as CSV with two columns: `identifier` (post title) and `record_id` (Airtable record ID)
2. Run the WP-CLI importer:

```bash
wp --require=../temp/importer/acf-importer.php acf-import import-csv \
  --file=../temp/importer/data/airtable-ids.csv \
  --post-type=languages \
  --key=identifier \
  --fields=_airtable_record_id \
  --log-file=../temp/importer/logs/airtable-ids.txt \
  --delimiter=, \
  --field-types=text
```

Replace `--post-type` with the target CPT. `--field-types=text` is required for underscore-prefixed meta keys (writes via `update_field()`).

**Production backfill results (2026-03-01):**

| CPT | Stamped | Not found |
|---|---|---|
| languages | 8,088 | 2 (`wyim`, `wyug` — absent from WP) |
| videos | 1,853 | 3 (2 HTML-entity title encoding artifacts; 1 post-export new record) |
| captions | 257 | 60 (absent from WP) |
| lexicons | 20 | 130 (absent from WP — only 22 of 152 Airtable lexicon records had WP posts) |

**"Not found" does not mean data loss.** When Make.com next triggers on a not-found record, the upsert falls back to title match and then creates a new WP post if no match is found.

**But the gap does not close organically, and bulk-touching can widen it.** Measured 2026-10-04: an Airtable edit stamped about 40 video records within two minutes. The sync wrote 29 and silently dropped 11, which were never retried — one of them had been diverged for 738 days. `TriggerWatchRecords` tracks a cursor over the `last_modified` field; once a run hits its per-run record cap the cursor advances past that timestamp, and every record sharing it falls behind permanently. Raising the cap lowers the odds without removing them, because any batch larger than the cap straddles the cursor the same way.

Treat bulk-touching as a way to *trigger* a sync, never as proof that one happened. Verify afterwards by comparing field values — see the data integrity check in `plan.md` §6.2. Comparing `last_modified` against `post_modified` does not work: automation and formula churn bump `last_modified` constantly (843 and 602 video records on two days in April 2025), which reports most of the archive as diverged when almost none of it is.

---

## Record Gaps

Some Airtable records have no corresponding WordPress post. This is expected for CPTs where data was added to Airtable after the initial WP import, or where the old Make.com scenarios never synced them.

The new sync infrastructure handles gaps correctly: on first trigger, the upsert creates the WP post. Once created, `_airtable_record_id` is stamped and subsequent syncs use the stable ID path.

This covers records that are *absent*. It does not cover records that exist with stale values — a record can be present, carry its `_airtable_record_id`, and still hold field values years behind Airtable if the write that should have updated it was dropped. As of 2026-10-04, 8 video records are `Public` in Airtable and `Processing` in WordPress, which gates released oral histories behind a processing notice on the public site.

The lexicons CPT has the largest gap: as of 2026-03-01, 130 of 152 Airtable lexicon records had no WP post. These will be created progressively as records are modified or force-touched.

---

## Troubleshooting

**Scenario runs but post is not updated:**
- Check Make.com execution log for the HTTP response from the sync endpoint
- 401: `X-WT-Sync-Key` is wrong or the keychain is out of date
- 503: `WT_SYNC_API_KEY` is not defined in `wp-config.php`
- 400 with `wt_sync_unsupported_post_type`: the `post_type` in the URL does not match a key in `field-maps.php`
- 400 with `wt_sync_empty_payload`: the request body was empty or not valid JSON

**Post is created instead of updated (duplicates):**
- The post does not yet have `_airtable_record_id` stamped. Run the WP-CLI backfill, or wait for the sync to self-correct after the first run (which will stamp the ID).
- The `airtable_id` field in the Make.com payload is empty. Check the Airtable trigger module — the record ID field (`id`) must be mapped to `airtable_id` in the HTTP body.

**Videos scenario fails at media upload (M27) with 403:**
- The WordPress Application Password keychain in Make.com is stale. Re-enter the credentials.

**Videos scenario fails at media upload with "not allowed to upload this file type":**
- The `contentTypeValue` expression is returning an unrecognised MIME type. Check `1.'Raw Thumbnail'[].type` in the Make.com execution log.

**post_object field not resolving (Field_Resolver error in logs):**
- The title sent from Make.com does not exactly match any WP post title in the target CPT. This is usually a subscenario data mismatch in Captions, or a stale Airtable computed field value. Check the Airtable record and the WP post title directly.

**Trigger not firing on modified records:**
- The Airtable table must have a `LAST_MODIFIED_TIME()` formula field, and that field name must match the `triggerField` value in the Make.com trigger module. Lexicons uses `last_modified`; verify the field exists in Airtable.

---

## Retired Infrastructure

### integromat-connector (old sync plugin)

The `integromat-connector` WordPress plugin handled the old Make.com → WordPress write path. It exposed REST endpoints that Make.com called using the `wordpress:createMediaItem` and related modules. These paths were invalidated by the PHP 8.2 upgrade and have been replaced by `wt-airtable-sync`.

The old Make.com scenario instances (v1) were disabled on 2026-03-01, and the sync scenarios no longer use the `integromat-connector` write paths.

**The plugin is still installed and still serves one scenario.** The Make scenario **Import External Resources** (ID 187045, active, runs daily) uses the Make WordPress app, which goes through the plugin. It watches Airtable records whose Identifier matches `^w?[a-z]{3}_\d{8}_\d+$` and whose `moderation_status` is "Approved", searches WordPress for a matching resource post (`wordpress:searchPosts`), then updates it (`updatePost`) or creates it (`createPost`), and posts to Slack. It writes to production through the Make connection "Production | wikitongues.org". Retiring the plugin depends on moving this scenario onto `wt-airtable-sync`.

### post-object-helpers.php

`wp-content/themes/blankslate-child/includes/post-object-helpers.php` (and the duplicate at `includes/post-object-helpers.php`) was the handler for the old sync pattern. The old workflow wrote `_WT_TMP_{field_name}` staging keys to `wp_postmeta` with raw Airtable title strings, then called `handle_post_object()` to resolve them to WP post IDs.

Both this function and the `_WT_TMP_*` keys are now retired:
- All 3,376 `_WT_TMP_*` rows were deleted from `wp_postmeta` on 2026-03-01
- `post-object-helpers.php` (both copies) and the `WT_REST_Posts_Controller` class that called it were deleted on 2026-03-05 (PR #520)

### _WT_TMP_* postmeta keys

These were temporary staging keys written by the old Make.com scenarios. They have been fully cleaned up. No new keys of this pattern are written by any active code path.

---

## Deferred Work

- **`resources` CPT** — deferred from the initial sync rollout. Airtable has 204 resources records but WordPress has ~907 `resources` posts, suggesting significant data divergence. Requires reconciliation before sync can be enabled safely. See `plan.md` (Data quality & Airtable) and `docs/local_docs/make-audit-findings.md` § F3 (local only, not committed).
- **Airtable table bloat** — the Videos table has 188 fields, most computed or lookup. The correct long-term architecture is to resolve linked records in Make.com subscenarios (as Captions already does), then delete the Airtable computed columns. Do not add more Airtable lookup fields to support sync.
- **Writing-system and genealogy terms** — the languages map writes the legacy text fields `writing_systems` and `linguistic_genealogy`, but templates and archive filters read the `writing-system` and `linguistic-genealogy` taxonomies, which only the February 2026 migration populated. Languages edited since keep stale terms, and languages created since have none. The fix, mapping these payloads to terms (split on commas, `wp_set_object_terms()`), is in `plan.md` (Data quality & Airtable).
- **Deletion propagation** — when a record is deleted in Airtable, no event fires to WordPress. The recommended approach is a soft-delete convention (set `post_status` to `trash` in Airtable before deleting the record) for the sync to propagate. A hard-delete endpoint (`DELETE /wp-json/wikitongues/v1/sync/{post_type}?airtable_id={id}`) is not yet implemented.
