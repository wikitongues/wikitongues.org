# Content Model

Every post type and taxonomy on wikitongues.org: what it holds, where it is authored, how it reaches the page, and what to watch for when changing it.

Field definitions live in `wp-content/themes/blankslate-child/acf-json/` (one JSON file per field group). Registrations live in `includes/taxonomies/`, one file per post type. Redirects live in `includes/template/router.php`.

## Table of Contents

- [Where content is authored](#where-content-is-authored)
- [Post types at a glance](#post-types-at-a-glance)
- [Taxonomies](#taxonomies)
- [The archive: languages, videos, captions, lexicons, resources](#the-archive-languages-videos-captions-lexicons-resources)
- [Territories and regions](#territories-and-regions)
- [Fellows](#fellows)
- [People](#people)
- [Documents and document files](#documents-and-document-files)
- [Financials (Form 990s)](#financials-form-990s)
- [Smaller types](#smaller-types)
- [Editorial content](#editorial-content)
- [Options pages](#options-pages)
- [Search, REST and redirects](#search-rest-and-redirects)
- [Changing the content model safely](#changing-the-content-model-safely)
- [Known data issues](#known-data-issues)
- [History](#history)

---

## Where content is authored

| Source | Post types | How it reaches WordPress |
|---|---|---|
| **Airtable** (the archive base) | `languages`, `videos`, `captions`, `lexicons` | Make.com watches for changed records every 15 minutes and posts them to `wt-airtable-sync`, which maps and writes the fields. **Edit these in Airtable, not WordPress**: the next sync overwrites WordPress edits. See [airtable-sync.md](airtable-sync.md). |
| **Airtable and Google Docs** (the Language Rights base) | `rights_reports` and the `rights_region` taxonomy | No sync. `wp wt rights export` builds a tagged release file and `wp wt rights import` writes it, local → staging → production. **Edit the Docs and Airtable, never these posts.** See [language-rights.md](language-rights.md). |
| **One-time imports** | `resources`, `territories` and the `region` taxonomy | Imported once, not synced. Resources came from the retired Make v1 scenarios; territories from a WP-CLI script. Edit in WordPress. |
| **WordPress** | Everything else: `fellows`, `people`, `documents`, `document_files`, `form_990`, `events`, `careers`, `faq`, `partners`, `blog`, pages | Authored in the admin. |

The download gateway's contacts (`wp_gateway_people`) are not content and not part of this model. See [download-gateway.md](download-gateway.md).

---

## Post types at a glance

| Post type | What it is | Public page | Template | REST |
|---|---|---|---|---|
| `languages` | A language profile (8,000+) | `/languages/{iso-code}/` | `single-languages.php` | Yes |
| `videos` | An oral history (1,800+) | `/videos/{slug}/` | `single-videos.php` | Yes |
| `captions` | A caption file for a video | None: redirects to its video | — | Yes |
| `lexicons` | A word list between languages (no longer listed on language pages) | None: redirects to its source language | — | Yes |
| `resources` | An external resource about a language (no longer listed on language pages) | None: redirects to its language | — | Yes |
| `territories` | A country or territory | `/territories/{region}/{territory}/` | `single-territories.php` | Yes |
| `subdivisions` | A part of a nation with no ISO code (Hawaii, Oaxaca) | None yet (nested route planned) | None | No |
| `fellows` | A Revitalization Fellow | `/fellows/{slug}/` | `single-fellows.php` | Yes |
| `people` | Staff, board, advisors, volunteers | None: redirects to the staff page | Sections of `template-people.php` pages | **No** |
| `documents` | A downloadable resource, such as a toolkit guide | `/documents/{slug}/` | `single-documents.php` | Yes |
| `document_files` | One version of a document (language, format) | None | Downloaded through the gateway | No |
| `form_990` | An annual IRS filing | Listed at `/financials/` | `archive-form_990.php` | **No** |
| `events` | An event | None: redirects to `/events` | `events-page.php` lists them | Yes |
| `careers` | A job or volunteer opening | `/careers/{slug}/` | `single-careers.php` | Yes |
| `faq` | A question and answer | None: redirects to `/about/faq/` | `faq-page.php`, the `[faqs]` shortcode, FAQ gallery rows | Yes |
| `partners` | A partner organization | None: redirects home | `[partners]` shortcode, `template-about-partners.php` | Yes |
| `blog` | A blog post | `/blog/` and `/blog/{slug}/` | `archive-blog.php`, `single-blog.php` | Yes |
| `rights_reports` | A country report from the Language Rights report | `/language-rights/report/{country}/`; a visitor who can't read it is redirected (302) to its region | `single-rights_reports.php`, rendered from the `_rights_report` meta | **No**: unreleased reports are embargoed |

Archive URLs mostly redirect; see [Redirects](#redirects).

---

## Taxonomies

| Taxonomy | Attached to | Holds | Public URLs | Notes |
|---|---|---|---|---|
| `region` | `territories` | Two levels: continents, then sub-regions | `/territories/{region}/` (`taxonomy-region.php`) | Continent pages include their sub-regions' territories |
| `writing-system` | `languages` | Latin, Arabic, Unwritten… | None; used as the `?writing_system=` filter on `/languages/` | See [Known data issues](#known-data-issues): not kept in sync with Airtable |
| `linguistic-genealogy` | `languages` | Language families | None; used as the `?genealogy=` filter | Same issue |
| `fellow-category` | `fellows` | Program categories | `/fellow-category/{term}/` (`taxonomy-fellow-category.php`) | Registered in ACF (`taxonomy_6708065ac1b54.json`), not PHP. The bare `/fellow-category/` redirects to the first term. |
| `people-type` | `people` | Board Member, Staff, Volunteer, Advisor; Donor planned | None, deliberately | Drives page sections; see [People](#people) |
| `career_type` | `careers` | Kinds of opening | `/career-type/{term}/` | |
| `rights_region` | `rights_reports` | The seven publishing regions; term meta `release_status` (upcoming, embargoed, released), `release_date`, `order`, `nations`, `forthcoming`, `overview` and `overview_hash` (the region Doc), `status_log` (who changed the status, last 20) | `/language-rights/report/{region}/` (`taxonomy-rights_region.php`) | A region's status sets its reports' post status: draft, private (readable by the `press` role) or publish. Set it in Language Rights Reports → Releases or with `wp wt rights status`. The edition's front matter is the option `wt_rights_front_matter` |
| `faq_category` | `faq` | FAQ groupings | `/faq-category/{term}/` | |

WordPress's own categories and tags are also registered for `languages`.

---

## The archive: languages, videos, captions, lexicons, resources

These are the documentation archive. The first four are synced from Airtable; the field map is in [airtable-sync.md](airtable-sync.md#field-maps).

### Languages

- **Identity.** A language's `post_title` and slug are its ISO 639-3 code (`nch`); its display name is `standard_name`. A slug that doesn't match the ISO code serves the wrong content: 19 languages did in February 2026 (the `wblu`/`blu` fix in the [archive](plan-archive.md)). Other identifiers: `iso_code`, `glottocode`, `autonym`, `alternate_names`, `egids_status`, `olac_url`, `wikipedia_url`, `wikipedia_editions`, `wikipedia_description`.
- **Geography.** Two links to territory posts and one list of subdivisions. `nations_of_origin` (post_object, multiple, one-way) holds the countries a language is original to; the Airtable sync fills it from the language's Nation of Origin, sent as Nations record IDs and matched to each territory's stamped `_airtable_record_id` (names still resolve by exact title). `subdivisions` (post_object, multiple) links the parts of a nation the language comes from (Guam, Hawaii), synced from Airtable's Subject [Territories] by record ID: ISO-coded places are `territories` posts, the rest `subdivisions` posts (see below). The raw record IDs are kept in `_subdivision_record_ids`. Nothing displays it yet; its readers will be the territory pages and the maps ([plan 6.8](../plan.md#68-language-geography-across-airtable-make-and-wordpress), [maps.md](maps.md)). `territories` (post_object, bidirectional with each territory's `languages`) holds everywhere it is spoken; it came from a one-time import in February 2026 and is not synced. Territories also carry `official_languages`. Read nations of origin through `wt_language_origins()` (`includes/template/language-origins.php`), which also reads not-yet-migrated text. The language page lists both under a "Where it’s spoken" heading, above the map: "Territories of origin", then the other territories as "Also spoken in" (or "Spoken in" when there is no origin).
- **Classification.** The `writing-system` and `linguistic-genealogy` taxonomies are what templates read. The legacy text fields `writing_systems` and `linguistic_genealogy` are what Airtable still writes.
- **Related content.** `speakers_recorded` (videos), `lexicon_source` and `lexicon_target` (lexicons), `external_resources` (resources). Counts are cached in `{field}_count` post meta for sorting the admin list.
- **Page.** `single-languages.php`: the sidebar, then galleries of videos, fellows and "other languages from" each territory the language is linked to.
- **Summary.** Under the name, the sidebar shows a summary built from the fields at render time (`includes/template/language-blurb.php`), e.g. "Emilian, original to Italy, is a dormant Indo-European language written with the Latin script." Nothing is stored. `wt_language_facts()` reads the fields into a plain array, and `wt_language_blurb()` turns it into prose and is unit-tested (`tests/unit/LanguageBlurbTest.php`). The page prints `wt_language_blurb_html()`: the same prose with the places, families and scripts it names linked (to territory pages, and to the language archive filtered by `genealogy` or `writing_system`). The links come from `wt_linked_text()` (`includes/template/linked-text.php`), the theme's **linked description** component: plain text plus a label → URL map, each label linked once at its first whole-word match, longest first, never inside the subject's own name (`tests/unit/LinkedTextTest.php`). Each phrase is optional and drops out when its field is empty, and the summary is hidden when only the name is known. Wording that depends on a value is kept in lookup tables in that file:
  - which EGIDS levels are described (6a–10; levels 1–5, "More data needed" and the rest are left out)
  - genealogy terms that aren't families ("Sign language", "Language isolate", and others; "Unclassified" is dropped)
  - scripts that aren't named as a script (Braille, and "Unwritten", which becomes "with no established writing system")
  - country names that take "the"

  After the first sentence come the endonyms (`autonym`), as "In the language itself, it is called …". They keep their bracketed romanization ("भोजपुरी (Bhōjpurī)"), and an endonym that only repeats the standard name is skipped. It shows at most 3 endonyms, 3 alternate names and 5 extra territories. Alternate names already given as the name or an endonym aren't repeated, and a name marked `(pej.)` is never featured. To add a source such as a Wikipedia extract or speaker population, add a key to the facts array and one phrase builder.

### Videos

- **Fields.** `featured_languages` (languages), `video_title` / `video_custom_title`, `video_description`, `video_license` / `license_link`, `youtube_id` / `youtube_link` / `youtube_publish_date` (the page embeds YouTube), `video_thumbnail_v2` (an attachment Make uploads), `metadata` (a group).
- **Status.** `public_status` is Public, Processing or Private. Only Public videos show file downloads; the other two show a plain message.
- **Downloads.** `dropbox_link` and `wikimedia_commons_link`, both routed through the [download gateway](download-gateway.md).
- **Captions.** The page lists captions whose `source_video` points at it.
- **Editorial block.** Every video page shows one shared editorial block, configured under Videos → Video Settings (#621).

### Captions, lexicons, resources

| Type | Key fields | Notes |
|---|---|---|
| `captions` | `source_video`, `source_language`, `creator`, `file_url` (Dropbox) | Downloadable through the gateway. `source_video` is stored serialized, so queries match it with `LIKE '"{id}"'` (#562). |
| `lexicons` | `source_languages`, `target_languages`, `dropbox_link`, `external_link` | Not shown on language pages since Nov 2026. Only 22 of 152 Airtable lexicons had WordPress posts in March 2026; the rest appear as their records are next edited. |
| `resources` | `resource_title`, `resource_url`, `resource_language`, `resource_description`, `moderation_status` | **Not synced.** WordPress holds about 907 posts against 204 Airtable records; reconcile before syncing (plan: Data quality). |

---

## Territories and regions

Territories arrived in February 2026 (#445, #491) and give the archive a geographic entry point.

- **URLs.** `/territories/` lists all territories (`archive-territories.php`, filterable with `?region=`). `/territories/{region}/` is a region page, and `/territories/{region}/{territory}/` a territory. Custom rewrite rules in `territories.php` build these, and the permalink uses the territory's first `region` term.
- **Fields.** `endonym`, `languages`, `official_languages`, `wikidata_id`, `region`.
- **Source.** A one-time WP-CLI import (`temp/territories/import-territories.php`, not committed) built the continent → sub-region hierarchy and the territories. Nations are not synced; they carry their Airtable Nations record ID, stamped once with `wp wt stamp-airtable-ids`. Places below a nation are synced from Airtable's Territories table (`/sync/territories`, see [airtable-sync.md](airtable-sync.md#territories)): an ISO-coded one (Guam, Greenland) is a `territories` post, new ones starting as drafts until they get a region; any other is a `subdivisions` post. Both carry `nation` and `iso_3166_code` (ACF group "Place: Airtable geography").
- **Subdivisions.** The `subdivisions` post type (`includes/taxonomies/subdivisions.php`) holds the parts of a nation that have no ISO code. It is not public: no archive, no search, no menus, listed in admin under Territories. Its public view, nested under the nation, is planned in 6.8 phase B.
- **Pages.** Territory and region pages show a fellows gallery and a languages gallery, each linking to a filtered archive. Continent pages aggregate every sub-region. Territory and sub-region pages also show a wt-maps locator map ([maps.md](maps.md#territory-and-region-pages)); continents don't yet.
- **Names.** `wt_prefix_the()` adds "the" where English needs it ("the Bahamas", "the Americas").
- **Languages on a territory.** The territory page's languages gallery and the `/languages/?territory=` archive list languages whose `nations_of_origin` includes the territory (`wt_origin_gallery_filter()` in `includes/template/language-origins.php`, #675). They no longer read the territory's `languages` relationship, the mirror of the February 2026 `territories` copy, so that field can later become "also spoken in" without emptying these pages. Subdivisions such as New Caledonia or Hong Kong list nothing until the subdivision level is synced: Airtable gives those languages the nation (France, China) as their origin.
- **Performance.** Some territories list hundreds of languages (India: 403). The origin lookup is a quoted-ID `LIKE` on `nations_of_origin`, about 0.4 s on production; the cost of a long list is rendering its cards (France's 90-language archive took about 9 s on 2026-11-18). Continent fellows queries are the other known hot spot (#533).

---

## Fellows

- **Fields.** `first_name`, `last_name`, `fellow_year` (the cohort), `fellow_language` and `fellow_language_preferred_name`, `fellow_category` (the `fellow-category` taxonomy), `fellow_territory` (one or more territories), `fellow_location`, `fellow_banner` (a group, which also holds the headshot), `fellow_testimonial`, `testimonial_link_back`, `marketing_text`, plus the shared **Global: Social Links** group.
- **Pages.** `single-fellows.php` renders the fellow's own editorial content, plus shared "about the fellowship" copy from the **Global: Fellowship** options page. The archive redirects to `/revitalization/fellows` unless filtered by `?territory=` or `?region=`.
- **Category pages.** `taxonomy-fellow-category.php` renders the term's own banner fields, then the fellows gallery, then the term's editorial content (#620). `wp wt migrate-fellow-category-banner` moved existing banners into that shape.
- **Territory links.** `fellow_territory` makes fellows show up on territory and region pages. It is a multi-select and stores a serialized array even with one country: the territory and region queries match `"<id>"` with `LIKE`, so a bare ID would drop the fellow from those pages.
- **Fellow stats.** `wt_get_fellow_stats()` counts published fellows and the distinct published territories they list. It is cached in the `wt_fellow_stats` transient, which is cleared when a fellow or territory is saved or deleted, or `fellow_territory` changes. The Donate page's Stats Band reads it.

---

## People

**One record per human, typed by taxonomy.** The `people` post type (renamed from `team` on 2026-09-09, #622) is the organization's registry of the people behind it. A person holds one or more `people-type` terms (Board Member, Staff, Volunteer, Advisor), so a board member who also donates stays one record.

- **Fields.** `people_type` (a picker for the taxonomy), `leadership_title`, `contributor_location`, `languages`, `profile_picture`, `bio`, plus **Global: Social Links** (email, website and six social platforms).
- **Reading types.** Use `get_the_terms( $id, 'people-type' )`. **`get_field( 'people_type' )` returns null by design:** the ACF field runs with `load_terms` and `save_terms` on, and in that mode ACF drops its own meta so the taxonomy stays the only source of truth.
- **Pages.** The Board, Advisors and Staff pages share `template-people.php`. Each people section is a `gallery_layout` row in the page's editorial content, either filtered by type or hand-picked, and rendered wide or as a grid. A new people page needs no deploy. The banner comes from the page's `people_banner` field. The Partners page is separate, and still a draft.
- **Locked down.** `show_in_rest => false`, `exclude_from_search => true`, `has_archive => false`, and `people-type` is non-public. Singles redirect to `/about/staff-and-volunteers/`. Before this, `/wp-json/wp/v2/team` publicly listed all 52 people. Keep it this way before donor records exist.
- **Donors (next).** Donors will be a `people-type` term. The work needs a per-person flag that keeps a donor off the Donors page while still counting them ("N anonymous supporters"). This replaces the separate Donors post type the roadmap once specified. See [plan.md](../plan.md).
- **Not gateway contacts.** Download contacts live in `wp_gateway_people`, a different thing. A donor might plausibly appear in both.
- **Modelling limits.** `leadership_title` holds the role at Wikitongues for staff and board but the outside affiliation for advisors, and there is only one per person. Board order is alphabetical unless that section's *Order By* is set to *Selection order*.
- **Migration.** `wp wt migrate-people` (dry run by default; `--execute` to write) retyped the posts, derived types from the old page lists, and seeded each page's sections. `/team` and `/team/*` redirect to the staff page. The old list fields (`board_members`, `staff_members`, `interns_and_volunteers`, `team_banner_*`) remain on the three pages until swept.

---

## Documents and document files

A **document** is a resource page; **document files** are its downloadable versions.

| | `documents` | `document_files` |
|---|---|---|
| Is | The resource: title, thumbnail, editorial content, CTA text | One version: a language and format of the file |
| Fields | `selected_file` (the default version), `file_cta` | `parent_download` (its document), `version`, `version_date`, `language` (a language post), `format`, `file` |
| Public | `/documents/{slug}/`; the archive redirects to `/revitalization` | Not public; downloaded through the gateway |

- **The page.** `single-documents.php` shows the description, a banner with a download button for the selected file, a versions table that visitors can filter by language, and an invitation to help translate (a `mailto:` link to hello@wikitongues.org, #606).
- **Downloads.** Every download goes through the gateway (#598). Banners and editorial card blocks that point at a document download its `selected_file` (see [download-gateway.md](download-gateway.md#where-download-links-appear)).
- **Admin.** The `selected_file` picker only offers the document's own files. The document files list has sortable version, language and format columns.

---

## Financials (Form 990s)

`form_990` replaced the monthly `reports` post type on 2026-09-11 (#630).

- **Entries.** An admin adds one per filing: a **title**, which is the link text (for example "2023 Form 990"), the `tax_year`, which sets the order, and the PDF (`form_990_file`). Use the public-disclosure copy, with Schedule B contributor names and addresses removed.
- **Page.** `/financials/` (the post type's archive) lists every filing, newest tax year first, each linking straight to its PDF with the file size. The footer links to it beside the Candid seal.
- **Hidden elsewhere.** Entries have no page of their own (singles redirect to the archive). The type is not `public`, so it stays out of search, sitemaps and menus, and it has no REST route.
- **Not gated.** Filings link to the media library directly, not through the download gateway (decided 2026-09-11).
- **Raw meta.** The template reads `tax_year` and `form_990_file` with `get_post_meta()` rather than `get_field()`, so it renders even where ACF's reference meta is missing.
- **Redirects and leftovers.** `/reports` and `/reports/*` redirect to `/financials`. The eight old report posts, their attachments, and the database copy of their ACF group remain until deleted.

---

## Smaller types

| Type | Fields | Notes |
|---|---|---|
| `events` | `event_datetime`, `event_timezone`, `event_location`, `event_description`, `event_registration_link` | `events-page.php` lists upcoming and past events; singles redirect there |
| `careers` | `location`, `deadline`, `team_description`, `role_description`, `requirements`, `compensation`, `application` | Listed by galleries on `template-careers.php` and the staff page; typed by `career_type` |
| `faq` | Post content | Grouped by `faq_category`; shown by the `[faqs]` shortcode and `faq-page.php` sections |
| `partners` | `partner_logo`, `partner_website`, `partner_email`, `partner_bio`, `partner_type` | Shown by `[partners]` and `template-about-partners.php`; no public singles |
| `blog` | Post content | `/blog/`; most writing still lives on Medium and Substack |

---

## Editorial content

Most pages are composed in the admin from one flexible-content field, `main_content`, defined in **Global: Editorial page** (`group_678fbe627d614.json`) and rendered by `modules/editorial-content.php`.

| Layout | Renders |
|---|---|
| `text_layout` | Rich text |
| `banner_layout` | A page banner |
| `gallery_layout` | A gallery of any post type, filtered or hand-picked (see [gallery.md](gallery.md)) |
| `video_layout` | An embedded video |
| `testimonials_layout` | A testimonial carousel |
| `link_group_layout` | A group of links |
| `block_layout` | A card or navigation block. Its link type Download (and the secondary button on document links) downloads a document through the gateway. Cards lay out by count: one to three sit centred in a row, four scroll sideways, five or more wrap into a three-column grid. |

**Where it's available:** default pages, `template-editorial.php`, the revitalization home, fellows and toolkit templates, `template-archive-success.php`, `template-people.php`, fellows and documents singles, fellow-category terms, and the Video Settings options page. `editorial-content.php` reads the current page by default; a caller can set `$editorial_source` to render another source, as video singles do with the options page.


### Donate page

`/donate` uses `template-donate.php`, which renders editorial `main_content` like the homepage. Seven layouts in **Global: Editorial page** are donation blocks, and any editorial page can use them. Their templates are in `modules/flexible-content/`, and their helpers in `includes/template/donate-content.php`.

| Layout | Renders |
|---|---|
| `donate_hero_layout` | Headline, trust signals and the gift box (`modules/donate/gift-box.php`). Its `id="give"` is the target for "#give" links |
| `stats_layout` | Stats, each a live count (fellows, countries fellows come from, archive languages, archive countries) or typed text, with an optional prefix ("Up to") and a label |
| `numbered_list_layout` | A heading and numbered columns. `{languages}` prints the live count, and the first one on a page is the hero's `#where` target |
| `stories_layout` | Fellow stories that pick fellow posts: the first large, the rest as cards. Name, language, location, year and headshot come from the fellow; the header and copy can be overridden. Shows headshots by default; a fellow without one, or the block with Display Photos off, shows the language name instead |
| `give_now_layout` | A one-time pitch beside a dark monthly box, each with a link CTA |
| `faq_accordion_layout` | FAQ posts as an accordion, the first open (fields mirror the FAQ page's `faq_layout`) |
| `closing_cta_layout` | A large headline, a CTA and an optional share button |

- **Launch content.** Until the Donate page saves `main_content`, `wt_donate_default_value()` (on `acf/load_value`) loads `wt_donate_default_blocks()`, both on the page and in the admin form, so no migration seeds it. The template reads the field by key (`$editorial_field` in `editorial-content.php`), because `have_rows()` with a name finds only saved fields. Saved blocks always win.
- **FAQ posts.** The launch FAQ block picks FAQ posts by title. `wp wt create-donate-faqs --execute` creates the four that don't exist yet; run it on each environment before the page is first saved.
- **Editor conventions.** In headers and the first story's copy, `*asterisks*` mark the hand-drawn highlight or underline (`wt_donate_marked()`).
- **Checkout.** With a **Fundraise Up Campaign ID** in the hero's gift box, the box shows once/monthly and three preset amounts per frequency, and links with Fundraise Up's `?form=` URL parameters. Without one, it shows the **Checkout Link**. The other CTAs are link fields; with a campaign, paste Fundraise Up's campaign links into them.
- **Retired groups.** `group_6735ff7970d17` (the 2024 fundraiser fields) and `group_6377eeeba994d` (a 2022 Donate group that existed only in the database) are kept as inactive JSON, so their database copies no longer show on the page.
---

## Options pages

| Options page | Holds |
|---|---|
| General Options | Logos, address and contact details, the site-wide alert banner, and the analytics header script (Google Tag Manager) |
| Newsletter | The Mailchimp form settings and copy |
| Custom Search | Settings from an earlier Airtable-backed search |
| Airtable Links | The base, table and view IDs behind the "View in Airtable" button on synced posts |
| Global: Fellowship | The "about the fellowship" copy shown on fellow pages |
| Global: Video Settings | The shared editorial block on video pages |
| Settings → Download Gateway | Gate policies, follow-up forms, the webhook URL and retention ([download-gateway.md](download-gateway.md)). Not ACF |

Options live in the database, so each environment has its own values, and a production → staging sync overwrites staging's.

---

## Search, REST and redirects

### Search

- **Site search** (`?s=`, `search.php`) works out what the query names with a resolver over the **search index**, `wp-content/uploads/typeahead/search.json` (plan 3.3). The index holds every public language, territory, region, family (`linguistic-genealogy` term), fellow and video, except videos whose `public_status` is Private. Each row keeps its display name, plus folded copies of its name, identifiers (ISO code, glottocode, slug) and alternate names; folding drops case, diacritics and apostrophes.
  - **Matching** (`WT_Search_Resolver`), strongest first: exact identifier, exact name, exact alternate name or autonym, prefix, all words (for multi-word queries), then substring (3+ characters). Ties break by kind (language, territory, family, region, fellow, video), then recorded first. The *answer* is the strongest exact match unless another of the same kind ties; a single video matching every word (`jenni finnish`) is also an answer. Under an answer, *Also* lists at most one match per other kind: exact, or a display name starting with the query (`Georgia` → Georgian); never a video. The rules and their example cases are in plan.md 3.3 and `tests/unit/SearchResolverTest.php`.
  - **The results page** (`modules/search/search-page.php` and `search-answer.php`, data from `includes/template/search-page.php`), top to bottom:
    - **Search box:** the archive typeahead (`react_typeahead_shortcode()` with `initial_value`, styled by the `typeahead-band()` mixin it shares with /archive), holding the query.
    - **Answer card** by kind. Descriptions are linked descriptions (`wt_linked_text()`: the language blurb, and the territory, family and region share sentences, `wt_search_place_sentence()` and `wt_search_group_sentence()`). A territory, family or region shows the shared **share bar** (`modules/share-bar.php`). A recorded language shows its featured video (newest Public); a gap language shows the **gap ask**, its copy from the Fundraising admin page (`includes/template/fundraising.php`), tracked by `data-cta-location="search-gap"` and `data-language-slug`. Maps are drawn without links (`interactive` false).
    - ***Also* chips.**
    - ***Hear {language}*:** a videos gallery, one video per speaker.
    - **All results:** one wt-gallery per kind behind tabs. Tabs are links (`?kind=`) that `js/search.js` switches in place; each gallery pages over its own AJAX. Languages render as LanguageTokens (the gallery's `tokens` mode); families and regions, which are terms, as plain links.
    - ***Keep exploring*:** a gallery by place, never family: a language's fellow languages of origin (else its sub-region's), a territory's languages, a region's territories.
    - **Zero matches** show the closest names. A territory or family match never pulls in its languages (#379).
  - **The main query** is still set by `searchfilter()` (`includes/template/search-filter.php`): languages and videos in the resolver's order, with WordPress's own text search dropped so `s` stays set for the title. The page itself reads the resolver.
  - **Events** (data layer, forwarded by GTM): `search_performed` before GTM loads, and `search_result_click` from `js/search.js` for a link inside any `data-search-section` region (answer, also, speakers, list, explore, suggestion); in a gallery the position counts cards on the shown page. Parameters are listed in plan 7.12.
  - **Rebuilds** run a minute after a language, territory, fellow or video is saved or deleted, or a region or family term changes. If the file is missing, search returns nothing and a build is scheduled. By hand: `wp typeahead rebuild-search` (dry run) or `--execute`; a second run reports 0 changes. Code: `wp-content/plugins/typeahead/includes/class-wt-search-index.php` and `class-wt-search-resolver.php`.
- **The typeahead** (header and archive search boxes) searches a separate static index of every published language (it moves to the search index in plan 3.3 step 4), `wp-content/uploads/typeahead/index.json`, in the browser. Each row is `{id, label, identifier, resourced}`: `label` is `alternate_names`, falling back to `standard_name` and then the title; `identifier` is the post slug (the URL); `resourced` means `speakers_recorded` isn't empty. The index downloads on first focus of a search box. A query matches when it's a substring of any comma-separated name or the identifier, with an exact identifier match listed first.
  - **Rebuilds** run a minute after any language is saved or deleted (a batch makes one rebuild), and on first page view if the file is missing. To rebuild by hand: `wp typeahead rebuild` (dry run) or `wp typeahead rebuild --execute`. Every rebuild writes the whole file, so a second run reports 0 changes. Code: `wp-content/plugins/typeahead/includes/class-wt-typeahead-index.php`; plan 7.9.
  - The React app lives in `wikitongues/typeahead`; its build is committed to `wp-content/plugins/typeahead/build`. No credentials belong in that build.
- People, Form 990s and document files never appear in search.

### REST

Public post types are in the WordPress REST API except `people`, `form_990` and `document_files`. Content doesn't arrive through core REST: Airtable data comes through the sync endpoint (`/wikitongues/v1/sync/{post_type}`), and only video thumbnails are uploaded through `/wp/v2/media`.

### Redirects

From `includes/template/router.php`:

| Request | Goes to |
|---|---|
| Archives of `languages`, `videos`, `lexicons`, `resources`, `captions` | `/archive`, unless a supported filter is present (`?territory=`, `?genealogy=`, `?writing_system=` on languages; `?language=` on videos) |
| The `fellows` archive | `/revitalization/fellows`, unless filtered by `?territory=` or `?region=` |
| The `documents` archive | `/revitalization` |
| The `partners` archive and singles | Home |
| A caption, lexicon or resource | Its video or language, or `/archive` if that isn't published |
| An event | `/events` |
| An FAQ | `/about/faq/` (301) |
| A Form 990 | `/financials` |
| A person | `/about/staff-and-volunteers/` |
| `/fellow-category/` | The first fellow category |
| `/team`, `/team/*` | `/about/staff-and-volunteers/` (301) |
| `/reports`, `/reports/*` | `/financials` (301) |
| `/2024-fundraiser` | `/donate` (301) |

Short links live in `includes/template/short-links.php`: `wt_short_links()` maps a top-level path to a page, e.g. `/ai` to `/revitalization/resources/native-language-ai/` (302, so the target can change). They apply only when the path is a 404, and run ahead of WordPress's canonical redirect, which would otherwise guess a nearby post (`/ai` used to land on `/languages/aia/`).

---

## Changing the content model safely

- **ACF field groups** are defined in `acf-json/` but also live in the database. After editing a JSON file by hand, bump its `modified` timestamp so the admin offers to sync. Deleting a JSON file doesn't retire a group; trash it in ACF → Field Groups too.
- **Don't regroup existing fields.** Wrapping existing fields in an ACF group changes their meta keys, so values already stored stop resolving without a data migration. To share a definition across groups, use a location rule, as **Global: Social Links** does, or a Clone field that keeps the original keys.
- **Script data changes.** Put them in idempotent WP-CLI commands under `includes/cli/`, dry run by default (`wp wt …`). Refresh from production first, then run them local → staging → production (see [staging-sync.md](staging-sync.md)). A staging sync wipes whatever a migration wrote there, and re-running the command restores it.
- **Moving an authored page between environments.** Editorial pages live only in the database, so deploys never carry them. Use a content bundle (below) rather than rebuilding the page by hand.

### Content bundles

`wp wt content-export` writes a page, plus every post its ACF fields point at, to a JSON bundle. Those referenced posts are typically the FAQs or testimonials in its galleries. `wp wt content-import` upserts the bundle on another environment (`includes/cli/content-bundle.php`).

- **Portable by design.** The home URL is stored as `{{home}}`, so links written on localhost resolve to the target site. Post references travel as post type + slug, images as their upload path, and terms as taxonomy + slug, and each resolves to the target's own IDs on import.
- **Matched by slug, and the bundle wins.** A post with the same type and slug is updated in place, and its meta is replaced by the bundle's. Admin edits made on the target since the last import are overwritten. Anything unmatched is created. The import is dry run by default and safe to re-run.
- **Nested pages keep their URL.** A child page's parent travels as its path, such as `revitalization/resources`. The parent must already exist on the target; if it doesn't, the import stops before writing anything.
- **Uploads don't travel.** An image whose file isn't in the target's media library is left empty, with a warning. Upload the file there first, keeping the same `YYYY/MM/` path, or set the image in admin afterwards.
- **Keep bundles out of the repo.** Unpublished copy shouldn't land in a public repo. Write bundles to `docs/local_docs/content/` (gitignored). Copy them to the server's home directory, never under `public_html`.

**Export before you sync local.** `tool-sync-db-from-prod.sh` overwrites the local database, including any page that exists only there. Export first, then sync, then re-import locally if you still need it.

```bash
# local
wp wt content-export language-rights --out=docs/local_docs/content/language-rights.json --allow-root
scp docs/local_docs/content/language-rights.json <prod-ssh>:~/content/

# staging, then production (after a dated backup)
wp wt content-import ~/content/language-rights.json                         # dry run
wp wt content-import ~/content/language-rights.json --execute --status=draft --author=<login>
```

`--status` applies only to the bundle's root posts. Referenced FAQs keep their own status, so published FAQs go live at their `/faqs/…` URLs as soon as the import runs. A staging sync wipes an import, and re-running the command restores it.
- **Flush rewrite rules after a URL change.** Adding a post type, archive or slug changes URLs, and deploys don't flush rewrite rules. Open Settings → Permalinks, or run `wp rewrite flush`, on each environment ([deployment.md](deployment.md)).
- **Check pages before removing a template.** Deploys delete files removed from the repo, so a page still assigned to a deleted template falls back to the default layout.
- **New synced fields** go in `wt-airtable-sync/config/field-maps.php` and in the Make scenario's request body.
- **New downloadable types** inherit the gateway's site-wide policy, which is Required on production ([download-gateway.md](download-gateway.md#adding-a-downloadable-content-type)).
- **Multi-value post objects.** ACF stores these serialized (`a:2:{i:0;s:2:"42";…}`), so a meta query must match `LIKE '"42"'` rather than compare numbers.

---

## Known data issues

Tracked in [plan.md](../plan.md) under *Data quality & Airtable* unless noted.

| Issue | Detail |
|---|---|
| Writing systems and genealogies drift | The sync writes the legacy text fields (`writing_systems`, `linguistic_genealogy`), not the taxonomies templates read. Terms reflect the February 2026 migration only, and languages created since have none. |
| Airtable nation names must match territory titles | The sync resolves Nation of Origin names to territories by exact title and skips names that match nothing (logged as errors). Airtable nations carry the WordPress titles since 2026-11-17 (Congo, Macedonia and Vatican State were renamed); rename a nation in both places, or add an `aliases` entry to the field map. |
| Names | Some languages lack a standard name (#53); some use the comma form "Gondi, Southern" (#54). |
| Caption file IDs | Caption file IDs join languages with `,` instead of `+` (#72). |
| Resources diverged | About 907 WordPress posts against 204 Airtable records; not synced. |
| Record gaps | As of March 2026: 2 languages, about 3 videos, 60 captions and 130 lexicons in Airtable had no WordPress post. Each closes when its record is next edited. |
| Continent fellows query | One `LIKE` clause per territory: Asia has 215 (#533). |

---

## History

| When | Change | PRs |
|---|---|---|
| 2026-02 | Territories post type, `region` taxonomy, archive, "the" prefix, fellows ↔ territories | #445, #446, #450–455, #491 |
| 2026-02 | `writing-system` and `linguistic-genealogy` taxonomies replace text filters | #467, #471 |
| 2026-03 | Fellows ACF audit removed four unused fields | #541 |
| 2026-03 | Post type registrations moved to `includes/taxonomies/` and made consistent | #529 |
| 2026-09 | Shared **Global: Social Links** group | #616 |
| 2026-09 | Fellow-category banners from the term's own fields | #620 |
| 2026-09 | Shared editorial block on video pages | #621 |
| 2026-09 | `team` → `people`, typed by `people-type` | #622 |
| 2026-09 | `reports` → `form_990` and `/financials` | #630 |

The full record is in [plan-archive.md](plan-archive.md).
