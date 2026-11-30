# Fundraising

The **Fundraising** admin page (top of the admin menu, under the Dashboard) is the home of every fundraising setting on the site (plan 1.1). Settings move into it over time instead of living in code or in scattered option pages.

## Table of Contents

- [The page](#the-page)
- [Gap ask](#gap-ask)
- [Moving here later](#moving-here-later)

---

## The page

An ACF options page and field group, both in `acf-json` (`ui_options_page_wt_fundraising.json`, `group_wt_fundraising.json`), with values stored as options (`options_{field}`). Code reads them through `includes/template/fundraising.php`, which falls back to defaults so the site renders before anyone saves the page. After editing either JSON file by hand, bump its `modified` so the admin offers to sync.

## Gap ask

Shown on the search results page when the answer is a language with no recording (plan 3.3).

| Field | Default |
|---|---|
| Header (`gap_ask_header`) | No one has recorded {language} yet. |
| Body (`gap_ask_body`) | Only {recorded} of the {total} languages in our archive have an oral history. Gifts fund the work that records languages like {language}. |
| Button label (`gap_ask_button`) | Donate |
| Button link (`gap_ask_link`) | `FUNFLYUUBYT`, the General Fund campaign |
| Note (`gap_ask_note`) | Gifts support all of Wikitongues’ work. |

- **Placeholders:** `{language}`, `{recorded}` and `{total}` are filled at render (`wt_fill_placeholders()`).
- **Link:** a FundraiseUp campaign key opens its form over the page (`?form=KEY` on the search URL); a URL is used as it is (`wt_fundraising_href()`).
- **Editorial rule** (plan 2.3 rule 11): describe the work, never a gift for one language. No "sponsor", "adopt" or "fund {language}", no promise of a recording, no goal for one language. Code can't check this; the field's help text repeats it.
- **Analytics:** the button carries `data-cta-location="search-gap"` (the site's `donate_cta_click`) and `data-language-slug` for a GTM click variable.

## Moving here later

- FundraiseUp's organization ID, default and active campaigns (plan 1.1), read through `wt_active_campaign()`.
- The site banner's campaign settings ([site-banner.md](site-banner.md)).
- The giving page's defaults (`includes/template/donate-content.php`).
- Hardcoded donate links: `donorsupport.co` in the language sidebar (`meta--languages-single.php`) and on fellow pages (`single-fellows.php`).
