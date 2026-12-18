# Wikitongues – Website Plan

The live plan for wikitongues.org: what comes next, in order, and the spec for each piece of work. Finished work moves to [docs/plan-archive.md](docs/plan-archive.md); how the finished systems work is documented in `docs/`.

**Docs:** [content model](docs/content-model.md) · [language rights](docs/language-rights.md) · [download gateway](docs/download-gateway.md) · [Airtable sync](docs/airtable-sync.md) · [galleries](docs/gallery.md) · [deployment](docs/deployment.md) · [staging sync](docs/staging-sync.md) · [testing](docs/testing-strategy.md) · [completed work](docs/plan-archive.md)

## Contents

- [Why this work](#why-this-work)
- [How this plan works](#how-this-plan-works)
- [Queue](#queue)
- [Workstreams](#workstreams)
  - [1. Fundraising & donors](#1-fundraising--donors)
  - [2. Pages & storytelling](#2-pages--storytelling)
  - [3. Discovery](#3-discovery)
  - [4. Email capture & engagement](#4-email-capture--engagement)
  - [5. Content model](#5-content-model)
  - [6. Data quality & Airtable](#6-data-quality--airtable)
  - [7. Engineering foundations](#7-engineering-foundations)
  - [8. Membership (blocked on the board)](#8-membership-blocked-on-the-board)
  - [9. Design system & brand](#9-design-system--brand)
- [GitHub issues](#github-issues)
- [Ideas](#ideas)
- [Decided against](#decided-against)

---

## Why this work

Wikitongues documents the world's languages. The website is where that work meets the public: an archive of 8,000+ language profiles, 1,800+ oral histories, territories and fellows, and the place every donation starts.

The product roadmap's working thesis is that **engagement drives donations**. People who explore the archive, finding a language, watching an oral history or downloading a resource, become more likely to give, and to give monthly.

The site has a second job: **proof of the work.** Most of the organization's funding comes from foundations, and funders, press and partners read the site to judge the work. The Language Rights report and Native Language AI serve mostly this job. Both jobs count, and each queue item names the one it serves.

- **Metrics:**
  - North star: monthly recurring donor conversion.
  - Near-term proof: one-time gift conversion.
  - Leading indicator: email capture rate.
- **Order of work:** dated moments first (year-end giving, the Language Rights releases). Then make giving work and visible, with FundraiseUp configuration, the giving page, donor recognition, and pages that tell the story. Then build the surfaces that test the thesis: homepage, maps, search. Then let the data choose what's next.
- **Instrument on day one.** A feature isn't done until its GA4 events fire in DebugView.
- **Sized for a small team.** Ship small and iterate, with minimal copy where copy is the bottleneck. Engineering foundations never block features.

**Outside this repo, and the largest gap between the thesis and the work:** the Mailchimp setup and the post-download nurture emails (roadmap steps 1–5) haven't started. The download gateway has been collecting emails since March 2026 and no email follows up on them, and the Language Rights signup adds the year's biggest batch of subscribers on 10 December. Better discovery only sends more people into a capture step with no follow-up. The minimum, owned outside this repo: a welcome email for Rights subscribers that carries the year-end ask, before 10 December; then the first gateway nurture email (roadmap step 5).

## How this plan works

- **Queue.** *Now* items are committed and run in order; *Next* items wait behind them. Anything in the workstreams that isn't queued is unscheduled.
- **Specs** live in the workstream sections, and queue entries link to them.
- **The product roadmap**, kept outside the repo, holds organization-level strategy: Mailchimp, editorial, the contributor program, and board decisions. This file owns the order of website work.
- **When something ships:** remove it here, add a log entry and index row to [plan-archive.md](docs/plan-archive.md), and make sure the system it built is described in `docs/`.
- **Security specifics**, such as open findings and credentials, stay out of this public file and are tracked privately.

Last reviewed 2026-12-05.

---

## Queue

### Now

| # | Item | Job | Why now | Spec |
|---|---|---|---|---|
| 1 | Year-end giving: a FundraiseUp campaign on the site banner, every donate placement checked, giving-page copy signed off | Donations | Giving Tuesday is 1 December and the year-end push runs to 31 December. The banner holds its own campaign key, so this doesn't wait for 1.1 | [1.2](#12-giving-page-redesign), [site-banner.md](docs/site-banner.md) |
| 2 | GA4 baseline, pulled before the December spikes | Both | Every redesign below needs a 4-week "before", and from 1 December the campaign and the launch distort the numbers | [Why this work](#why-this-work) |
| 3 | Language Rights announcement, 10 December: exporter PR 9 (a schedule-only release), staging rehearsal, white paper PDF, "Background and method" back on the page, Mailchimp tag constant, GTM | Proof | Dated. The project page has been live since 4 December; the first regional release follows on 19 February | [2.2](#22-language-rights-report) |
| 4 | Secret scanning: the stricter PR scan and the private repo (the alert backlog and watchers are admin tasks) | Foundations | Scanning flagged the leaked token in February and nobody saw the alert | [7.10](#710-secret-scanning-act-on-alerts-close-the-gaps) |
| 5 | Browser credential scan | Foundations | Check what visitors actually receive, before each production deploy | [7.11](#711-browser-credential-scan) |
| 6 | Search, step 1: the index and resolver | Donations | Pure data with no design dependency; closes #379 | [3.3](#33-enhanced-search) |
| 7 | Design system, steps 0–3: brand reference, surface ledger, tokens, frame card, once the spec is approved | Donations | The search answer card and the language hero are the frame card | [9](#9-design-system--brand) |
| 8 | Search, step 2: the results page, built on the frame card | Donations | Turn the 91% of languages with no recording into the ask | [3.3](#33-enhanced-search) |
| 9 | FundraiseUp configuration in ACF | Donations | Element IDs out of code, for the frequency test in 1.2 | [1.1](#11-fundraiseup-configuration) |
| 10 | Pages and navigation, with minimal copy | Donations | Contributors' way in: the gap ask in 2.3 and 3.3 links to `/contribute/record` | [2.1](#21-pages-and-navigation) |
| 11 | Donor recognition | Donations | Social proof for the giving page, built on People | [1.3](#13-donor-recognition) |
| 12 | Dynamic homepage | Donations | The first real test of the engagement thesis, measured against #2's baseline | [3.1](#31-dynamic-homepage) |

**Re-ordered 2026-11-28, after an audit** (this replaces the 2026-11-23 note, which said the work had stopped following the order). Dated moments go first: year-end giving and the 10 December announcement. Search's data step is next because it needs no design. The design system's first steps go in before the results page, because the page is built on the frame card. The funnel items (1.1, 2.1, 1.3) and the homepage follow. The biggest gap in the funnel, email follow-up, sits outside this repo ([Why this work](#why-this-work)).

### Specs to write

Nothing is built from these until a spec is approved.

| Item | Why | Spec |
|---|---|---|
| Native Language AI: what the site does for the project's next phase | The project replicates its method with 3–5 more languages, and funders and press will be pointed at the site; the plan had no line for it | [2.4](#24-native-language-ai) |
| Community and learning platform (BuddyBoss, LearnDash) | Raised 2026-11-24 as the next big project. It is membership-shaped, and membership is blocked on the board | [8](#8-membership-blocked-on-the-board) |

### Next

| Item | Spec |
|---|---|
| Video provenance: a public archival record per video (speaker, where and when recorded, terms, publisher, citation), and an archival policy page at `/archive/policy/`. Draft; needs approval. The policy needs no code and can go first; the record is the data that 9's video frame and the video pages need. Step 0, removal requests, shouldn't wait for the queue | [5.7](#57-video-provenance-the-archival-record) |
| Download gateway follow-ups: the anonymization webhook (9b), retention gaps, the mobile email step, consent and cookies, smaller fixes | [4.1](#41-download-gateway-follow-ups) |
| Keep writing-system and genealogy terms in sync from Airtable | [6.1](#61-writing-system-and-genealogy-terms-from-airtable) |
| Operations: server cron, vulnerability monitoring, a third-party plugin audit | [7.1](#71-operations) |
| Native forms to replace the Airtable iframes, plus "report a problem" | [4.2](#42-native-forms) |
| Content cleanups after the People and Form 990 changes | [5.1](#51-content-cleanups) |
| Language geography cleanup across Airtable, Make and WordPress: origins, subdivisions, "also spoken in" | [6.8](#68-language-geography-across-airtable-make-and-wordpress) |
| Move the Import External Resources Make scenario onto wt-airtable-sync, then uninstall integromat-connector | [airtable-sync.md](docs/airtable-sync.md#integromat-connector-old-sync-plugin) |
| Language and territory pages, after search step 2 (draft spec) | [2.3](#23-language-and-territory-pages) |
| Maps: evaluate further ideas (region shading, a world map, two maps per language) | [3.2](#32-maps-further-ideas) |
| GTM: give Native Language AI (live since 2026-11-18) its own `content_type` | [2.1](#21-pages-and-navigation) |
| Audit data-layer event and parameter names, starting with the maps' `input` | [7.12](#712-analytics-event-naming-audit) |

### Blocked on a decision

| Item | Waiting on |
|---|---|
| Membership, and the language passport and gamification built on it | The board's decision on what membership means ([8](#8-membership-blocked-on-the-board)) |
| Academic access to the archive: exports, deposit, and any dataset licensing | A board position on community data rights and a review of the consent forms ([5.7 question 6](#57-video-provenance-the-archival-record)) |

---

## Workstreams

### 1. Fundraising & donors

#### 1.1 FundraiseUp configuration

*Now #9. The campaign banner it once included shipped as the site banner on 2026-11-28 ([site-banner.md](docs/site-banner.md)).*

The FundraiseUp organization ID is hardcoded in `modules/page--head.php`, and a campaign change needs a deploy. Move all FundraiseUp configuration into an ACF options page ("Fundraising").

1. **Options page and fields.**
   - *Default campaign:* `fundraiseup_org_id`, `default_element_id`, `default_campaign_id`.
   - *Active campaign:* `active_campaign_status` (disabled, active or scheduled), `active_campaign_label` (admin only), `active_campaign_id`, `active_campaign_element_id`, `active_campaign_start` and `active_campaign_end`.
2. **`wt_active_campaign()`** in `template-helpers.php`. It returns the active campaign when its status is `active`, or when it is `scheduled` and today falls within its dates, and the default campaign otherwise. Every template reads IDs through it, so none are hardcoded.
3. **Site banner.** A donation-form banner ([site-banner.md](docs/site-banner.md)) stores its own campaign key. Once this lands, a blank code could fall back to `wt_active_campaign()`.

- **Before starting:** find every template and editorial link that opens a FundraiseUp element, so that none stays hardcoded.
- **Instrument:** `campaign_cta_click` (`campaign_slug`, `cta_type`). Keep `donate_cta_click` with `cta_location` on every donate placement.
- **Enables:** the year-end campaign and point-in-time drives without a deploy, plus the frequency-default test in 1.2.

#### 1.2 Giving page redesign

*Copy sign-off is Now #1, for year-end giving. The frequency test waits on 1.1 (Now #9).*

`/donate` runs `template-donate.php`, which has live stats, the donation links and CTA tracking. The redesign should make the page do the persuading:

- **Status (2026-11-06; styles updated 2026-11-23 to the shared editorial tokens, #718):** the new layout is in, built from editorial blocks like the homepage ([content-model.md → Donate page](docs/content-model.md#donate-page)). Still open: copy sign-off, story photo consent, social proof (1.3), the frequency test, and the design's Graphik Light (body text) and Schnyder Wide L (section labels) web fonts. Our Commercial Type licence covers neither, so the page uses Graphik Regular and Schnyder Wide M until they're licensed. The gift box's campaign ID is a block field for now, and should move to `wt_active_campaign()` once 1.1 lands.

- **Content:** recurring vs. one-time giving, biased toward monthly; impact framing; social proof from donor recognition (1.3); the FundraiseUp modal.
- **Copy:** ship with minimal copy and iterate (decided 2026-09-13). The impact statement needs sign-off before it is final.
- **Frequency-default test** (analytics strategy, Q5): a second FundraiseUp element that defaults to monthly, placed on content pages, compared against the one-time default. It needs 1.1, so that element IDs are configurable, and the `fundraise_up_element_id` dimension registered in GA4.
- **Measure:** giving-page conversion and recurring share, before and after, in 30-day windows of engaged sessions.

#### 1.3 Donor recognition

*Now #11. Replaces the separate Donors post type in the roadmap (decided 2026-09-13).*

Donors are People: add a **Donor** term to `people-type`, so a board member who donates stays one record ([content-model.md → People](docs/content-model.md#people)).

- **Anonymity:** a per-person flag that keeps a donor off every public list while still counting them ("Join N supporters"). A donor who is also on the board still appears on the Board page.
- **Surfaces:**
  - a Donors section: a `template-people.php` gallery row filtered by type, with anonymous donors excluded
  - a donor count helper
  - a social-proof block for the giving page, the homepage and language pages
- **Content:** donor quotes, photos and permissions; start collecting them now. How donor records get in, by hand or imported from the donation platforms, is still open.
- **Privacy:** People stays locked down (no REST, no search, no archive). Anonymous donors are counted, never rendered.
- **Instrument:** `donor_story_view` (`surface`).
- **Follow-on:** donor cards in galleries on campaign pages and the homepage.

### 2. Pages & storytelling

#### 2.1 Pages and navigation

*Now #10, with minimal copy (decided 2026-09-13).*

From the roadmap (step 6):

- **Header navigation.** Proposed structure: Fellowship · Language Archive · Revitalization Resources · Projects · Contribute · Donate · Blog.
- **New pages:**
  - `/contribute`: the program, the ways to contribute, and CTAs.
  - `/contribute/record`: how to record an oral history. The *Recording an Oral History* document already exists.
  - `/contribute/faq`.
  - `/contribute/stories`, once there are contributor stories to tell.
  - `/resources/captioning` waits on a review of captioning's role in the organization.
- **CTA copy pass:** first person and action-oriented, with donation and newsletter CTAs moved higher.
- **Mostly editorial.** Pages compose from the existing editorial layouts; code changes are limited to the header and menus, and any new layout the pages turn out to need.
- **Instrument:** add the new pages to GTM's `content_type` lookup so they report as their own content type.
- **Language Rights** (`/language-rights`) **is live since 2026-12-04** as the project page (2.2, marketing page first), with its nine FAQs. On 10 December: put "Background and method" back into its content and upload the white paper PDF.
- **GTM `content_type` (open, done in GTM rather than in code).** `content_type` is a RegEx Table variable in GTM that maps `{{Page Path}}` to a content type and goes out on every `page_view`. Pages it doesn't match get no content type of their own, so their traffic can't be separated out in GA4.
  - **Native Language AI:** live since 2026-11-18 and not mapped yet. Match `/revitalization/resources/native-language-ai/`. The `/ai` short link redirects there before the page loads, so it needs no row of its own.
  - **Language Rights:** add `/language-rights` (and its FAQs) when it launches, and `/language-rights/report/` when the first region releases (2.2).
  - **Then:** publish the GTM container, and check the content type in GA4's real-time report or DebugView.
  - **Still open:** whether these pages get a shared type (for example `resource`) or one each.
- **Later in this workstream:**
  - Move the blog from Medium and Substack onto `/blog`, for search value.
  - Turn the translate-a-document invitation, now a `mailto:` link, into a form (see 4.2).

#### 2.2 Language Rights report

*Now #3: dated. The project announcement is on 10 December 2026; South and Central Asia, the first of seven regional releases, goes to press under embargo on 5 February 2027 and launches on 19 February. Dates are from the publishing plan, kept outside the repo.*

The *Report on the Global State of Language Rights* on wikitongues.org: a hub, seven region pages and one page per country or place (204 rows in Airtable, 171 Docs written). Content is authored in Airtable and Google Docs and reaches the site only through tagged releases, so editing never threatens production. How it works, the statuses and the editorial contract: [docs/language-rights.md](docs/language-rights.md).

##### Glossary

- **Country report:** one country's or place's assessment: a Google Doc plus its Airtable Reports row.
- **Region:** one of the seven publishing regions. A publishing group, not the archive's `region` taxonomy.
- **Release:** a tagged, checked JSON file holding every Completed country so far (`2027.1` … `2027.8`, patches `2027.1.1`).
- **Research status** (Airtable, per country, Kristen's names unchanged) and **release status** (WordPress, per region): two separate lists.
- **Version:** a report's own number (1.0, 1.1, 2.0), shown to readers. Not the release number.

##### Rules

1. Nothing syncs live. The site changes only when a release is imported, local → staging → production.
2. Airtable decides the answers; the Doc decides the text. A release fails if they disagree.
3. Only Completed countries enter a release; a region releases only when every country in it is Completed or Held. Kristen's status names stay as they are; Held is the one addition.
4. Release files hold embargoed text, so they live in a private repo, never in this one.
5. The import keys on Airtable record IDs, writes absolute state, and is a no-op on a second run.
6. Totals count Released regions only. The global synthesis appears only at the Complete Edition.
7. Reports and territory pages link both ways, matched on the archive Nation's record ID.
8. Every report has its own version. The exporter numbers it (minor for text, major when an answer changes); a released report that changes without a Changes note fails the release.

##### Example cases

| Case | Result |
|---|---|
| Afghanistan: Completed, five answers matching Airtable, a story card in its WordPress tab | `/language-rights/report/afghanistan/` with "At a glance", six sections, the card; the Afghanistan territory page shows a report block |
| An editor changes Afghanistan's Doc after release | Nothing changes on the site until a patch release is cut and imported. Without a Changes row the release fails; with one, Afghanistan goes to 1.1 and its page lists the note |
| Afghanistan's Indicator 3 changes from unclear to yes after release | Version 2.0; the changelog names the changed answer |
| Mexico's Doc has five answers, not seven | The Americas release fails, naming Mexico and the missing answers |
| A Doc says `Your answer: Yes.`, Airtable says `yes` | Passes: answers are compared without case or trailing punctuation |
| A country is Held | Left out of the release; its region page lists it as "Report forthcoming" |
| *Naoero* (rights base) vs *Nauru* (territory) | Linked through the Archive Nation ID, never by name |
| Europe is Embargoed | The public sees "Upcoming"; press accounts and admins read the full region |

##### Display

- **Hub** `/language-rights/report/`: the release schedule, methodology, indicators, answer key, director's letter, released regions; the global synthesis and global totals from the Complete Edition.
- **Region** `/language-rights/report/{region}/`: a map of its countries, headline, introduction, findings, evidence and story cards, indicator comparison across its countries, the country grid, the treaty register (collapsible), the region's letter from the director.
- **Country** `/language-rights/report/{country}/`: its territory's map, "At a glance" (headline sentence, language count, baseline and trend, five answers), the six sections with sources collapsed, story card, link to its territory and region.
- **Territory pages:** a block linking to the country's Released report.
- **Look** lifts the prototype's HTML into Stylus modules; the map is the wt-maps component; print CSS collapses sources and points to the PDF.
- **Instrument:** GTM `content_type` for `/language-rights/report/` (see 2.1); the gated PDF reports through the download gateway's existing GA4 funnel events.

##### Steps

Built in the week of 23 November 2026, unrelated to the release dates. One plugin, `wt-rights`; each PR passes `/test`.

| PR | Ships | Status |
|---|---|---|
| 1 | Structure config, Docs adapter, Doc parser, validator, versioner | Merged, [#705](https://github.com/wikitongues/wikitongues.org/pull/705) |
| 2 | Airtable and Google clients; `ping`, `check`, `export`; release dates and Changes notes | Merged, [#706](https://github.com/wikitongues/wikitongues.org/pull/706) |
| 3 | Post type, regions, routes, press role; `import`, `status` (region status sets post status) | Merged, [#707](https://github.com/wikitongues/wikitongues.org/pull/707) |
| 4 | Hub, region and country templates; territory card; donate placements; `/rights` | Merged, [#708](https://github.com/wikitongues/wikitongues.org/pull/708) |
| 5 | Gated PDFs, private until embargo and public at release; press login redirect | Merged, [#709](https://github.com/wikitongues/wikitongues.org/pull/709) |
| 6 | Data-layer page details and `rights_updates_signup` | Merged, [#710](https://github.com/wikitongues/wikitongues.org/pull/710) |
| 7 | Match the review prototype; region overview and front matter in the release; region maps | Merged, [#714](https://github.com/wikitongues/wikitongues.org/pull/714) |
| 8 | Releases screen: set a region's status from the admin, logged; reports a visitor can't read redirect to their region | Merged, [#715](https://github.com/wikitongues/wikitongues.org/pull/715) |
| 9 | The exporter reads the region and front-matter Docs into the release file's `overview` and `front_matter` | Next |

PRs 1–8 are merged and deployed; production stays dark until a release is imported (decision log, 2026-11-23). Next: PR 9, then GTM and GA4 setup and the staging rehearsal, both in [docs/language-rights.md](docs/language-rights.md). Not built yet: global findings on the hub (open question 5), the treaty register (open question 2), language counts (open question 3), "last changed" dates on the hub and region pages, and a report-specific gateway question set (4.1).

**Data first:** the Held option and the Changes and Publishing Docs tables go into the sandbox base before PR 2 reads them. **Project page** live for the 10 December announcement (2.1).

**Decided for the build (2026-11-22):** the exporter is PHP WP-CLI in this repo, run locally; reports are posts with HTML content and one JSON meta value (no ACF); region and front-matter Docs are listed in an Airtable "Publishing Docs" table with each region's release date; embargo is WordPress post status; no PDF exists at any public URL until its region is released; region and Complete Edition PDFs, when designed, are ordinary `documents` posts.

##### Launch page (spec, 2026-11-25)

*Approved 2026-11-25.* `/language-rights/` becomes the launch page from the programs prototype (a hero with one action, why it matters, the white paper, donate, the schedule), built from wt-rights parts instead of editorial layouts. Four technical fixes come with it.

**Entities.** *Milestone*: a numbered step in the public schedule: the announcement (01), seven regional releases (02–08), the Complete Edition (09). *Release*: the internal file number (`2027.1`…), unchanged: milestone numbers are display only.

**Rules.**

| # | Rule |
|---|---|
| 1 | One schedule component renders the milestones on the project page and the hub; nothing types dates by hand |
| 2 | Milestone numbers are computed: announcement 01, a region's `order` + 1, the Complete Edition last. The region kicker reads `02 / 09` |
| 3 | The announcement's date and white paper come from the release file's `front_matter.announcement` (`release_date`, `paper_url`); missing → the milestone is left out |
| 4 | "Get release updates" signs up in the page, with no new tab; a success pushes `rights_updates_subscribed`. A Mailchimp tag (`WT_RIGHTS_MAILCHIMP_TAG`) marks the subscriber once set; without scripts it falls back to today's form |
| 5 | Every report donate link goes to one URL (`WT_RIGHTS_DONATE_URL`, default `/donate/`), keeping `data-cta-location` |
| 6 | The white paper is a fixed PDF in the media library, open (no gateway), not a live Google Doc export |

**Example cases.**

| Case | Result |
|---|---|
| 10 December, release with announcement only | Schedule: 01 announcement with "Read the white paper"; 02–08 upcoming; 09 Complete Edition |
| South and Central Asia released | Its row reads 02, Released, links the region; the region kicker reads `02 / 09` |
| No `announcement` in the release | Regions number 02–08 anyway; no 01 row |
| Visitor signs up | `rights_updates_signup` on the click, `rights_updates_subscribed` on success; "Check your inbox to confirm" in the dialog |

**Display.** Project page: hero (kicker, title, deck, Get release updates), jumpnav, why it matters, white paper, donate band, schedule. The page's own content holds the why and white paper copy, so programs edits it in WordPress.

**Out of scope.** Copy changes; volunteering; segmenting existing subscribers.

**Still to do together:** the Mailchimp tag ID and the donate URL, set as constants on each environment before 10 December.

##### Marketing page first (spec, 2026-12-01; approved, page live 2026-12-04)

**Decision:** publish `/language-rights/` now, with **no release imported**. The release schedule for report content is unchanged: 10 December imports the schedule-only release (schedule, hub, white paper), regions follow their dates.

| Date | Production shows |
|---|---|
| Now | Project page: hero ("Wikitongues · First edition"), Get release updates, Kristen's copy, donate band. No schedule, no white paper link. Hub, region and country URLs stay 404 |
| 10 December | Schedule-only release imported: schedule 01–09 on the page, hub public with the schedule, white paper linked |
| Each region's date | That region's release, as planned |

**Done 2026-12-04 (production):** [#817](https://github.com/wikitongues/wikitongues.org/pull/817) keeps the hub a 404 until a release is imported; wt-rights active with no release; page template *Language Rights project*; content = Kristen's copy without "Background and method" (it describes the white paper); published. Checked logged out: page 200, hub, region and country URLs 404, no schedule or white paper. Staging's page has the same template and copy, as a draft.

**Still open from now:** `WT_RIGHTS_MAILCHIMP_TAG` on production (signups join the main list untagged until then); `/language-rights` in GTM `content_type`; a test signup. `WT_RIGHTS_DONATE_URL` is optional: unset, donate links go to `/donate/`.

**10 December:** the exporter writes a schedule-only release (front matter, announcement, no region text); import it; upload the white paper; put "Background and method" back into the page content.

**Open:** the hero has no deck until the release brings `front_matter.summary`; acceptable for eight days?

##### Project page before the announcement (spec, 2026-12-05; approved and revised 2026-12-09)

**Decision:** match Kristen's launch prototype (`/launch/` on her review site; ask Frederico for the link): hero, Why this matters, Background and method, Support, Publication schedule. Every block's copy is an ACF field on the page so the team edits it in wp-admin. Frederico asked for it on 2026-12-09; it replaces the Prototype A blocks (contact sheet, columns, numbers, people, questions).

**Glossary.** *Deck*: the line under the hero title. *Share card*: what a link shows on social media and in email (`og:` tags). *Signup button*: the link that opens the "Get release updates" Mailchimp dialog. *White paper block*: "Background and method", an intro and a "Read the white paper" disclosure holding the paper's text and its PDF link. *Schedule*: the publication schedule module, the same one the hub shows.

**Rules**

| # | Rule | Where |
|---|---|---|
| 1 | Every block's copy is a field in the ACF group "Template: Language Rights project". An empty field hides its block | ACF JSON, template |
| 2 | The deck is the page's Deck field; when it is empty, the release's `front_matter.summary`; with neither, no deck | Template |
| 3 | The hero's signup is a red button labelled by the page's Signup label (empty: "Get release updates"). The hero carries the ring pattern from the prototype, in brand blue | Template, Stylus |
| 4 | Blocks, in order: hero; Why this matters (kicker, heading, page content); Background and method; donate band; Publication schedule | Template |
| 5 | The white paper block shows when it has text or the release has `paper_url`. Its disclosure holds the White paper text field, then the PDF link: the file picked in the page's White paper PDF field, else the release's `paper_url` | Template |
| 6 | The schedule is `modules/rights/schedule.php`, with the page's heading and intro and a "Join the mailing list" link; on this page its cards carry no per-region buttons or nation lists. It shows only once a release is imported | Template, module arguments |
| 7 | The jump links show only when there are three or more | `modules/rights/jumpnav.php` |
| 8 | Copy may use scope, method, people and dates already public. Nothing from any country's report | Content; Kristen approves |

**Example cases**

| State | Why | White paper block | Schedule | Jump links |
|---|---|---|---|---|
| Today, production, no release | Shown | Shown once its text is filled in | Hidden | Why, Support (hidden: fewer than three) |
| 9 December, staging, release with announcement 10 Dec | Shown | Shown; PDF link once `paper_url` is set | 01–09, announcement first | Why, Support, Schedule |
| 10 December, release imported | Shown | Shown; PDF link once `paper_url` is set | 01–09 | Why, White paper, Support, Schedule |
| South and Central Asia released | Unchanged | Unchanged | 02 reads Released | Unchanged |

**Display.** As the prototype: the schedule is a two-column grid of cards (one column on mobile); the white paper disclosure is a ruled row with a large serif label and a chevron. The share image is 1200×630, under 1 MB.

**Open questions**

1. **Kristen:** the copy and the white paper text, pasted into the page's fields.

**Out of scope.** The seven-region map and the "Next region" panel (separate specs). `og:url` is printed as a relative URL on every page; that is a site-wide fix of its own.

##### White paper as a document version (spec, 2026-12-18; approved 2026-12-19)

An alternative to *White paper as its own page* (draft on `docs/cc/rights-white-paper-page`). Decided 2026-12-18: a `/documents/…` URL is fine for the paper, and documents lose the Revitalization submenu.

**Decision needed:** approve the version model: one version post carries its metadata, a text and any number of PDF formats, numbered by semver. Major numbers are **editions**, shared by every language of the document. This is a refactor of `document_files`, a migration of the existing version posts, and a gateway change (a download names a file within its version).
**Recommendation: approve it, and build in the order under Steps.** One record per version is what the word means, so a text can't be duplicated across format posts. The white paper itself needs only one PDF, so the refactor doesn't have to land before the paper, but it should land before a second text exists.

**Glossary.** *Document*: a `documents` post, the page and its composition. *Version*: a `document_files` post; its admin label becomes "Document versions", and the slug is unchanged. *File*: one PDF of a version, in one format. *Text*: a version's rich-text body. *Edition*: a major number in the document's history, shared across languages; no language is the source. *Active version*: the version whose text the page shows: the one the URL hash names, else `selected_file`, then the visitor's pick in the table.

**Entities**

| Thing | Fields | Notes |
|---|---|---|
| Document | Title, thumbnail, `main_content`, `selected_file`, `file_cta` | Unchanged, plus the new module |
| Version: required | `parent_download`, `language`, `version` (semver, e.g. `2.1`), `version_date` | `version` turns from a number into text; existing 1 and 2 become `1.0` and `2.0`. The admin offers the document's existing editions plus "New edition" |
| Version: content | `files` (repeater: `format`, `file`) and/or `text` (wysiwyg). At least one is required | Replaces the single `file` and `format`. Revisions on (`supports: revisions`), so earlier minor versions' text can be read |
| *Document text* module | A `main_content` layout with no fields | Embeds the active version's text in `.wt_prose`; shows nothing outside a document |

**Rules**

| # | Rule |
|---|---|
| 1 | The page shows only the active version's text. If that version has none, the module shows an affordance to the nearest version with text instead: the same language's closest edition (the newer one on a tie), else the same edition in another language, else `selected_file`. Example: "This version has no web text. Read 2.1 in English →", which makes that version active |
| 2 | The table drives the text: picking a language or a row makes that version active, and the text swaps on the page. The text is embedded in the document page and has no page of its own. The active version is written to the URL hash (`#spa-1.0`), so a shared link opens it; the document keeps one canonical URL, and an unknown hash falls back to `selected_file` |
| 2a | Editions are document-wide. A new language entry either joins an existing edition (it renders that edition in another language) or opens the next edition in the document's history, whatever its language. (document, edition) is what associates versions across languages; no other link is stored |
| 3 | Semver: a correction (a typo or a broken link) is a minor bump within one language, edited in place on the same post; its previous state stays in revisions. Spanish 1.1 and English 1.0 are both edition 1. A change of substance opens a new edition, made as a new post, with `selected_file` moved to it if appropriate. A bump fixes the text and the PDFs alike when both carry the error |
| 4 | The table shows one row per version, marking rows in the document's newest edition "Latest" (earlier ones carry no mark); with a download for each format and a "Read" link when the version has text. It sorts by semver (`version_compare`), not by number |
| 5 | The text is never gated. A version's gate policy covers all of its files |
| 6 | Download links name the version and the file's format. The gateway's resolver, its tokens and its event rows gain a format; a link without one gets the version's first file (old shape still accepted) |
| 7 | Migration: version posts that differ only by format merge into the lowest post ID (the toolkit's 17297, 17298 and 17299 → 17297). The merged-away posts are trashed with `_merged_into`, so their download history still resolves. Keyed on post IDs, dry-run by default; a second run makes 0 changes. Refresh from production first |
| 8 | The documents single page has no section submenu (remove `documents` from the Revitalization rule in `menus.php`) |
| 9 | Language Rights: a new project page field, `rights_paper_document`, replaces `rights_paper_text` and `rights_paper_file`. The Background block and the schedule card link to the document. `paper_url` stays the PDF's address. The white paper's version is pinned to the gate policy None on each environment, and the launch checklist checks it |
| 10 | The Banner row is the document's anchor: it is built from the document and `selected_file`, and nothing the visitor does changes it. The server always renders `selected_file`; browsers never send the hash, so on load the browser reads the hash and swaps only the text and the reading bar. A download in the Banner names its version (*Download PDF · English 2.0*). Other versions' PDFs appear only in the versions table. Content blocks elsewhere download the selected version's first file |

**Example cases**

| Case | Versions | Page shows |
|---|---|---|
| White paper at launch | `eng` 1.0: Letter PDF + text, policy None | Banner (PDF) · text · table: one row, Download + Read |
| Typo found after launch | Same post, now `eng` 1.1 | 1.1 text; 1.0 is in revisions, not in the table |
| Spanish PDF, no text | + `spa` 1.0 (joins edition 1): A4 PDF | Picking Spanish → "This version has no web text. Read 1.1 in English →" |
| A Spanish-only revision | + `spa` 2.0 (new edition 2): PDF + text; English has no 2 yet | Spanish 2.0 text, marked "Latest"; English 1.1 has no mark |
| Shared link `…/white-paper/#spa-2.0` | As above | Opens with Spanish 2.0 active |
| Corrected edition | + `eng` 2.0; `selected_file` → 2.0 | 2.0 text; 1.1 row stays in the table |
| Language Sustainability Toolkit after migration | `eng` 2.0: A4, Letter and Mobile, no text | One row with three downloads; the module hides, or isn't placed |

**Display** (decided 2026-12-18; mockups on the design canvas *Document versions: look dev and admin wireframes*)

| Part | Shows |
|---|---|
| Header | Kicker, title, intro, and one call to action: *Download PDF* for the selected version, naming it (*Download PDF · English 2.0*), with a secondary button only when it has more formats. It never changes with the visitor's pick |
| Reading bar | "Reading English 2.0 · Edition 2", a "Latest" mark when the version is in the newest edition, and "N other versions ↓", which jumps to the table. When the active version isn't the selected one, "PDF of this version in the table ↓" |
| Text | The *Document text* module: the active version's text in `.wt_prose`, 760px, centred, drop cap on the first paragraph; or the rule 1 affordance |
| Versions table | **Below the text**: heading, language buttons, one row per version (language, version, edition with the Latest chip, PDF formats, Read or Show). Read swaps the text and scrolls back up to it. Today's box, zebra rows and the translate invitation stay |
| No text anywhere | The module renders nothing; the page is today's: header, table |
| Phones | Same order: text, then the table; the table scrolls sideways in its box |
| Many languages (over about 6) | Public: the language buttons become a typeahead picker; picking a language filters the table to its versions, and with none picked the table shows each language's newest version, with "Show all versions" for the rest. Admin: the edition grid turns to one row per language and one column per edition, with a language filter and two views: in the latest edition, missing from it. The data model doesn't change |

**Steps** (one PR each)
1. Version model: the `files` repeater, `text`, semver, revisions, the admin label, the gateway's format, and the migration (rule 7).
2. Display: the module, the table driving the active version, the pointer to the nearest text, the fixed Banner with its named download (rule 10) and the submenu removal.
3. Language Rights links (rule 9), then the content on each environment.

**Stupid test.** Dumbest working version for the paper alone: the `text` field and a module that prints `selected_file`'s text, with the Step 3 links. It fails at multi-format versions, semver and swapping the text, which is why Steps 1 and 2 exist; nothing for the paper needs them on day one.

**Open questions**

None open.

**Out of scope.** Searching the text (WordPress search and typeahead don't index it; decided 2026-12-18), using the module outside documents, share-card fields for documents (*Global: Metadata* isn't assigned to them; a separate fix), a giving-led call to action for document headers (the story leading to a donation; its own spec later), Prototype C, the documents archive.

##### Prototype B layered into Kristen's composition (spec, 2026-12-09; approved 2026-12-09)

**Decision needed:** Kristen's launch composition is the page (hero, Why, Background and method, Support, schedule). Prototype B, the marketing memo of 2026-12-05, adds no blocks to it. Its substance goes into her blocks: copy into fields that already exist, and two release-driven changes to her hero and schedule.

**What B adds that her composition lacks**

| B substance | Lands in her block | How |
|---|---|---|
| Only findings wait for release; scope, method, sequence and archive are marketing material | All blocks | Already rule 8 above. No change |
| Lead with the claim ("the first worldwide assessment…") | Hero deck | Deck field (copy) |
| Say what the reader gets ("Be the first to read each region's report") | Hero button | Signup label field (copy) |
| A share card with an image and the project's own description | Page head | Global: Metadata fields (copy) |
| Scope as proof: 204 countries and places, 7 regions, 9 milestones | Why, or Background intro | Copy; Kristen decides which numbers go public |
| The next date, in the hero | Hero kicker | **Code:** after the announcement, the kicker names the next milestone |
| The countdown: which region comes next | Schedule | **Code:** the next region's card is marked "Next" |

**Rules**

| # | Rule | Where |
|---|---|---|
| 1 | *Next region* is the first region by `order` that is not Released. Embargoed or previewed still counts as next | `wt_rights_next_region()` |
| 2 | Hero kicker: "Project announcement · {date}" through announcement day; after it, "Next release · {region} · {date}"; once all seven are released, "Complete edition · {date}" | Template |
| 3 | The schedule card of the next region gets the kicker "Next release" and the red accent; other cards are unchanged | `modules/rights/schedule.php`, Stylus |
| 4 | Both come from the imported release. No new fields: nothing for the team to fill, nothing to forget to update | — |
| 5 | The day boundary is Eastern time, as for the banner. A cached page may lag the switch by its cache lifetime | Template |

**Example cases**

| Date, state | Hero kicker | Schedule |
|---|---|---|
| 9 Dec, 2027.1-schedule | Project announcement · December 10, 2026 | 02 South and Central Asia marked Next |
| 11 Dec, same release | Next release · South and Central Asia · February 19, 2027 | Same |
| Staging demo, South and Central Asia embargoed | Same as 11 Dec | Same; no report text |
| 19 Feb, South and Central Asia Released | Next release · Europe · March 31, 2027 | 02 reads Released; 03 Europe marked Next |
| No release imported | Wikitongues · First edition (today's fallback) | No schedule |

**Display.** No new blocks or layout. Her card gains a red top rule and a red kicker, the same treatment as the hero button. Checked at desktop and at 480px.

**Left out of B, with reasons (Frederico to confirm)**

1. *A people block, and a Questions list linking the FAQs.* Neither is in her composition; #829 removed both. Leave them out.
2. *The seven-region map* (hero image, share card, schedule index). Needs each region's nation record IDs in the schedule release (exporter work). Its own spec; when built, it slots into her schedule as an index, not into the hero.
3. *Archive languages and oral histories on region pages before release; a released region pointing to the next one.* These are region pages, not her composition. Its own spec.
4. *Jump links from four links.* Keep rule 7 (three).

**Out of scope.** Writing the copy (Kristen, or a draft from us for her to edit: open in B); weekly social posts; press embargo flow.

##### Release data: nation IDs (spec, 2026-12-09; approved 2026-12-09)

*Needed by both specs below. Data before display.*

**Gap.** The release names each region's nations but carries no IDs, and the exporter doesn't read the **Archive Nation ID** field ([docs](docs/language-rights.md), rule 7 above) at all. So a schedule-only release, production's 2027.1-schedule included, can draw no map and link to no territory.

| # | Rule | Where |
|---|---|---|
| 1 | The exporter reads Archive Nation ID from each Reports row and writes it as `archive_nation_id` on each report | `class-exporter.php` |
| 2 | Each region in the release lists `nation_ids`: the Archive Nation IDs of every row in it, Completed or not, sorted. A row without one is left out; `export` warns with its name, never an error | Exporter, CLI |
| 3 | The import stores `nation_ids` as region term meta, absolute state, like `nations` | `class-importer.php` |
| 4 | Ship as patch `2027.1.1-schedule`: the same schedule plus IDs. A second import is a no-op | Release |

**Checked 2026-12-09: the field does not exist.** The sandbox Reports table links to a rights-base Nation that carries no archive ID. So the first step is in Airtable, before any code:

1. Archive base, Nations: a formula field `Archive Nation ID` = `RECORD_ID()`. This adds a field to the real archive base, so it needs your approval.
2. Add that field to the Nations sync into the rights base (the sandbox first, then `appNepprRJAcVGnsL`).
3. Reports: a lookup field `Archive Nation ID` through Nation.

Until then the exporter writes empty IDs, and the map and archive sections stay hidden.

**Amended 2026-12-09: 15 coded places move to Nations (first slice of the [6.8](#68-language-geography-across-airtable-make-and-wordpress) cutover).** Kristen added Guam, Hong Kong, Macao, Greenland, French Polynesia, New Caledonia, Northern Mariana Islands, Åland, Aruba, Curaçao, Tokelau, Niue, Puerto Rico, Sint Maarten and the Faroe Islands to archive Nations (late Nov 2026): autonomous territories that set their own language laws, each with a report. 6.8 already moves every coded row from Territories into Nations as a new record, with one re-stamp of WordPress and no dual IDs. These 15 are that move, made early. WordPress follows; no workaround field in Airtable.

| # | Rule | Where |
|---|---|---|
| 5 | Each of the 15 is one territory post, keyed on its **Nations** record ID, like every other nation | Territory posts, `_airtable_record_id` |
| 6 | No Airtable change in this work. Retiring the old Territories records and moving their links to the Nations records goes to Kristen as a handoff | Handoff note |
| 7 | One cutover, Make's Territories sync paused: re-stamp the 15 posts (dry run first, refresh prod → local first), re-key the shape table, rebuild the maps that use them, resume Make | WP-CLI, `shapes.json`, `maps/` |
| 8 | A re-stamp is matched by the old record ID, never by title; a second run changes nothing | WP-CLI |
| 9 | The 8 draft posts are published once they have a region | wp-admin |

| Place | Post today | After |
|---|---|---|
| Afghanistan | Nations `recrY5jg8GmprukMo` | unchanged |
| Guam | published, Territories `recguDPgV3cIXLO34` | Nations `recKn6IozoVV4Imye`; shape, map and gallery card follow |
| Aruba | draft, no region, Territories `recLGe0TjX0LP0cXO` | Nations `recBWPllW9JQXu7ts`; needs a region (Caribbean) to publish |
| Chamorro (language) | in Airtable, any origin or subdivision link to Guam's Territories record | stays until Kristen moves it to Guam's Nations record. In WordPress no language or fellow links any of the 15 posts today (checked locally 2026-12-09) |

**Open.** (1) The other ~34 coded rows still in Territories: stay until the full 6.8 cutover. (2) Checked 2026-12-09: the 15 Nations records hold only a name and a continent; the ISO codes, language links, creators and oral histories are all still on the Territories records (detail in Kristen's handoff, kept outside the repo). WordPress posts keep their `iso_3166_code` meanwhile. (3) **Risk until Kristen's handoff is done:** an edit to one of the 15 old Territories records makes the Territories sync create a new draft post for it (it matches by record ID, and the post now carries the Nations ID). A draft is not public; `doctor`-style check after each sync, or delete it. (4) The posts keep their `nation` (the sovereign: Guam → United States); 6.8 derives it later.

##### Seven-region world map (spec, 2026-12-09; approved 2026-12-09)

**Decision:** one world map of the seven regions, numbered in release order, as the index of Kristen's schedule on the project page and the hub. Not in the hero.

| # | Rule | Where |
|---|---|---|
| 1 | One wt-maps set, "Language rights: world": every region's `nation_ids`, grouped by region (`groups`, as continent maps are), registered through `wt_maps_extra_sets` | `display.php` |
| 2 | A world projection (Equal Earth), added to the build as `frame.world`; the azimuthal locator is wrong for a whole world ([maps.md](docs/maps.md), Projection). Thinned harder and without island halos (a region spans an ocean) | `build/projection.mjs`, `render.mjs` |
| 3 | Group state is set at render, from region status: upcoming in parchment, Released in its relief, the next region tinted red with a larger red number. The SVG is built once; classes on its wrapper change (`wt_rights_world_classes()`). One mesh draws every region border, so a red outline for one region isn't possible; the tint replaces it | Stylus |
| 4 | Each group carries its milestone number (02–08), placed by the build at the area-weighted centre of its countries (`frame.labels`, `frame.label_at` to override), and links to its region page | Build, interaction JSON |
| 5 | Shown above the schedule cards when the set is built; missing (no IDs, not yet built) → no map, schedule unchanged | `schedule.php` |

| State | Map |
|---|---|
| 2027.1-schedule (no IDs) | Hidden |
| 2027.1.1-schedule imported, set built | Seven grey groups; South and Central Asia outlined red |
| South and Central Asia released | It fills blue; Europe outlined red |
| A row without an ID | Its country is drawn as plain land; the export warning names it |

**Display.** Full width of the schedule at desktop; at 480px the map stays (no labels under 10px; numbers only). No grain, sepia or sprocket holes.

**Open.** The share card: export this map as a 1200×630 PNG once, uploaded by hand to Global: Metadata? *Recommended; automated renders out of scope.*

##### Region pages before release (spec, 2026-12-09; approved 2026-12-09)

**Decision:** before its release, a region page shows what the archive already holds for that region; once released, it points readers to the next region. Nothing from any country's report.

| # | Rule | Where |
|---|---|---|
| 1 | Before release, a "From the archive" section: a gallery of the region's territory pages, matched on `nation_ids`, never by name (`wt_rights_region_territories()`). Each territory page holds its languages and recordings. The report's names (*Naoero*) stay in the nations list above | `taxonomy-rights_region.php`, wt-gallery |
| 2 | No section without IDs. A languages gallery across up to 40 territories was dropped for now: one origin query per territory, and the territory cards reach the same pages | Template |
| 3 | The section leaves the page at release; the report takes its place | Template |
| 4 | A released region's page ends with "Next release: {region} · {date}" and the signup, from `wt_rights_next_region()` | Template |

| State | Region page |
|---|---|
| South and Central Asia, upcoming, IDs imported | Date line, nations list, its map, and its territory pages under "From the archive" |
| Same, no IDs (today) | As today: date line and plain nations list; no archive section |
| South and Central Asia released | The report; at the end, "Next release: Europe · March 31, 2027" |
| Europe embargoed, read by press | The report in full; no archive section |

**Later.** A languages gallery across the region, once measured on production data.

**Out of scope for all three.** Weekly social posts; press embargo flow; the Complete Edition's global page.

##### Open questions

1. **Kristen:** approve the editorial contract, the Held status and the Changes table in [docs/language-rights.md](docs/language-rights.md).
2. **Kristen:** is the list of treaties each nation is party to enough for region pages, or are actions and dates needed (and from where)?
3. **Language count:** the prototype shows 30 languages for Afghanistan; the Nations table says 34. Which is shown?
4. **Press access:** how journalist accounts are issued and revoked (tracked privately).
5. **Kristen: global findings before the Complete Edition?** The latest prototype's hub shows key findings and per-indicator charts across all 170 scored reports now; the decision log (2026-11-18) says global numbers appear only at the Complete Edition. *Impact:* showing them early puts unreleased regions' answers in public aggregates before those regions are fact-checked or embargoed; keeping the rule means the hub shows only the schedule, methodology and letter until 25 August 2027. The component can be built either way.

##### Out of scope

Live sync from Docs or Airtable; editing report text in WordPress; earlier editions online; a designed PDF beyond the existing download gateway; translations of the report.

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-18 | Releases, not a live sync | Content edits must never threaten production; a release diff is the editorial review |
| 2026-11-18 | The global synthesis appears only at the Complete Edition | A synthesis updated for six months makes no launch (Kristen) |
| 2026-11-21 | URLs under `/language-rights/report/`, with `/rights` as a redirect | One home beside the project page; country URLs leave out the region so they never move |
| 2026-11-21 | Release files in a private repo; Google service-account access | Embargoed text stays out of the public repo |
| 2026-11-21 | Embargoed regions are readable by press accounts and admins, built in WordPress | Press needs the region before launch day; admins review it in place on production |
| 2026-11-21 | Kristen enters treaty actions to a written contract | The treaty register needs actions and dates Airtable lacks |
| 2026-11-23 | Proposed, open for Kristen: no Treaty actions table; region pages list the treaties each nation is party to, from the existing Nations ↔ Treaties links, without action or date | Supersedes the row above if she agrees. Keeps her work to Changes and Publishing Docs; if she wants actions and dates, look at fetching them from the UN Treaty Collection before asking anyone to type them |
| 2026-11-21 | Kristen, with Frederico, locks countries, following a pre-flight checklist | One owner for "ready", checked automatically where possible |
| 2026-11-21 | Territory pages link to their Released report | Two-way discovery between the archive and the report |
| 2026-12-04 | Project page published before the announcement, with no release; "Background and method" held back until 10 December | A marketing page now without exposing the white paper or changing the report schedule |
| 2026-11-22 | Keep Kristen's research status names; add only Held, and map the rest in code | No renames to coordinate or retrain; nothing in Airtable moves |
| 2026-11-22 | Build plan approved: see Steps. Simplified to WordPress post statuses for embargo, local export, no admin screen | Every goal met with the least machinery |
| 2026-11-23 | Production stays dark until the release plan calls for it; `/rights` points to the project page | wt-rights is deployed but set up on production by hand: once it is active with a release imported, the hub shows names, dates and nations even while upcoming, so activating it is itself a release step. A short link to the hub would 404 until then |
| 2026-11-24 | The staging sync re-imports the release `current.json` points to, instead of putting reports on production | Production stays dark and keeps no unreviewed text; staging keeps its demo across weekly syncs |
| 2026-11-23 | Match the latest prototype's look, reusing site styles; region overview, front matter and a per-region director's letter travel in the release file (optional, absolute state); maps come from wt-maps (a region set per release region) | Frederico's browser review; demo on staging with mock content |
| 2026-11-23 | No automatic release on the planned date; a person releases each region, from the Releases screen or WP-CLI, and every change is logged | Launch day stays a deliberate act |
| 2026-11-23 | A report a visitor can't read redirects (302) to its region instead of a 404 | Shared and indexed links keep working when a region is pulled back or a report leaves a release; the region shows no report text before release |
| 2026-11-25 | Announcement day (10 December) is the first release step: a schedule-only release goes to production and the hub goes live with the schedule. Supersedes 2026-11-23's "production stays dark" for the schedule only; report text still waits for its region | The project page renders the schedule from release data, not hand-typed dates |
| 2026-11-25 | The public schedule numbers milestones 01–09 with the announcement first; internal release numbers are unchanged | The new first milestone; release numbers are deploy IDs |
| 2026-11-25 | The white paper is an open PDF; signup capture comes from "Get release updates" | Reach matters most on announcement day |
| 2026-12-09 | Build the project page's pre-announcement blocks (Prototype A) as ACF fields, empty by default; the contact sheet is a 3×3 grid | The team edits copy in wp-admin without a deploy; an empty deploy changes nothing (Frederico) |
| 2026-12-09 | The next milestone's date turns relative a week out, beside the absolute date; Eastern time; computed in the browser | Builds anticipation where it matters; the date stays for press and planning; a cached page never shows a stale count (Frederico) |
| 2026-12-09 | "Who is behind it" picks People posts instead of typed names, and shows with its heading alone | One record per person; their photo and title stay current (Frederico) |
| 2026-12-09 | The contact sheet stays after the announcement: placeholders first, filled and marked from release data as milestones are scheduled and released | It shows the sequence progressing; supersedes rule 5's "the schedule replaces it". The schedule list leaves the project page as a duplicate; the hub keeps it (Frederico) |
| 2026-12-09 | The project page follows Kristen's launch prototype: Why, Background and method (the white paper), Support, the schedule. The contact sheet, columns, numbers, people and questions leave the page | One design the team signed off; supersedes the Prototype A rows above (Frederico) |
| 2026-12-09 | The white paper block shows as soon as its text is filled in, not from 10 December | Supersedes 2026-12-04's hold on "Background and method" (Frederico) |
| 2026-12-09 | Prototype B adds no blocks; its substance goes into Kristen's composition as copy in existing fields, a next-milestone hero kicker and a "Next" mark in the schedule | Her composition is adopted; B is evidence for what it should say, not a second layout (Frederico) |
| 2026-12-09 | No people block or FAQ list on the project page; the seven-region map is built; region pages get a spec | B's map and archive content are the substance her composition lacks (Frederico) |
| 2026-12-09 | Nation IDs, world map and region-page specs approved; Archive Nation ID added in both sandboxes | Data first: the map and the archive links key on archive record IDs (Frederico) |
| 2026-12-09 | The 15 coded places Kristen added to Nations become first-class: their posts move to the Nations IDs | 6.8 already moves coded rows to Nations; no dual IDs, no workaround field (Frederico) |
| 2026-11-22 | Each report has its own version and public changelog: the why in an Airtable Changes table, the what and the number from the exporter, shown in WordPress | Kristen writes one sentence, never touches GitHub; the log can't drift from what shipped |
| 2026-12-18 | The white paper may live at `/documents/{slug}/`; documents lose the Revitalization submenu | A document is the paper's container; the submenu misplaced non-revitalization documents (Frederico) |
| 2026-12-18 | A document's text lives on its version, not the document; the page shows only the active version's text, with an affordance to the nearest version that has one | The document composes the page; the version is the content (Frederico) |
| 2026-12-18 | Editions (major numbers) are shared across a document's languages; minors are per language; the active version goes in the URL hash; the text is not searched for now | No language is canonical, so the document's history is the source of truth (Frederico) |
| 2026-12-18 | The versions table sits below the text | Readers come to read one version; switching is rare, text-less documents keep today's page, and phones get the text first (Frederico) |
| 2026-12-18 | Mark the newest edition "Latest" instead of marking earlier ones | One mark on the current rows reads faster than a mark on every old one (Frederico) |
| 2026-12-18 | The Banner row is the document's anchor and never follows the visitor's pick; its call to action stays a download for now, naming its version | The page anchors the document as a concept: a fixed header keeps the mental map reliable. A giving-led header is the longer-term direction; kept simple for now (Frederico) |
| 2026-12-19 | White paper as a document version: spec approved. A version's primary download is its first file, in the editor's order; the site sets no default paper size | Reviewed in full in the review Doc and the canvas; the paper size is the edition's choice, not the site's (Frederico) |

#### 2.3 Language and territory pages

*Draft 2026-11-24. In Next, after search step 2; nothing gets built until the spec is approved.*

**Decision needed:** approve the glossary, the rules and the example cases, then open questions 1–3 and 6. Display follows once the data is settled.

**The idea.** The 8,088 language pages and 217 territory pages are where most search traffic lands. Usually Wikipedia ranks above us, and we can't beat it as an encyclopedia. What Wikipedia can't offer is someone speaking the language on camera, plus an honest account of what's still missing. So a language page leads with a voice. Where there's no voice yet (7,329 languages, 91%), the gap becomes both the story and the ask, and recorded languages from the same place fill the silence. A territory page becomes the map of those voices and gaps for one place. Reference material (codes, alternate names, outbound links) moves to a footer. Lexicons and resources stay hidden ([#665](https://github.com/wikitongues/wikitongues.org/pull/665), [#757](https://github.com/wikitongues/wikitongues.org/pull/757)) until the organization reviews non-oral-history material.

##### Glossary

| Term | Means |
|---|---|
| **Recorded** / **gap** | A language with or without a Public video in `speakers_recorded` (same as 3.3) |
| **Featured oral history** | The one video a language page plays at the top |
| **Home** | A language's territories of origin (`wt_language_origins()`); after 6.8, its origin subdivision |
| **Voices nearby** | Recorded languages from the same home; if there are none, from the same sub-region (`region` child term) |
| **Family** | The language's `linguistic-genealogy` term. The taxonomy is flat (190 terms, no parents), so a family is a fact about the language, not a measure of closeness |
| **Ledger** | For a territory: how many languages originate there, and how many of them are recorded |
| **Vitality** | The EGIDS status in plain words, using the language blurb's table |
| **Being prepared** | *Proposed (question 6):* a language with videos in `speakers_recorded` but none Public yet, such as Kusunda |
| **Rights block** | On a language page, the released Language Rights report for each of its home countries: the report's verdict and a link |

##### Rules

| # | Rule |
|---|---|
| 1 | Nothing new is stored. Every figure is computed from existing fields at render time, the same way the language blurb is. Cached counts are rebuilt from scratch, never incremented. |
| 2 | A section with no data doesn't render. No empty galleries (`display_blank` goes). |
| 3 | The featured oral history is the newest Public video that can play inline (YouTube ID or link, or Dropbox). Every visitor sees the same one; there's no random pick. |
| 4 | Voices nearby come from place, not family: same home first, then the same sub-region, then none. Family never stands in for kinship. |
| 5 | The family line ("one of 1,262 Austronesian languages; 88 recorded") is shown only for real families. Isolates, sign languages and "Unclassified" get no line, using the blurb's table of non-family terms. |
| 6 | A gap page never dead-ends: it always shows the ask, and voices nearby when there are any. |
| 7 | A territory's ledger and voices count only languages of origin (`wt_origin_gallery_filter()`), so English doesn't count as a voice of the United States. |
| 8 | The language hero and the 3.3 search answer card are the same component, built once. |
| 9 | Every play, ask and donate link sends the page kind and the recorded/gap state to GA4. |
| 10 | **The gap ask is "Help record *X*."** It links to `/contribute/record?language={slug}` (2.1): who to look for, consent, what to film, how to submit. The guide download goes through the download gateway, which captures an email from someone who wants to record that language, and the language travels with the event. The submit form arrives with the language filled in. |
| 11 | **Giving copy describes the work, never a designation.** It may name the gap ("Tahitian has never been recorded. Gifts fund the work that records languages like it"). It may not say "sponsor", "adopt" or "fund *X*", promise a recording, show a goal or counter for one language, or send the language to FundraiseUp as a designation. The language goes to GA4 only, for attribution. A line near the button says gifts support all of Wikitongues' work. |
| 12 | **Rights stay at country level.** A language page shows one rights block row per home country with a released report, sorted by country name: the report's one-sentence verdict (`rating.headline`) and a link. It never shows the five answers, and it always says the report assesses the country for all of its languages. No released report means no block (rule 2). A territory page shows its own report as a full section after "Hear *X*": the verdict, the five answers, both ratings, the story card and the report link. Language-specific rights content is out of scope. |

##### Example cases

Figures come from the local database on 2026-11-24.

| Case | Data | Result |
|---|---|---|
| Yoruba | 33 videos; Niger-Congo (1,553 languages, 114 recorded) | Recorded. The hero plays the featured video; a row shows 33 oral histories; voices nearby include Igbo |
| Emilian | 3 videos; EGIDS 9 Dormant; Indo-European | Recorded. Vitality reads "dormant". Voices nearby: Italian |
| Tahitian | 0 videos; Austronesian (88 of 1,262 recorded); French Polynesia, where 0 of 7 languages are recorded | Gap: "No one has recorded Tahitian yet," then "Help record Tahitian" (rule 10), then giving copy that passes rule 11. Voices nearby fall back to the Polynesia sub-region: Samoan, Tongan, Rarotongan… **Not** Minangkabau, which a family-based rule picks (rule 4) |
| Basque | 5 videos; "Language isolate" | No family line (rule 5); a family rule would wrongly call Burushaski a relative. Voices nearby come from Spain and France |
| Hawaiian | 3 videos; territory: United States | Until 6.8: voices nearby are US-origin languages (Cherokee, ASL…), not English (rule 7). After 6.8: Hawaii, then Polynesia |
| No family, no territory (546 languages have no family term) | Name only | Hero, gap ask and footer only; no empty sections |
| French Polynesia | 7 languages, 0 recorded | Ledger "7 languages originate here; none recorded yet" plus the ask; no voices row |
| Nigeria | 493 languages, 12 recorded | Ledger "12 of 493 recorded"; a voices row with one video per recorded language; vitality spread; fellows |
| Kusunda | 1 video, still Processing (no YouTube ID); EGIDS 8b; language isolate; home Nepal, which has a report | Hero: "being prepared" if question 6 is accepted, otherwise the gap. No family line (rule 5). Rights block with one row: Nepal |
| Rajbanshi | Homes: Bangladesh, India, Nepal, all with reports; no standard name stored | Rights block with three rows, A–Z. Today it is the only language with more than one report country (682 have one) |
| Nepal | 105 languages, 7 recorded (but 109 name Nepal as origin); report in draft | Ledger "7 of 105 recorded"; report section after "Hear Nepal" (rule 12); no fellows section (rule 2) |

##### Display

*Language page, top to bottom:*

1. **Hero.** Name, endonym set large when it differs, the blurb, chips for family and home, and a recorded or gap mark. **Recorded:** the featured oral history plays here, with the speaker's title. **Gap:** "No one has recorded *X* yet," then "Help record *X*" (rule 10).
2. **Where it's spoken.** The locator map, home and other territories.
3. **Voices nearby.** One video card per language, at most 6.
4. **Vitality.** A 1–10 EGIDS scale with this language marked and a plain sentence. Hidden for "More data needed".
5. **Family line** (rule 5), linking to the family's archive filter.
6. **Rights block** (rule 12), after vitality.
7. **All oral histories**, when there's more than one.
8. **People reviving it.** Fellows.
9. **Give.** "Wikitongues has recorded 759 of 8,088 languages." Monthly first; copy follows rule 11.
10. **Footer.** Identifiers, alternate names, Wikipedia (and any edition written in the language itself), Glottolog, Ethnologue, OLAC.

*Territory page:* hero with map and the territory summary → ledger and ask → "Hear *X*": a row of voices, one per recorded language → rights report section when released (rule 12) → languages of origin (recorded first) → vitality spread (one bar) → fellows → neighbouring territories.

**Measure.** Events: `oral_history_play` (`location`, `state`), `gap_cta_click`, the gateway's existing download events (now with `language`), video submissions from the prefilled form, plus the existing donate `data-cta-location`. Take a 4-week baseline before the change ships. Success means a higher play rate, more pages per session from language and territory pages, and more gateway, email and donation conversions from these pages than the site average.

##### Steps

| # | PR | Done when |
|---|---|---|
| 1 | **Data:** `wt_language_context()` and `wt_territory_context()`, plain arrays unit-tested against the example cases | Every row above resolves as written |
| 2 | **Language page** for both states, plus events | Example cases render on staging; events show in DebugView |
| 3 | **Territory page**, plus events | Same |
| 4 | **Gap ask:** `/contribute/record` takes `?language=`, passes it to the gateway event and the submit form | Needs `/contribute/record` from 2.1; shared with 3.3 step 3 |

##### Open questions

1. **The gap ask:** proposed as "Help record *X*" (rule 10), which builds community and still captures email through the guide download. Confirm, and should 3.3's gap card use the same ask? A notify-me option could come later as a secondary link.
2. **Wikipedia text.** 8,074 languages already store an extract in `wikipedia_description`, and the sidebar hides it. Recommendation: keep it hidden and link out instead. Copied text adds nothing for search engines, and it puts their voice where ours should be.
3. **Giving copy:** before step 2 ships, whoever owns development or finance reads rule 11's wording. Copy that reads as a restricted gift can create an obligation to honour it.
4. **Featured oral history:** the newest (rule 3), or picked by an editor? Recommendation: the newest now; an editor override later if wanted.
5. *Settled 2026-11-28:* the queue puts these pages after search step 2, since the hero is its answer card.
6. **A third state, "being prepared"?** Kusunda has a video in `speakers_recorded`, but it is still Processing, so rule 3 finds nothing to play. Today it counts as recorded, and the territory page would list it under "Hear Nepal" with nothing to play. Options: (a) recorded means a Public video, so Kusunda is a gap; (b) add "being prepared": the hero says the oral history is being prepared, with the ask beside it, and voices rows skip it. Recommendation: (b). It is honest, and it shows the archive growing. Either way, "recorded" must mean one thing in the ledger, the counts and the hero.

##### Out of scope

Lexicons, resources and captions until the organization's review; language-specific rights content; speaker populations (no licensed source; Wikidata is a later idea); new Airtable fields; video pages; translations.

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-24 | Lexicons and resources hidden from language pages | Pending the organization's review of non-oral-history material |
| 2026-11-24 | No per-language sponsorship. Giving copy may point to the gap but describes the general work (rule 11) | Wikitongues can't promise a specific recording and doesn't restrict funds by program. Donations do support the work, so saying that is honest |
| 2026-11-24 | Proposed: the gap ask is "Help record *X*", leading to `/contribute/record` | Builds a contributor community, can close the gap itself, and still captures email through the gated guide |
| 2026-11-25 | Rights on language pages stay at country level (rule 12) | Reports assess countries. Matching language mentions inside reports would need names or new tagging, and doesn't scale |
| 2026-11-24 | Draft: voices nearby by place, not by family | The family-based version paired Tahitian with Minangkabau and Basque with Burushaski |
| 2026-11-28 | Queued in Next, after search step 2 | The hero is the search answer card (rule 8), built once |

#### 2.4 Native Language AI

*Spec to write, with Daniel. Nothing gets built until it is approved.*

**Decision needed:** what the website does for the project's next phase.

The page went live on 2026-11-18 (`/revitalization/resources/native-language-ai`, short link `/ai`). It explains the method: a community improves a model's output in its language through structured feedback and a small corpus the community controls. The next phase repeats it with 3–5 languages from different families, and funders and press will be pointed at the site. Today the page explains the idea and asks for nothing.

**Candidate jobs** (the spec picks):

| Job | What it would take |
|---|---|
| Recruit pilot communities | A "bring your language" intake (a native form, 4.2) with the language and the community's role |
| Show results | A results section that funders and press can link to, updated as each language reports |
| Capture interest | A signup for researchers and technologists, tagged in Mailchimp |
| Measure | Its own GTM `content_type` (Next) |

**Open questions**

1. Which jobs, and who owns the copy?
2. Do the community platform and its data appear on the site, or only as a link out?
3. A donate placement of its own, or the general one?

**Out of scope:** hosting the platform or models on wikitongues.org.

#### 2.4 Contributor onboarding and field pitches

*Draft 2026-11-28. Not queued; nothing gets built until the spec is approved.*

**Decision needed:** open questions 1–3, then the audiences and rules.

**The idea.** 91% of languages have no recording. Closing that gap takes more people than Wikitongues can send, so equip two kinds of people to do it: those who can record (or find a speaker) themselves, and professionals already in the field (photojournalists, documentary filmmakers, travel creators) who meet speakers as part of their own work. The first get an onboarding guide; the second get a short pitch for adding an oral history to a trip they're already taking. The site's part is where these live and how people reach them: `/contribute` (2.1) and the gap ask (2.3 rule 10).

##### Glossary

| Term | Means |
|---|---|
| **Gap language** | A language with no Public oral history (2.3's **gap**). The typeahead's code calls these unresourced; the plan says "gap" everywhere |
| **Recorder** | Someone who films an oral history themselves: a speaker, a relative, a community member |
| **Connector** | Someone who can't record but can find or introduce a speaker |
| **Field professional** | A photojournalist, filmmaker or travel creator who meets speakers through their own work |
| **Onboarding guide** | The how-to for recorders and connectors: consent, finding a speaker, what to film, how to submit. Built from the existing *Recording an Oral History* document |
| **Field pitch** | A one-page case for field professionals: why it matters, what we ask, what they get, how it works |
| **Gap list** | For a territory: its gap languages, computed from the archive (2.3's ledger) |

##### Rules

| # | Rule |
|---|---|
| 1 | **One guide, not one per audience.** Recorders, connectors and field professionals all follow the same recording and consent steps; audience pages point into sections of the guide. |
| 2 | **Consent comes first.** Every guide and pitch opens with the speaker's consent and the speaker's say over the terms, matching the provenance rule in 9. |
| 3 | **The speaker is the author, not the subject.** No "discover", "untouched", "remote tribe", "last speaker" or rescue framing ([brand direction](#9-design-system--brand)). The pitch is an exchange: the speaker chooses what to say. |
| 4 | **Nothing about speakers is published or collected to find them.** Connectors go through communities and organizations they know; the site holds no speaker directory or contact data. |
| 5 | **Gap lists are computed, never hand-kept**, from the same counts as 2.3, so they stay true as recordings arrive. |
| 6 | **Downloads go through the download gateway**, with the audience as a follow-up answer, and the language when the visitor came from a gap ask. |
| 7 | **The field pitch states the rights plainly:** what the contributor keeps (their own photos and footage), what Wikitongues receives (the oral history, under the speaker's chosen terms), and how they're credited. |

##### Example cases

| Case | Who | Result |
|---|---|---|
| Tahitian (gap; 0 of 7 recorded in French Polynesia) | A Tahitian speaker in Paris lands on the gap ask | Guide, recorder path: film themselves or a relative; submit form has Tahitian filled in |
| Tahitian | A travel creator planning French Polynesia | Field pitch, plus the French Polynesia gap list: 7 languages, none recorded |
| Kusunda (one video, still Processing) | A photojournalist on assignment in Nepal | Field pitch and Nepal's gap list. Kusunda isn't on it (it's being prepared, 2.3 question 6) |
| Basque (recorded, 5 videos) | Someone who wants to add a sixth | Guide, recorder path. Not pushed toward the pitch: a recorded language still welcomes more voices |
| A grandparent's language, unnamed | A connector who knows a speaker but can't film | Guide, connector path: how to ask, consent, and who can record (a relative, a local organization) |

##### Display

- **`/contribute/record`** (2.1) carries the onboarding guide, with recorder and connector paths.
- **`/contribute`** gets a section for photographers, filmmakers and travel creators, linking the field pitch (a page, plus a PDF one-pager to attach to outreach emails).
- **Territory pages** (2.3) link their gap list from the ledger's ask.
- **Instrument:** `guide_download` and `pitch_download` through the gateway's existing events, with `audience` and `language`.

##### Open questions

1. **Where does this belong?** The contributor program is in the product roadmap, outside the repo. Recommendation: the roadmap (and whoever owns editorial) owns the guide and pitch text; this spec owns only where they appear on the site and how they're measured.
2. **Who writes them, and from what?** Start from *Recording an Oral History*. Who signs off on the consent and rights wording (rules 2, 7)?
3. **Introductions.** Does Wikitongues broker speaker introductions (staff time, and a safeguarding question), or only point to community organizations?
4. **Field-professional terms.** Same submit form and licence as everyone, or a separate agreement for professional footage?
5. **Payment.** Field professionals may ask whether speakers are paid, or whether they can be. What's the policy?
6. **Order.** Recommendation: recorder guide first (the document exists, and 2.3's gap ask needs it), the field pitch second.
7. **Queue:** alongside 2.1, since it fills `/contribute/record`?

##### Out of scope

Paid commissions or partnerships; contributor profiles (5.4); a speaker directory (rule 4); translations of the guide; changes to the submit form beyond prefilling the language.

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-28 | Draft: one guide for every audience, plus a separate pitch for field professionals | The recording and consent steps don't change by audience; the reason to do it does |

### 3. Discovery

#### 3.1 Dynamic homepage

*Now #12.*

The homepage is static. Surface recent oral histories, the active campaign (from 1.1), featured languages and fellows, with a donation CTA in the stream. Decide which signals to use, such as the publication date or an editor-curated featured flag, and build from galleries server-side where possible. A "most recent video" block is a quick first step.

- **Measure:** homepage exit rate, pages per session, and the rate of homepage entries that end in a donation.
- **Evaluate** 60–90 days after launch by comparing donation rates for visitors who use discovery features against those who don't. That comparison is the thesis test, and its result decides what follows this queue.

#### 3.2 Maps: further ideas

*Next. To evaluate, not approved to build. The maps built so far are archived ([plan-archive.md](docs/plan-archive.md), 2026-11-28) and described in [maps.md](docs/maps.md).*

**Decision needed:** which ideas, if any, become a spec.

| Idea | What it is | Status |
|---|---|---|
| Region shading | Shade each territory on a sub-region map by how many languages it has (a class PHP adds at render, no rebuild; count raw IDs, India lists 403) | Unsure it is wanted |
| A world map | One more prebuilt map for the homepage or region index; compare a Waterman butterfly with Equal Earth | Backlogged |
| Two sidebar maps | For a language in more than one territory: an origin map and a range map, as Wikipedia's infoboxes do; the range map needs 6.8's "also spoken in" | Pinned |
| Pan, zoom, language markers | MapLibre with self-hosted PMTiles; only if these become goals | Not planned |

**Open follow-ups** (small, carried over from 3.2)

- [ ] Kashmir naming: Natural Earth's B08 is labelled Gilgit-Baltistan but takes in Azad Kashmir too. Decide the label (claims table `name`).
- [ ] Credits on a site credits page (there is none yet): Natural Earth, the Terrain Tiles sources, and the claims note (sources, the claim rule, how to report an error).
- [ ] Review tooling: a territory-request issue template, and the contested-areas diff the build writes for each PR.
- [ ] Put the yearly claims review on Frederico's calendar.
- [ ] Build tests: framing, globe and ring triggers, and a `doctor` check for maps whose claimed areas sit far from their places (would have caught the Lawa Headwaters bug).
- [ ] Run the `decorate()` test in CI; it skips there because WordPress core isn't in the repository.
- [ ] Over budget, accepted for now: SVGs for Eastern Europe (20.1 KB gzipped), Russian's set (20.0), French's six-place set (20.9), the Asia (20.6) and Europe continent maps; hillshades for Tajikistan (32.9 KB), Andorra (33.4) and South Ossetia (30.8).
- [ ] The deploy's delete pass stops at 100 files, so a rebuild that drops more than about 25 maps fails it. Handle before the subdivision rebuild (6.8, Maps step).
- [ ] Remove the origins fallback (6.8 Steps).
- [ ] Guam, French Polynesia and Martinique list no languages: their languages' origin is the nation (6.8 phase C).

#### 3.3 Enhanced search

*Step 1 is Now #6; step 2 is Now #8, after the frame card (9, steps 0–3). Spec approved 2026-11-24; a clickable mockup is the design reference.*

**Decision needed:** the gap CTA (open question 1), before step 3.

**The idea.** Today `?s=` returns a flat list of languages and videos with an ISO code for a title. Instead, work out *what* the visitor searched for, answer that first with rich context, then show everything around it. 759 of 8,088 languages (9%) have an oral history, so most language searches land on a gap. The gap is the most honest fundraising pitch the site has: "No one has recorded Tahitian yet."

##### Glossary

| Term | Means |
|---|---|
| **Kind** | What an entity is: language, territory, region, family (`linguistic-genealogy` term), fellow |
| **Match** | An entity the query hits, with a strength (below) |
| **Answer** | The single strongest match, shown first as a rich card |
| **Recorded** | A language with at least one video in `speakers_recorded` (the typeahead's `resourced`) |
| **Gap** | A language that isn't recorded |

##### Rules

| # | Rule |
|---|---|
| 1 | One **search index** of every public entity of every kind, built from WordPress as absolute state (extends the typeahead index, shipped 2026-11-23; see [content-model.md](docs/content-model.md#search)). The results page and the typeahead read the same index and the same resolver. |
| 2 | Match strength, strongest first: exact identifier (ISO 639-3, glottocode, slug) → exact name (`standard_name`, territory title, term name, fellow full name) → exact alternate name or autonym/endonym → name prefix → substring. |
| 3 | Queries and names are compared folded: case, diacritics and apostrophe variants (`’ ' ʻ`) are ignored, so `Maori`, `Māori` and `maori` match alike. |
| 4 | Ties break by kind (language → territory → family → region → fellow), then recorded before gap, then name. |
| 5 | **The answer** is the strongest match, but only when it is exact (rule 2, first three levels). A prefix or substring match gets no answer card, only the grouped list. |
| 6 | Every other exact match of a different kind shows as **"Also"** chips under the answer (`Georgia` the country, `Georgian` the language). |
| 7 | Results group by kind with counts; videos show inside their language's group, not as a separate kind. |
| 8 | A search never dead-ends: zero matches shows the closest names (edit distance ≤ 2) and a way to tell us about a missing language. |
| 9 | Private and non-public types (people, subdivisions, documents, resources) never match. |
| 10 | Context figures (counts, recorded share) are computed at render from stored fields; nothing new is stored on posts. |

##### Example cases

| Query | Answer | Also / list | Why |
|---|---|---|---|
| `haw` | Hawaiian (language) | — | Exact ISO |
| `hawa1245` | Hawaiian | — | Exact glottocode |
| `Maori` / `Māori` | Maori (`mri`) | New Zealand (territory) in the list | Folding, rule 3 |
| `Georgia` | Georgia (territory) | Also: Georgian (`kat`) | Two kinds, rule 6 |
| `French` | French (`fra`, 39 videos) | French Polynesia in the list (prefix) | Exact name beats prefix |
| `Russian` | Russian (`rus`) | Russian Federation (territory, prefix), Russian Sign Language (prefix), then Belarusian, Prussian and Saami (Skolt), via its alternate name “Russian Lapp” (substring) | Exact name beats prefix; a territory match doesn't flood the list with its languages (#379) |
| `Tahitian` | Tahitian (`tah`): **gap** | Polynesia, Austronesian | The gap card, rule 5 |
| `Austronesian` | Austronesian (family, 1,262 languages) | — | Family answer |
| `Polynesia` | Polynesia (region) | — | Region answer |
| `Kagiso Malefo` | Kagiso Malefo (fellow, Tshila, 2025) | — | Fellow answer |
| `Euskara` | Basque (`eus`) | — | Autonym match |
| `austro` | none | Austronesian, Austroasiatic… | Prefix only: no answer card |
| `xyzzy` | none | Closest names, "tell us" | Rule 8 |

##### Display

1. **Answer card**, by kind:
   - *Language:* name and autonym, the summary (`wt_language_blurb()`), the locator map (wt-maps), family and territory chips, and the first video. **Gap:** no video; instead "No one has recorded *Tahitian* yet", the gap CTA, and the nearest recorded relatives.
   - *Territory:* the territory summary sentence, map, languages of origin with their recorded share, fellows.
   - *Region / family:* language count, recorded share ("N of 1,262 Austronesian languages are recorded"), top territories, a handful of languages, recorded first.
   - *Fellow:* headshot, language, cohort, territory, link to the story.
2. **Also** chips (rule 6).
3. **Grouped results** with kind tabs and counts; language rows show name, ISO, family, territory and a recorded mark.
4. **Keep exploring:** one row of neighbours (same family or territory), recorded first.
5. **Zero results** (rule 8).

**Measure.** Events: `search_performed` (`query`, `results_count`, `answer_kind`, `match_level`), `search_result_click` (`result_position`, `result_type`, `section`), `search_gap_cta`. Success: search sessions reach the gateway, email capture or a donation more often than the site average; zero-result rate falls; answer-card click-through.

##### Steps

| # | PR | Done when |
|---|---|---|
| 1 | **Data:** the multi-kind index and a PHP resolver, unit-tested against the example cases; replaces `searchfilter()`, which closes #379 | Every row above resolves as written |
| 2 | **Page:** answer card, Also chips, grouped results, events; server-rendered | Example cases render on staging, events in DebugView |
| 3 | **Gap and zero-result CTAs** | Open question 1 settled |
| 4 | **Typeahead** suggests every kind from the same index | Header box shows kinds |

##### Open questions

1. **Gap CTA:** "help record it" (contribute), "notify me when it's recorded" (email capture), or donate? Recommend notify-me as primary, because email capture is the leading indicator, with donate secondary; contribute once `/contribute` exists (2.1).
2. Should an exact ISO or glottocode jump straight to the language page? Recommend no: the answer card is one click, adds context, and keeps the search measurable.
3. Include writing systems as a kind? Recommend later; few people search by script.
4. Subdivisions (Hawaii, Guam's languages) aren't public yet (6.8). Until then, a subdivision name matches nothing of its own.
5. *Settled 2026-11-28:* step 1 moves up to Now #6; step 2 waits for the frame card.

##### Out of scope

Resources, documents, lexicons and captions; blog and pages; in-gallery filtering on archive pages (#378); semantic or AI search.

##### Decision log

- 2026-11-24: Draft. One index and resolver for the typeahead and the results page; the gap is the fundraising surface.
- 2026-11-24: Spec approved. Open questions stay open; 1 must be settled before step 3.
- 2026-11-28: Re-queued. Step 1 (data) moves up to Now #6, since it needs no design; step 2 follows the frame card (9).
- 2026-11-26: Added `Russian` as an example case. Today's `?s=russian` doesn't show Russian on page 1: `searchfilter()` also matches every language originating in the Russian Federation and sorts by date. Fixed by step 1's resolver, not by patching `searchfilter()` (#379).

### 4. Email capture & engagement

#### 4.1 Download gateway follow-ups

*Next.* Each item is detailed in [download-gateway.md → Known gaps](docs/download-gateway.md#known-gaps-and-follow-ups).

- **Anonymization webhook (9b).** Retention anonymizes names and emails in WordPress but tells no other system. Select the affected IDs before the bulk update, queue a `type: anonymize` webhook for each person, and add a Make branch that clears the Airtable People record (and, later, the Mailchimp contact).
- **Retention gaps.** Delivered `person` webhook payloads (name, email) and the free-text organization answer outlive retention; purge them too.
- **Mobile email step.** In the first month, 60% of desktop visitors who saw the modal submitted it, against 7.7% on mobile (a small sample). Review the modal on phones: layout, keyboard behavior, number of fields.
- **Consent and cookies.** The "Receive updates" box is ticked by default, and the visitor cookie is set without a consent step. Decide both before any email marketing starts.
- **Smaller fixes:**
  - Skippable shows no skip button when there's no follow-up form.
  - Disabled doesn't hide the Wikimedia Commons link.
  - External downloads aren't logged.
  - *Skip and download* sends no GA4 `redirect` event.
  - No environment guard on webhooks, so local copies deliver to production Make.
  - Retry times mix time zones.
  - Expired tokens are never purged.
  - Unused schema.
  - Uninstall leaves settings behind.
- **Airtable cleanup.** Dedupe the Download records duplicated by the 2026-09-08 replay, on `download_event_id` ([airtable-sync.md](docs/airtable-sync.md#gateway-webhook-router)).
- **A follow-up question set for the Language Rights report.** Today report PDFs use the general `documents` follow-up form. Design a report-specific set asking who the reader is (journalist, advocate, researcher, government, community member) and what they'll use it for; start from the intake brief in `docs/local_docs/`.
- **For the Mailchimp work (roadmap step 3):** add the language slug to the `intake` webhook payload, so Make can set the `LANG_SLUG` merge field.
- **Security hardening** from the March 2026 review is tracked privately.

#### 4.2 Native forms

*Next (roadmap step 12).*

Replace the Airtable iframe embeds (Submit a video, Submit a document) with native forms: custom REST endpoints and PHP-defined markup, no forms plugin, and data forwarded to Airtable through Make using the gateway's webhook pattern.

- **Report a problem:** a new form for content errors, such as a broken language page or a wrong ISO code.
- **Translate a document:** later, replace the invitation's `mailto:` link with a form.
- **Instrument:** a submit event for each form.

#### 4.3 Visitor engagement profile

*Later. Useful once nurture emails exist to consume it.*

A log of what each email-known visitor engages with, for personalizing retention emails and, eventually, a member's view of their own history.

- **Identity progression:** anonymous (GA4 only) → email-known (gateway or newsletter) → contributor → member. Membership is blocked (8).
- **Build:**
  - an engagement table keyed to `wp_gateway_people` (`visitor_id`, `content_type`, `content_slug`, `event_type`, timestamp)
  - a write hook for page views where the `gateway_vid` cookie maps to a known person
  - a read API that returns what an email hash has engaged with
- **Not now:** a user-facing passport, stamps or accounts.

### 5. Content model

Reference: [content-model.md](docs/content-model.md).

#### 5.1 Content cleanups

*Next. Small admin and data tasks.*

- **People.**
  - Sweep the retired list fields (`board_members`, `staff_members`, `interns_and_volunteers`, `team_banner_*`) from the Board, Advisors and Staff pages, once production is confirmed good.
  - Publish or retire the draft Partners page.
  - Decide whether the Board section should list co-founders first (*Selection order*) instead of alphabetically.
- **Form 990s.**
  - Delete the retired `reports` posts, their attachments, and the database copy of their ACF field group (`group_634b277f68bd7`).
  - Delete the stale "Reports" menu item.
- **Oral-history PDF links.** Three links in admin content still point at the PDF directly: the Language Revitalization page and two FAQs. Point them at its document page, so downloads go through the gateway (#619).

#### 5.2 Video state UI

*Later.* Video pages handle Processing and Private with plain text.

- **Audio-only:** map Airtable's `Type` field (`MovingImage` / `Sound`) to an explicit `media_type`, and show an audio placeholder from that. No detection is needed — the archive already records this. Today the gallery infers it from missing `metadata_width`/`metadata_height`, which is wrong in both directions: 38 videos render as audio, and 6 of 31 audio files render as video, because audio records store the string `N/A` for their dimensions rather than leaving them blank, and `N/A` is not empty. 110 records have a blank `Type`, so decide the fallback (backfill in Airtable, or treat unknown as video) before mapping.
- **Processing:** design the state (#61), with a "notify me when ready" affordance.
- **Private:** a "request access" affordance.
- **Removed:** a tier for fraud or abuse takedowns, separate from creator-private, with its own notice (#4).
- **Thumbnails:** one consistent treatment across all states.

#### 5.3 Video collections

*Later.* Editorial groupings across the archive: by person, by project (the Jewish Languages Project) or by expedition.

- **Model:** a `collections` post type with `description`, `featured_image`, an ordered `videos` relationship and a `collection_type`.
- **Pages:** a `/collections/` archive and a page per collection; optionally, a "Part of" link on video pages.
- **Source:** curated in WordPress; no Airtable sync needed.

#### 5.4 Creators: choose the model first

*Later (decided 2026-09-13).* Creators exist in Airtable and are linked from videos and captions. Before building anything, choose between:

- **A public `creators` post type synced from Airtable.** This is the earlier spec: profile pages at `/creators/{name}/`, relationships to languages and videos, and a nullable `user_id` for future membership.
- **A Creator type on People.** People is private, to protect donors, so this means reworking its lockdown into per-type visibility.

Make the same decision with the contributor program's needs in view (contributor profiles and stories).

#### 5.5 Shared banner definition

*Later. Verified feasible.* The editorial `banner_layout` banner and `revitalization_fellows_banner` are two definitions of the same thing, kept in step by hand.

An ACF Clone field collapses them: a location-less "Global: Banner" group that clones with `display: group` and `prefix_name: 1`, and reuses the editorial banner's field keys. Group-mode clones keep the original keys, so stored content keeps resolving. The editorial side stays byte-identical, and only `revitalization_fellows_banner`'s sub-field keys change. Own PR.

#### 5.6 People modelling

*Later.* `leadership_title` holds the role at Wikitongues for staff and board, but the outside affiliation for advisors, and there's only one per person. Someone who is both an advisor and a former board member therefore shows the same text in both places. Split role from affiliation.

#### 5.7 Video provenance: the archival record

*Draft 2026-11-30. Top of Next once approved. Data only: the display belongs to 9 step 5 and 9.2.*

**Decision needed:** open question 1 doesn't wait for the rest. Then question 9 (the policy first?) and 7–8, then questions 2–5 and the field list.

**The idea.** Airtable already describes each oral history in Dublin Core terms: Creator, Coverage, Rights, Type, Identifier, Publisher. WordPress receives a title, a free-text licence and some links. Publish a short, accurate archival record for every Public video: who speaks, where and when it was recorded, the terms, who published it, and how to cite it. This is the data behind 9's provenance rule (rule 6), and the first step toward academic use. It is **not** all of the 189 Airtable fields. Most of them are workflow, personal or file data, and trust comes from accuracy, not from volume. Academic access and dataset licensing are separate decisions for the organization (Blocked on a decision).

##### Glossary

| Term | Means |
|---|---|
| **Archival record** | The public fields in the table below, one set per video. Not "metadata": in WordPress, `metadata` is already the width/height group |
| **Speaker** | Airtable `Creator [Speakers]`. Dublin Core says Creator; the site says speaker |
| **Recorded in** | `Coverage [Video Nation]` and `[Video Territory]`: where the recording was made. Never the language's origin (6.8) |
| **Recorded on** | `Date Created`. It is not `Date Received`, and not the date inside the Identifier (question 2) |
| **Terms** | The video's record in the Airtable Rights table (9 records: CC0, CC BY-SA 4.0, CC BY-NC 4.0, Protected Copyright…). The site calls these "terms" so they don't collide with the Language Rights report (2.2) or `rights_region` |
| **Publisher** | Who released the recording: Wikitongues or a partner, such as First Languages Australia |
| **Identifier** | `Bisola_20210217_yor`: the record's stable ID, and the edge code in 9 |
| **Citation** | One line built from the record: speaker, identifier, language, publisher, year, URL |
| **Archival policy** | The public page that says how the archive works: what it holds, consent and terms, description, preservation, removal, data use and citation. One page, versioned |

##### Fields

The record publishes these fields and nothing else. Fill rates are for the 1,597 Public records in the Archive sandbox (data to 2026-11-17); confirm them against production before building.

| Field | Airtable | Public records filled | v1? |
|---|---|---|---|
| Identifier | `Identifier` | 1,597 | Yes (already the post title) |
| Speaker | `Creator [Speakers]` (record IDs) | 1,568 | Yes |
| Recorded in: country | `Coverage [Video Nation]` (record IDs → territories) | 1,524 | Yes |
| Recorded in: place | `Coverage [Video Territory]` (record IDs) | 371 | Yes, when present |
| Recorded on | `Date Created` | 165 | Yes, when present (question 2) |
| Duration | `Duration` | 1,586 | Yes |
| Type | `Type` (`MovingImage` / `Sound`) | 1,597 | Yes (shared with 5.2) |
| Terms | `Rights` (record ID → title, visitor description, licence URL) | 1,597 | Yes. Replaces `video_license` / `license_link` |
| Publisher | `Publisher` (record IDs) | 1,597 | Yes |
| Recorded by | `Creator [Videographer]`, `[Facilitator]` | 0 and 19 | No (question 3) |
| Transcript | `Video transcript` | not measured | No (question 4) |

##### Rules

| # | Rule |
|---|---|
| 1 | **Allowlist, not denylist.** Only the fields above are public. A new Airtable field stays private until this spec adds it |
| 2 | **Never public:** contact details, gender, locality, photos, submission-form answers, quality scores, intake notes, removal flags, automation fields, internal notes, file details (codec, bit rate…) |
| 3 | **Only fields that belong to the video.** Language facts (ISO code, Glottocode, family, origin) are read through `featured_languages` when the page renders, never copied onto the video |
| 4 | **A removal request wins.** A record carrying `Removal request` isn't published or exported until a person resolves the flag (question 1) |
| 5 | **The terms decide what can be published.** `Restricted` (archive only) and `Pending` are never Public; when a record has those terms and is marked Public, the integrity check flags it and the archival record is withheld |
| 6 | **Unknown stays unknown.** An empty field is left out, never guessed: no date taken from the Identifier, no place taken from the language |
| 7 | **Linked records travel as arrays of record IDs** with labels, are stored by ID and written as absolute state (CLAUDE.md idempotency). No new Airtable lookup columns: resolve links in Make subscenarios ([airtable-sync.md](docs/airtable-sync.md)) |
| 8 | **Old and new shapes both work.** `video_license` / `license_link` keep working until Make sends the terms record ID. Retire them only after that |
| 9 | **Partners' terms are their own.** Publisher is shown on every record, and nothing here implies Wikitongues can license a partner's recording |

##### Example cases

| Case | Data | Record |
|---|---|---|
| Bisola_20210217_yor | Public; Protected Copyright; recorded in Armenia; no Date Created; no place | Speaker Bisola · Yoruba · Recorded in Armenia · 28 s · In copyright: you can watch it, not republish it · Wikitongues. No "recorded on" line. 9's "Dilijan" isn't in the record, so it doesn't show (rule 6) |
| Ayooluwa_20210217_yor-pcm | Two languages; Protected Copyright | One record, both languages linked. Terms as for Bisola |
| Paul_20160608_wgbc | Public; CC BY-NC 4.0 | Terms CC BY-NC 4.0. The terms record links to the **3.0 US** legal code, so the integrity check flags it before it ships. The swapped YouTube ID is 6.2's problem |
| Gyani_20191227_kgg (Kusunda) | Processing | No archival record yet; the page shows "being prepared" (2.3) |
| A Public record with Restricted terms (5 in the sandbox) | Archive-only licence, marked Public | Record withheld; flagged to staff (rule 5) |
| A Public record with `Removal request` ticked (12 in the sandbox) | Flag ticked; still Public in Airtable and WordPress | Record withheld until a person resolves it (rule 4, question 1) |
| A First Languages Australia recording (66 in the sandbox) | Partner publisher | Publisher: First Languages Australia; the citation names them |

##### Display

Pointer only. The provenance block and citation go to 9 step 5 (video frame) and 9.2 (video pages). The same fields feed a schema.org `VideoObject` (JSON-LD) on each video page. Instrument `citation_copy`.

##### Content: the archival policy

The archival record shows *what* is known about a recording. The policy explains *how* the archive works, so a speaker, a researcher or a partner can trust the record without asking. Academic trust rests on a stated method and on admitting its limits, not on how many fields a page shows. Today the site has no policy. There is an empty draft page, *Archival Methodology* (editorial template, last touched April 2025), an FAQ saying "All videos are accepted", and an `archive@` address. No written policy was found in Drive. The pieces exist in practice: the Rights table, release forms, partner deeds of gift, the Library of Congress workflow and Wikimedia Commons uploads.

**Sections.** Each one describes what the archive does today, from the source listed.

| # | Section | Says | Source |
|---|---|---|---|
| 1 | What the archive holds | Oral histories in any language, recorded by speakers, relatives, communities and partners. What's accepted and what isn't | Submission FAQ, 2.4 guide |
| 2 | Consent and terms | The speaker chooses the terms. The nine terms in plain words, with the standard behind each (Creative Commons, rightsstatements.org). What "Archive only" means | Rights table, release forms |
| 3 | How a recording is described | The archival record's fields, the Identifier pattern (`Name_YYYYMMDD_iso`), ISO 639-3 and Glottocode, and Dublin Core underneath | 5.7 fields |
| 4 | Where copies are kept | The public copies (YouTube, Wikimedia Commons, 752 records) and the deposits (Library of Congress: 1,224 records marked "Archived"), and what each copy is for | `LOC Status`, `Coverage [Wikimedia Commons]` |
| 5 | Partners | Recordings published by partners keep the partners' terms; how a partner deposits recordings | `Publisher`, deeds of gift |
| 6 | Removal and corrections | How a speaker withdraws or corrects a recording, who decides, how long it takes, and what happens to copies elsewhere (YouTube, Commons, deposits) | Step 0's process, once settled |
| 7 | Data use, including AI | Recordings aren't sold or licensed as a dataset. Use follows each recording's terms. The board's position replaces this line when it's taken | Question 6; Native Language AI data FAQ |
| 8 | How to cite | The citation format, with a worked example, and the contact for research questions | 5.7 citation |
| 9 | What we don't know yet | The record's honest gaps: recording dates are known for few recordings, and "recorded by" isn't tracked. What's being done about them | Fill rates above |

**Content rules.**

| # | Rule |
|---|---|
| C1 | **Only what's true today.** Each sentence describes current practice. Plans go in a dated "What's changing" line, or stay out |
| C2 | **Plain first, standard second.** A sentence a speaker understands, then the standard a researcher looks for (CC BY-NC 4.0, InC 1.0, Dublin Core) |
| C3 | **Numbers carry a date.** "1,224 recordings deposited with the Library of Congress, as of …". Never round up, and never "thousands" |
| C4 | **Versioned.** The page shows a version and adoption date, and a short change log at the foot. Citations refer to a version |
| C5 | **The brand word list applies** (9 rule 8). Say "the archive holds", not "collects"; say "recordings", not "specimens"; no "vanishing" |
| C6 | **The removal section matches the real process.** It isn't published until step 0 has settled that process |
| C7 | **The organization owns the words**, and the site owns where they appear. Whoever signs off the consent wording in 2.4 (question 2) signs off sections 2 and 6 |

**Example cases.**

| Visitor | Arrives from | Finds |
|---|---|---|
| A viewer of Bisola_20210217_yor | The terms line "In copyright" on the record | Section 2: watching is fine; republishing needs permission, and how to ask |
| A speaker who wants a recording taken down | Footer, or a search for "remove my video" | Section 6: how to ask, who decides, how long it takes, what happens to copies |
| A linguist citing a Yoruba recording | The record's "Cite" link | Section 8: the format, the record's Identifier, the policy version |
| First Languages Australia | Partner outreach | Section 5: their terms stay theirs; how deposits work |
| A company asking to license recordings for AI training | `archive@` or the page | Section 7: not licensed as a dataset; each recording's own terms apply |

**Placement.** The page lives at `/archive/policy/`, under the Language Archive page, reusing the draft *Archival Methodology* page on the editorial template and inside the prose module ([content-styles.md](docs/content-styles.md)). No new layout. It's linked from:
- every archival record (the terms and citation lines)
- the archive home
- the footer
- `/contribute/record`'s consent section (2.4)
- the submission FAQ

Add a GTM `content_type` row for it (2.1).

##### Steps

| # | Where | Done when |
|---|---|---|
| P1 | Staff, Google Doc | Sections 1–5 and 7–9 drafted from the sources, and signed off (C7). Can start now; no code |
| P2 | WordPress admin | The page is published at `/archive/policy/` as version 1.0, with archive-home, footer and FAQ links and the GTM row. Section 6 follows step 0 |
| 0 | Airtable, by staff | Every `Removal request` and every Restricted- or Pending-but-Public record is resolved in production (question 1) |
| 1 | Airtable sandbox, then production | The 9 terms records have visitor-facing wording and correct licence URLs; `Date Created` has a written definition |
| 2 | WordPress | Fields, field map and tests; the sync accepts both shapes (rule 8). No visible change |
| 3 | Make | The Videos scenario sends the fields as record-ID arrays |
| 4 | WordPress | A backfill keyed on record ID, dry-run by default, run local → staging → production after a production refresh. Not a bulk touch in Airtable, which drops records ([airtable-sync.md](docs/airtable-sync.md)) |
| 5 | WordPress | 6.2 checks terms on every Public video, licence URL against licence title, Restricted or Pending marked Public, and removal flags |

P1–P2 don't depend on steps 1–5 and can ship first. The record's links to the policy come with 9.2.

##### Open questions

1. **Removal requests (urgent).** In the sandbox, 12 Public records have `Removal request` ticked, and all 12 are Public on the local site. What does the flag mean, and who resolves it? Recommendation: check production this week, outside this spec's place in the queue. The video IDs go to the private ops notes, not this file.
2. **Which date is the recording date?** `Date Created` is empty on 90% of Public records. Where it's filled, it differs from the Identifier's date on 168 of 175. Recommendation: show "recorded on" only from `Date Created`, and write down what the Identifier's date means.
3. **Recorded by.** Videographer is empty on every record and Facilitator is filled on 19. Recommendation: leave it out of v1, and decide with 5.4 (creators).
4. **Transcripts.** Valuable for research, but their consent and quality are unknown. Recommendation: not in v1.
5. **Who writes the terms wording?** The Rights descriptions are written to the contributor ("Your video may be used…"). Visitors need their own wording.
6. **Academic access and licensing** (blocked, for the board). Of the Public records, 58% carry terms that don't allow commercial licensing by Wikitongues: BY-NC 519, Protected 399, and 8 that are Restricted, Pending or Undetermined. 112 were published by partners. Consent covered publication, not a dataset. Recommendation: no licensing until the board takes a position on community data rights (CARE principles) and the consent forms are reviewed. Exports, an OAI-PMH feed and deposit with an archive come in a later spec.
7. **Who writes and owns the policy?** No written policy was found. Recommendation: the archive lead drafts it from the sources in the Content table, and the executive director signs it off. Does a written policy or release-form history exist offline?
8. **Is "Archived" a Library of Congress deposit?** `LOC Status` reads "Archived" on 1,224 records, and "Processing Error", "Invalid Video" or "Invalid Thumbnail" on 306. Confirm what each value means before section 4 states a number. The Restricted terms also mention "partner archival institutions": which ones?
9. **Does the policy go first?** Recommendation: yes. P1–P2 need no code, they give academics and partners something to read now, and writing section 6 forces step 0's decisions.

##### Out of scope

A terms-of-use or privacy policy for the website itself; translations of the policy; file details and quality scores; transcripts and translations; dataset export, API, OAI-PMH or DOIs; licensing; creator profiles (5.4); display design (9.2); new Airtable fields.

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-30 | Publish a short allowlist of provenance fields, not all of Airtable | Most of the 189 fields are workflow, personal or file data. Academic trust comes from accurate provenance and a stated policy |
| 2026-11-30 | Dataset licensing is a board decision, not website work | Most Public records' terms don't allow it, partners own their terms, and consent covered publication |
| 2026-11-30 | Add a versioned archival policy page at `/archive/policy/`, which can ship before the record | Academic trust comes from a stated method and admitted limits; the record links to it for terms, removal and citation |

### 6. Data quality & Airtable

Reference: [airtable-sync.md](docs/airtable-sync.md) and [content-model.md → Known data issues](docs/content-model.md#known-data-issues).

#### 6.1 Writing-system and genealogy terms from Airtable

*Next. Found 2026-09-13.*

The sync writes the legacy text fields `writing_systems` and `linguistic_genealogy`. Templates and the `/languages/` filters read the `writing-system` and `linguistic-genealogy` taxonomies, which only the February 2026 migration populated. Edits made since then never reached the terms, and languages created since have none.

- **Fix:** in `wt-airtable-sync`, map both payloads to terms: split on commas, create missing terms, call `wp_set_object_terms()`, and keep the text fields.
- **Catch up:** refresh from production and re-run the migrations for every language (local → staging → production).
- **Guard:** add the check to the data integrity command (6.2).

#### 6.2 Data integrity checks

*Later. Low effort.* A weekly `wp wt integrity check`, specified in [testing-strategy.md → Layer 5](docs/testing-strategy.md#layer-5--data-integrity-planned). It reports, and never blocks deploys. It checks for:

- duplicate ISO codes and names
- blank ISO codes, and slugs that don't match the ISO code
- missing standard names (#53)
- taxonomy terms out of step with their text fields
- Airtable records with no WordPress post
- **mapped field values that differ between Airtable and WordPress.** Compare values, not
  timestamps. Airtable's `last_modified` fires on automation and formula churn — 843 and 602
  video records were bumped on two days in April 2025 — so a timestamp comparison reports ~78%
  of the archive as diverged while the real figure is 0.4%. A presence check does not catch
  this either: the records exist, their values are stale (found 2026-10-04, see 6.3)
- **video links that point to another record's media.** Found 2026-11-24: Paul's Gallo
  (`Paul_20160608_wgbc`) and Lau (`Paul_20141028_llu`) records hold each other's YouTube IDs
  in Airtable, so each page embeds the other video. Dropbox was right. Checks, per video:
  - the YouTube title (Data API `videos.list`, 50 IDs a call, about 200 calls for the archive)
    names the record's speaker and language: "Paul speaking Gallo"
  - the YouTube duration is within a few seconds of the record's `Duration`
  - no YouTube ID is on more than one record
  - the Dropbox filename contains the record's speaker, date and ISO code (filenames vary:
    `Paul_s1_M_20141028_llu`)

#### 6.3 Airtable reconciliation

*Later.*

1. **Incomplete WordPress records.** 520+ languages arrived without some fields. Fix it at the source: make the fields required in Airtable, and handle gaps before sync.
2. **Airtable records missing from WordPress.** As of March 2026: 2 languages, about 3 videos, 60 captions and 130 lexicons. Each is created when its record is next edited.

   **Bulk-touching does not reliably close the gap — it can open one.** Measured 2026-10-04: an
   Airtable edit stamped ~40 video records within two minutes; the sync wrote 29 and silently
   dropped 11, which were never retried. The `TriggerWatchRecords` cursor advances past a
   timestamp once a run hits its per-run record cap, so records sharing that timestamp fall
   behind it permanently. `plan.md` has catalogued "max records = 1" as an open blueprint issue;
   that cap is the likely cause. Raising it reduces the odds but does not remove them, because
   any batch larger than the cap straddles the cursor the same way. The value-divergence check
   in 6.2 is what actually detects this.

3. **Stale values on records that do exist.** Measured 2026-10-04 against a full Airtable
   export (1,862 video records): `public_status` differs on 8, every one of them `Public` in
   Airtable and `Processing` in WordPress — released oral histories that the site still gates
   behind "we're still processing this video", suppressing the embed and the downloads.
   `youtube_id` differs on 0; `Width` on 36. All 8 carry the same bulk-edit timestamp, so this
   is the same mechanism as above, not a separate fault. Re-touching those records individually
   clears them.

4. **`N/A` written into a number field.** Audio records carry `Width`/`Height` of `N/A`, which
   the sync passes through into ACF *number* fields. Normalise at the sync boundary, or stop
   depending on dimensions once `media_type` exists (5.2).
5. **Airtable table bloat.** The Videos table has 188 fields, mostly computed or lookups. Resolve linked records in Make subscenarios, as Captions already does, then delete the computed columns. Don't add more lookup fields. This is not only tidiness: computed columns are what drive the `last_modified` churn in 6.2, and that churn is what consumes the per-run record cap in 6.3.2.

Two related gaps:

- **Resources:** about 907 WordPress posts against 204 Airtable records. They must be reconciled before resources can sync.
- **Deletions don't propagate.** Agree a soft-delete convention (set the status to trash in Airtable first), or add a delete endpoint.

#### 6.4 `nations_of_origin` migration

*Done 2026-11-17; see the [archive](docs/plan-archive.md).* Nations of origin are territory links now. The number stays so later items keep theirs.

#### 6.5 Language names and caption IDs

*Later.*

- Languages without a standard name fall back to the ISO code (#53).
- Comma-form names ("Gondi, Southern") read badly (#54). Choose between reordering them for display and fixing the data.
- Caption file IDs join languages with `,` instead of `+` (#72).

#### 6.6 Airtable change notifications in Slack

*Later.*

- **Plugin.** Add a `changed` diff to `Sync_Controller::sync()` responses. Read each mapped field's current value before writing, compare it after resolving the incoming value, and return only what changed: `{"field": {"old": …, "new": …}}`. On creation, return every written value with `"old": null`. Leave `video_thumbnail_v2` out.
- **Make.** After the sync request, post to Slack only when the record was created or `changed` is non-empty, for example `[Videos] Updated "Polynesian" — public_status: draft → publish`. Resolve relationship IDs to titles with a "Resolve WP Post" subscenario (`GET /wp/v2/{post_type}/{id}?_fields=id,title`, reusing the media-upload credentials). Each environment posts to its own channel.

#### 6.7 Canonical language registry

*Long-term.* A specification for a sourced language registry lives in `docs/local_docs/` (not committed): Glottolog, Wikidata and ISO 639-3 identifiers, with per-field provenance and licensing. It would inform 6.3–6.5 and replace hand-maintained language data. No website work is scheduled.

#### 6.8 Language geography across Airtable, Make and WordPress

*Spec approved 2026-11-20. Phases A and B's maps slice are done; history is in the [archive](docs/plan-archive.md). Working files (Airtable exports, the origin review and its results) are kept outside the repo.*

##### Glossary

| Term | Meaning | Airtable | WordPress |
|---|---|---|---|
| **Territory** | An officially assigned ISO 3166-1 place (249) | Territories (renamed from Nations, plus the 49 coded rows moved in) | `territories` post |
| **Subdivision** | A place below ISO level, inside one territory | Subdivisions (renamed from Territories, plus 6 non-ISO states moved in) | `subdivisions` post |
| **Origin** | The territories where a language is traditionally spoken (indigenous to) | Subject [Nation of Origin] (name kept) | `nations_of_origin` |
| **Also spoken in** | A language's territories minus its origin | derived | derived |

##### Rules

1. A territory is an officially assigned ISO 3166-1 place.
2. A language's territories are every place a local population speaks it. Origin is a subset of them, and may be empty (diaspora languages such as Romani).
3. A subdivision means "spoken in this part of the territory", whether or not the territory is an origin. Its territory is always one of the language's territories.
4. Never stored, always derived: "also spoken in", and a territory's nation.
5. Non-ISO states are subdivisions of their ISO territory, following ISO 3166-2 where it lists them (Abkhazia GE-AB, Kosovo RS-KM, Transnistria MD-SN).
6. Everything is keyed on Airtable record IDs. A row that moves table gets a new record and ID; one cutover re-stamps WordPress while Make is paused. No dual-ID support.

##### Example cases

| Language | Territories | Origin | Subdivisions |
|---|---|---|---|
| Tahitian | French Polynesia | French Polynesia | — |
| Hawaiian | United States | United States | Hawaii |
| Chamorro | Guam, Northern Mariana Islands | Guam, Northern Mariana Islands | — |
| Abkhaz | Georgia, Russia, Turkey | Georgia | Abkhazia |
| Tibetan | China, India, Nepal | China | Tibet AR; Sikkim and three more (India) |
| English | UK, Dominica, Saint Kitts and Nevis… | UK | — |
| French | France, Belgium, Switzerland, Lebanon… | France, Belgium, Switzerland | — |
| Romani | several | — | — |

##### Display

- **Language page:** "Place of origin" or "Places of origin", by count (replaces today's "Territories of origin" in `meta--languages-single.php`), then "Also spoken in"; "Spoken in" when there is no origin.
- **Map:** for each territory, draw the subdivisions the language lists there, else the whole territory; origins primary. No per-language map setting.
- **Territory sidebar:** ISO territories with at least one language.
- **Territory pages:** their subdivisions, each with its languages, then the rest. Subdivisions have no pages or routes of their own.
- A non-ISO subdivision may be named on its own on a page; maps keep its disputed-area hatching.

##### Steps

- [ ] **Airtable sandbox:** rename Territories → Subdivisions, then Nations → Territories; move the 49 coded rows and the 6 non-ISO states as new records; add South Sudan's code (SS).
- [ ] **Origins:** apply the reviewed changes for the 46 multi-origin languages (2026-11-20) in the sandbox, then in the real base after approval.
- [ ] **Also spoken in:** decide its storage, a presence table (one row per language and territory, with a source) or a link field; seed it from open sources (Glottolog, the Nations official-language columns, Unicode CLDR).
- [ ] **Sync territories:** Make sends each language's origins (Nation of Origin) and presence as two complete lists of record IDs; the sync writes `nations_of_origin` = origins and `territories` = presence ∪ origins, through ACF so the territory pages' Languages field updates too. Rule 2 is enforced here and nowhere else. Until presence exists in Airtable, `territories` stays the February 2026 copy.
- [ ] **WordPress**, in small PRs that read both data shapes: the map rule, territory pages, the sidebar rule, the labels.
- [ ] **Cutover:** pause Make, move the rows in the real base, re-stamp WordPress posts and the map shape table, resume Make.
- [ ] **Maps:** add the province-level layer and subdivision shape codes, then rebuild (about 626 maps). Gets its own spec.
- [ ] **Remove the maps' origins fallback** (temporary since maps v1: a language with no territories draws its origins). Do it after the territories sync, once every origin is a territory; a rebuild and `wp wt-maps doctor` should show no change. Removing it earlier drops the maps of the ~490 languages with origins and no territories.

##### Open questions

1. About 50 single-origin languages record the sovereign instead of the coded territory (New Caledonia's ~35 languages and Tahitian → France). The 2026-11-20 review covered only multi-origin languages.
2. Retired ISO 639-3 codes (229 records): merge each into its successor, or keep it as historical?
3. Records that aren't single languages: `apa` (a collective code), `fre` (a duplicate of `fra`), and the macrolanguages Akan, Latvian, Norwegian and Sanskrit.
4. Storage for "also spoken in" (Steps).
5. Whether WordPress may edit synced archive data at all, or synced fields become read-only in wp-admin. Applies to every field `wt-airtable-sync` writes.
6. Nagorno-Karabakh: a WordPress page with no Airtable record.
7. The 2,641 subdivision proposals for languages with an origin and no subdivision, to review under the new rules.
8. Phase A loose ends: check Ngundu, Darkhat and Korean Sign Language; 42 multi-origin records list their origins in reverse order; Slovenian Sign Language has no origin in Airtable; `yug` and `yim` have no WordPress post; six records share the identifier `wart`.

##### Out of scope

Subdivision pages and routes; historical origin as a field; cell-based geography (H3); Ethnologue data without a licence; reorganizing Airtable beyond the two renames and row moves.

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-19 | A territory is an officially assigned ISO 3166-1 place | One standard; Greenland and Guam are places in their own right |
| 2026-11-19 | The territory sidebar lists ISO territories with at least one language | Not only UN members; empty places add noise |
| 2026-11-19 | Subdivisions get no pages or routes; they are listed on their territory's page | Keeps the work finishable |
| 2026-11-19 | Non-ISO states are subdivisions of their ISO territory | Follows rule 1; display may still name them alone |
| 2026-11-19 | Origin means traditionally spoken in (indigenous to), not historical origin | Attestable; historical origin is contested and belongs in prose |
| 2026-11-19 | The Airtable origin field keeps its name; "Traditionally spoken in" is a label | Archival policy |
| 2026-11-19 | Map focus is per territory: its listed subdivisions, else the whole territory | Precise without dropping territories; no per-language setting |
| 2026-11-19 | Subdivisions outside the origin are kept | One meaning for subdivisions |
| 2026-11-19 | Rename the Airtable tables; moved rows become new records with new IDs | Each name means one thing; no dual-ID support |
| 2026-11-19 | Make is paused during the cutover | Nothing syncs mid-change |
| 2026-11-19 | A diaspora language may have no origin | Choosing one by convention would be a false claim |
| 2026-11-20 | Make sends origins and presence as two lists; the sync writes territories as their union | Rule 2 in one place; absolute state; the archival origin field stays the only source of origins |
| 2026-11-20 | Maps v1 ships with the origins fallback, documented as temporary; `territories` stays the February copy until presence exists | Nothing new to build now; the February copy holds ~66 real extra places the review hasn't replaced |
| 2026-11-20 | Origin review approved for 46 languages (186 decisions); retired codes, `apa` and Wikitongues codes set aside | Evidence from Glottolog; one decision per card |
| 2026-11-23 | The sidebar origin header reads "Place of origin" or "Places of origin", by count | Frederico's request; ships with the WordPress label step |

### 7. Engineering foundations

None of this blocks feature work (decided 2026-09-13).

#### 7.1 Operations

*Next.*

- **Server cron.** WP-Cron only runs on page views, and the gateway's webhook delivery and retention jobs depend on it. Add a cPanel cron on production and staging that runs `wp cron event run --due-now` every 5 minutes.
- **Vulnerability monitoring.** WPScan in CI was dropped when its API stopped being free. Install Patchstack or Wordfence on production instead.
- **Plugin audit.** Confirm which third-party plugins production still needs, and uninstall the rest.

#### 7.2 PHPStan baseline

*Ongoing.* On 2026-09-13 the baseline held 473 suppressed errors across 192 entries. That's up from 424, because the gateway and sync plugins joined PHPStan's scope; most are `get_field()` calls in templates. Fix a file's entries when you touch the file, then regenerate the baseline. There is no zero deadline.

#### 7.3 Tests

*Later.* [testing-strategy.md](docs/testing-strategy.md) specifies each layer.

- **Integration tests (Layer 3):** PHPUnit with `WP_UnitTestCase` against MySQL in CI, for REST endpoints, gallery queries, search and post type registration.
- **End-to-end and visual regression (Layer 4):** Playwright, with screenshot baselines for key templates. The baseline captures whatever exists when it's built.
- **Docker** for a reproducible local environment, if contributor onboarding needs one.

#### 7.4 Front-end build

*Later.* Stylus is largely unmaintained, and `npm audit` flags it (dev-only).

- **Option A, Dart Sass (recommended):** near one-to-one syntax. Rename the `.styl` files to `.scss`, adjust the imports, and replace the `$blue(tint)` function with `color.mix()`.
- **Option B, PostCSS and Vite:** CSS custom properties, plus a bundle for the theme's JavaScript. A larger change; A can come first.
- **Related:** version the compiled `main.css` so browsers don't keep stale styles, and move jQuery code (gallery pagination included) to plain JavaScript.

#### 7.5 Performance

*Later.* There is no production visibility into load times or queries. Known risks:

- territory pages with hundreds of languages (India 403, China 249, Brazil 200, USA 197)
- continent pages, whose fellows query has one `LIKE` clause per territory (#533; Asia has 215)
- relationship fields that hydrate full post objects

Set baselines for the language, territory, region and search pages, and monitor them with Query Monitor on staging or a scheduled synthetic check. Already done: territory pages read raw language IDs.

#### 7.6 Smaller items

*Later.*

- Move secrets from `wp-config.php` into a `.env` file (`vlucas/phpdotenv`), the separable part of the Bedrock evaluation.
- An accessibility (ADA) evaluation.
- **Editorial styles, left open by 7.8** (shipped; [content-styles.md](docs/content-styles.md#editorial-pages-shared-tokens)): move editorial sizes to rem with the mobile type shrink; what red means in the brand; report button corners and heading sizes.
- A deploy health check that covers more than the homepage.
- Internationalization (long-term).
- **Resource card ability dedupes on URL.** `wikitongues/add-resource-card` refuses any URL already on the Resources page. That one check does two jobs: making retries safe, and an unplanned "one card per URL" content rule. It wrongly refuses genuine cards that share a URL, and lets the same resource through under a variant URL. When a second write ability lands, give all write abilities a caller-supplied request ID for retries, and add content rules only where someone asks for them.

#### 7.7 Content styles: one prose module

*In progress.* `prose.styl` and `.wt_prose` exist, and three surfaces use them: editorial text rows, the fellow "About" block and blog posts. The rules and decisions are in [content-styles.md](docs/content-styles.md). Still to migrate, one at a time and each checked against before-and-after screenshots of the pages that use it:

- **`page.php`** (`.entry-content`) and **FAQ items** in galleries, which want a `--compact` variant.
- **Careers**, **Archive success** and the **giving campaign**.
- **Retire the text row `image` / `image_caption` fields.** Images now go in the WYSIWYG; Valbina's profile is the only user, and her photo moved into her text locally on 2026-10-15; make the same edit on staging and production first. Remove them from the ACF JSON *and* trash them in the admin (deleting the JSON alone doesn't), then drop the field branch in `text-layout.php`.
- **Strip `.main-content` to layout** last. It is still both a layout box and a tag stylesheet (`ul li { float: left }`); the Revitalization application page's list is the last thing that depends on its float rules.

#### 7.10 Secret scanning: act on alerts, close the gaps

*Now, #4.* Detection already exists. Since February 2026 ([#459](https://github.com/wikitongues/wikitongues.org/pull/459)), this repo has had GitHub secret scanning and push protection, plus a TruffleHog check on every PR to `main`. That check scans only the PR's diff and reports only secrets it can verify are live (`--only-verified`). The typeahead token was flagged the day scanning was turned on, and the alert sat unread until Airtable revoked the token nine months later. What's missing is someone acting on alerts, and coverage for the private repo.

**Entities**

| Term | Meaning |
|---|---|
| Alert | A GitHub secret-scanning alert on this repo (Security tab). It covers full history, not just new commits |
| PR scan | `.github/workflows/security.yml`: TruffleHog on the PR diff |
| `wikitongues/typeahead` | Private, on GitHub's free plan, so it has no GitHub secret scanning or push protection |

**Rules**

- **Clear the backlog.** Every open alert is resolved at the provider (revoked or rotated), then closed on GitHub with the reason "revoked". Done when no alerts are open. Details are tracked privately, not in this file.
- **Alerts reach a person.** Repo admins watch the repo with *Custom → Security alerts* turned on, so a new alert sends an email. Validity checks are on, so each alert shows whether the secret still works.
- **The PR scan fails on unverifiable secrets too.** Replace `--only-verified` with `--results=verified,unknown`: a revoked or unreachable key also fails the check. Known false positives go in an exclusions file, one reason per entry.
- **Cover the private repo.** The same TruffleHog workflow runs on every PR in `wikitongues/typeahead`.
- Public identifiers (Airtable base, table and field IDs, the GA4 measurement ID, publishable keys) are not secrets and must not fail a check.

**Example cases**

| Case | Expected |
|---|---|
| A push contains a live Airtable token, even inside built JS | Push protection blocks it; if pushed anyway, the PR check fails |
| A PR adds a revoked or unverifiable token | PR check fails (today it passes) |
| A PR adds an Airtable base ID or the GA4 measurement ID | Passes |
| GitHub flags a secret in an old commit | A repo admin gets an email that day and resolves it |
| A PR to `wikitongues/typeahead` adds a key | PR check fails |

**Open questions**
1. Who watches the alerts: one named person, or two for cover?
2. Add a weekly scheduled job that fails while any alert is open? Reading alerts needs a token with secret-scanning access (the default `GITHUB_TOKEN` may not have it), so that's one more credential to manage.

**Out of scope:** secrets in the database; moving `wp-config.php` secrets to `.env` ([7.6](#76-smaller-items)); what visitors download ([7.11](#711-browser-credential-scan)).

#### 7.11 Browser credential scan

*Now, #5.* Check what visitors actually download, which a repo scan can miss.

**Rules**

- A Playwright script loads a fixed page list on a target URL (local or staging): home, archive search, a language, a video, a territory, the giving page, the Language Rights hub.
- It records every response body (HTML, JS, JSON) and the page's `window.*Settings*` objects, and scans them with TruffleHog, the same detectors as the PR scan in 7.10.
- It reports the URL and the rule that matched, never the matched value.
- It runs from the deploy workflow against staging; a hit blocks the production deploy. It can also be run by hand.
- This is the first Layer 4 piece of [7.3](#73-tests).

**Example cases**

| Target | Expected |
|---|---|
| A page loading the old typeahead bundle | Flagged |
| The site today (search index shipped 2026-11-23) | Clean |
| A page with the GA4 measurement ID | Clean (allowlisted) |

**Open question:** do third-party scripts (FundraiseUp, GTM) get scanned, or skipped as not ours?

**Out of scope:** logged-in and admin pages.

#### 7.12 Analytics event naming audit

*Next.* Raised 2026-11-28, while setting up GTM for the banner and map events.

**Decision needed:** one naming rule for data-layer events and parameters, and which existing names to rename.

**Problem.** A parameter name is shared across every event and becomes the GA4 custom dimension's key, so a generic name claims a word for one feature. The maps' `input` (`mouse`, `touch`, `list`) is the clearest case: nothing in the name says it is about maps or how a place was chosen.

**Today (inventory to complete in the audit)**

| Source | Events | Parameters |
|---|---|---|
| Download gateway | `resource_download_click`, `_gate_open`, `_gate_submit`, `_redirect` | `language_slug`, `download_source`, … |
| Site banner | `site_banner_view`, `_click`, `_dismiss` | `banner_id`, `cta_type` |
| Maps | `map_place_show`, `map_place_open` | `place_name`, `place_id`, `place_kind`, `input` |
| Language Rights | `rights_paper_click`, `rights_updates_signup`, `rights_updates_subscribed`, page context | `rights_page`, `rights_region`, `rights_country`, `report_version`, `release_status`, `cta_location` |
| Site-wide | `donate_cta_click` | `cta_location` |

**Rules to decide**

- Events: `<feature>_<object>_<action>`, which most already follow.
- Parameters: generic only where they mean the same thing on every event (`cta_location`, `content_type`); otherwise prefixed by feature (`map_input`, `banner_id`).
- A rename follows the order-independent rule in CLAUDE.md: the code sends both names, GTM and GA4 switch, then the old name is dropped. GA4 history stays under the old dimension.

**Also found 2026-11-28**

- **GTM "Click" tag** (All Elements, All Clicks). It sent `click` to a placeholder ID (`G-1234`), so it recorded nothing; pointed at the real property, it would clash with GA4's enhanced-measurement `click`. Paused. Decide what it was for, then rebuild it with a distinct name and parameters, or delete it.
- **Fixed script versions.** About 14 enqueued scripts in our code keep a fixed `?ver=` while their code changes, and the server caches scripts for about two weeks, so returning visitors run old code. The map and banner scripts were moved to file-time versions (#796); apply the same to the rest.

**Out of scope:** FundraiseUp's own events, and GTM tag and variable labels, which can change freely.

### 8. Membership (blocked on the board)

What membership means for Wikitongues (its scope, benefits, feel and impact) is a board decision that sits above website work. Nothing here starts until the board makes it. The contributor program's identity progression (email-known → contributor → member → fellow) and the visitor engagement profile (4.3) prepare the ground.

- **Language passport:** a member's view of their own engagement: languages explored, territories visited, videos watched, downloads.
- **Gamification:** stamps for core actions, and an onboarding flow. Write a separate spec first.
- **Community and learning platform** (raised 2026-11-24): BuddyBoss and LearnDash licences, planned as Black Friday purchases, for the organization's next big project. Accounts, profiles and courses are membership-shaped, so the platform needs this section's decision, or a spec that says why it doesn't, before any build.

### 9. Design system & brand

*Draft 2026-11-28. Steps 0–3 are queued (Now #7) once this spec is approved; nothing gets built before that.*

**Decision needed:** approve the glossary, the rules and the order of steps, then open questions 1 and 2. Display waits for the territory board review.

**The idea.** A few pieces of the site already work: the language and video cards, the video page and the gallery. They share one grammar: a 16:9 leaf-corner frame, a person named on it, a code beside it. Grow that seed into a small set of shared parts, then move pages onto them one at a time. Don't restyle the archive all at once. The direction is film and the editor's pen: frames on a contact sheet, marked by an editor who chose them. Science comes in as method, as in a field notebook, and the stance is exchange and knowledge passed down, never expedition. This workstream builds the parts and the brand reference. Each page's redesign stays in its own spec (2.3, 3.3, 9.2) and uses the parts.

##### Glossary

| Term | Means |
|---|---|
| **Frame** | The 16:9 leaf-corner unit. It holds a voice (video still), a place (locator map) or a state. Built once |
| **Frame card** | A frame plus a name line (name, ISO code) and a state line. Used for languages, videos and territories |
| **State** | Recorded, Being prepared, Not yet recorded. These are display labels for 2.3's *recorded*, *being prepared* and *gap*: same data, one label each |
| **Collection** | A grid of frame cards with wt-gallery's grammar: columns, pagination, filters |
| **Skeleton** | The shape a part keeps when its data is missing or still loading |
| **Edge code** | The video ID (`Bisola_20210217_yor`) set along a frame, like the printing on a negative |
| **Provenance** | Speaker, language, where and when it was recorded, who filmed it, and the terms (licence) |
| **Mark** | An editor's red pen or highlight. It means a person chose something |
| **Surface** | A template a visitor can land on: 40 page templates in the theme and 9 gallery templates |
| **Brand reference** | The design system's README: how the work should feel. This plan says what to build next |

##### Rules

| # | Rule |
|---|---|
| 1 | **One order of work.** Design steps queue like any other item. No design PR ships unqueued, and no part ships without a page that uses it |
| 2 | **Parts before pages.** A page uses the shared parts. A new part needs a line in its page's spec saying why the existing ones don't fit |
| 3 | **Skeletons everywhere: show more, explain less.** A frame with no data keeps its shape and says one line at most, never a paragraph. Loading keeps the layout still |
| 4 | **Real records only.** Every part is specified and reviewed against the example cases below, never placeholder text |
| 5 | **Marks mean an editor chose.** Red pen and highlight appear only where a person decided something: featured, corrected, first of its kind. Never as decoration |
| 6 | **Provenance on every frame that shows a person.** The speaker is named and the terms are stated plainly, including when reuse isn't allowed |
| 7 | **Motifs come from the archive's own records:** edge codes from IDs, maps from the shape table. No texture or props: no sprocket holes, grain, sepia or compass roses |
| 8 | **No colonial or extractive words.** The brand reference keeps the list (discover, uncharted, remote, vanishing, collect, specimen, exotic) and what to use instead |
| 9 | **One token set.** The design system's `tokens.json` is the source; Stylus variables map to it. Drift gets fixed, never added to |
| 10 | **Nothing ships unmeasured.** Each page takes a 4-week baseline before its redesign ships, and it keeps every GA4 event it had |

##### Example cases

| Case | Data | Result |
|---|---|---|
| Yoruba | 33 videos; Olaniyan's is featured | Frame: Olaniyan, captioned "Olaniyan speaks Yoruba". Name line "Yoruba · yor". State "Recorded · 33 oral histories" |
| Kusunda | 1 video, still Processing | Frame: "Gyani's oral history is being prepared." State "Being prepared". Nothing tries to play |
| Ghotuo | 0 videos; home Nigeria | Frame holds the locator map. State "Not yet recorded". No paragraph explaining the gap |
| Any of the 16 languages with no map | No video, no place | Skeleton frame with the name; never a broken image or an empty grey box |
| Bisola_20210217_yor | Protected copyright; recorded in Dilijan, Armenia | Edge code along the frame. Provenance says it can be watched, not republished |
| Ayooluwa_20210217_yor-pcm | Two languages | One frame, two codes; the card links both languages |
| Nigeria | 12 of 493 recorded | Frame holds the map, with a ledger bar. The count says how it was counted (2.3 rule 7) |
| A gallery's second page | AJAX pagination | Skeleton frames at full size while it loads; nothing shifts |

##### Display

Not settled. The territory board tries seven treatments on these records: contact sheet, instant frame, edge code, field notebook, exchange, lineage card, and words and tropes. What survives review goes into the brand reference (step 0), then into this section.

##### Steps

| # | PR | Done when |
|---|---|---|
| 0 | **Brand reference:** the design system README gets the direction, the principles (rules 3, 5–8) and the word list. The site's "Discover new languages…" copy changes with it | Approved; no other "discover" copy left on the site |
| 1 | **Surface ledger** in a new `docs/design.md`: every surface and its state (old, migrated, no change needed) | All 49 templates listed. The redesign is done when this table is |
| 2 | **Tokens:** reconcile Stylus with `tokens.json` (the drift table from the analysis) | No visual change; lint clean |
| 3 | **Frame card**, all three states plus the skeleton, as one PHP template and one Stylus partial; first used by `gallery-languages.php` | Example cases render on staging |
| 4 | **Collection:** gallery grammar with skeleton pagination | The gallery case holds still |
| 5 | **Video frame:** edge code and provenance (data from 5.7), for 9.2 | Bisola and Ayooluwa render as written |

Pages follow in their own specs, in this order: search (3.3), language and territory (2.3), then video pages (9.2, to be written).

##### Open questions

1. **Skeletons vs 2.3 rule 2** ("a section with no data doesn't render"). Proposal: both hold. A frame keeps its shape (rule 3); a whole section with nothing to show still doesn't render. Confirm.
2. *Settled 2026-11-28:* steps 0–3 are Now #7, just before 3.3 step 2.
3. **Video pages:** a new spec, 9.2, written after step 5? 2.3 lists them out of scope.
4. **Graphik International** for endonyms in non-Latin scripts: load it in step 2, or wait until 2.3 shows endonyms?
5. **Marks in production:** a small set of drawn SVG marks, or a handwriting font? Recommendation: drawn SVG marks. A font makes every note look the same and reads as a gimmick.

##### Out of scope

A whole-archive restyle; logo and identity rework; print, social and email templates; admin screens; Figma library sync; new Airtable fields (who taught a speaker is an idea, below).

##### Decision log

| Date | Decision | Why |
|---|---|---|
| 2026-11-27 | Design work is a workstream in this plan, not a second plan | One order of work; a separate design plan would compete with it |
| 2026-11-27 | Video pages are in scope; the whole archive isn't, all at once | Focus. The surface ledger (step 1) keeps everything else in view |
| 2026-11-27 | Direction: film and the editor's pen, science as method, exchange and passed-down knowledge. Not expedition | Expedition imagery is colonial by default; exchange keeps the curiosity without the taking |
| 2026-11-28 | Skeleton states everywhere: show more, explain less | Rule 3 |
| 2026-11-28 | Steps 0–3 queued just before search step 2 | The search answer card and the 2.3 hero are the frame card |

---

## GitHub issues

Open issues, and where each is tracked (2026-09-13):

| Issue | Tracked in |
|---|---|
| [#379](https://github.com/wikitongues/wikitongues.org/issues/379) Searching "russian" finds nothing | 3.3 step 1 (Now #6) |
| [#58](https://github.com/wikitongues/wikitongues.org/issues/58) Video thumbnails missing in search | 3.3 step 2 (Now #8) |
| [#378](https://github.com/wikitongues/wikitongues.org/issues/378) Gallery: dynamic querying | 3.3, designed with the results page |
| [#377](https://github.com/wikitongues/wikitongues.org/issues/377) Gallery: post-type fallback | [gallery.md → Known gaps](docs/gallery.md#known-gaps) |
| [#61](https://github.com/wikitongues/wikitongues.org/issues/61) "Processing" video page undesigned | 5.2 |
| [#4](https://github.com/wikitongues/wikitongues.org/issues/4) "Removed" videos | 5.2 |
| [#53](https://github.com/wikitongues/wikitongues.org/issues/53) Languages without standard names | 6.2, 6.5 |
| [#54](https://github.com/wikitongues/wikitongues.org/issues/54) Comma-form language names | 6.5 |
| [#72](https://github.com/wikitongues/wikitongues.org/issues/72) Caption file ID separators | 6.5 |
| [#533](https://github.com/wikitongues/wikitongues.org/issues/533) Fellows query on continent pages | 7.5 |

## Ideas

Unprioritized. An idea moves into a workstream when data or capacity says so. Collected from the product roadmap's backlog and the readme's old to-do list.

- **Discovery:**
  - country landing pages
  - a "Guess the Language" game
  - galleries in place of carousels
  - archive filters, and an interactive taxonomy on language pages
  - a fellowship taxonomy archive
  - search results grouped by type
  - lineage on a recording: ask the speaker who taught them the language, and show it in the video's provenance (needs an Airtable field; see 9)
- **Storytelling:**
  - an About page refresh
  - an "Our impact" page with cohort stories
  - numbers at a glance
  - a fellowship information page
  - press and speaking
  - more testimonials
  - earmarked giving
- **Language pages:**
  - external resource links (Wikimedia, OLAC, Ethnologue, Omniglot), and clearer presentation of them
  - continent of origin
  - audio-only entries
  - a caption submission CTA (the PCF/Amara partnership)
  - links between fellows and their languages
- **Video pages:**
  - transcripts and translations
  - video authors and licensing notes: now in 5.7
  - ethics notes
  - metadata toggles for multi-language videos and on mobile
  - embeds for videos that aren't on YouTube
- **Site-wide:**
  - a mobile style pass
  - 404 styling
  - an alert banner shown only to visitors who haven't been by in a week
  - an "About" dropdown in the header
  - browser notification opt-in
  - expiry for career posts
- **Admin:**
  - *Principle: show more, tell less.* An empty admin page shows the shape of what it will hold, as a skeleton state with plain visual placeholders, instead of instructions or example text. Apply it across the admin once the plan ships; the Site banner page is the first candidate: one banner open with its empty fields, and a preview of the strip with plain placeholder blocks where the message and button go ([archive](docs/plan-archive.md))
- **Fellows and toolkit:**
  - micro-blogging on fellow pages
  - newsletter, language and donate prompts in the Revitalization Toolkit

## Decided against

- **Bedrock** (2026-02-28): the host's web root can't be moved cleanly, and most plugins can't be managed through Composer.
- **A donation ask inside the download modal** (2026-03-25): the post-download email carries the ask.
- **A reporting screen for the download gateway** (2026-04-12): Airtable views and a database client cover it.
- **Gating Form 990s** (2026-09-11): public-disclosure documents stay one click away.
- **A separate Donors post type** (2026-09-13): donors are a People type.
- **A Google Ads monthly grant** (roadmap).
