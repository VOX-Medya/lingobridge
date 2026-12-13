# Known issues and limits

State of **2.0.0**. The list comes from the project's own test runs and two independent code reviews. All 13 findings of the alpha.5 code review are fixed in alpha.6; what is left is listed here.

## Behaviour to know about

| Topic | What happens | Workaround |
| --- | --- | --- |
| Categories edited by hand | *Update outdated ones* keeps hand-edited pages and menus, but not hand-edited category names and descriptions: when the original category changes, the translation is written again. | Edit the original category instead, or use *Keep them* after you corrected categories by hand. |
| "Drafts" and published translations | With *Save translations as: Drafts*, an already published translation that is updated stays published. | Use *Keep them* for live sites, or review on a staging copy. |
| Trial and WP-CLI at the same time | A trial translation and a WP-CLI run do not share the global runner lock. Started at the same moment, they can translate the same page twice (the second write wins). | Do not start a trial while a WP-CLI job runs. |
| Hand edit during a running translation | If a page is edited by hand while the service is translating it, the edit is not detected again right before writing. | Do not edit pages that are in a running job. |
| Interrupted job | A job cut off in the middle (server restart, fatal error) leaves no mark on a half-written translation. | Retry the job; items are written again. |
| Query strings in links | When internal links are mapped to the translated page, query parameters such as `?coupon=` are dropped. | Check pages that rely on link parameters. |
| Link repair and permissions | At the end of a job, links in translations written by the plugin are repaired without a per-post `edit_post` check (only translations written by Lingobridge are touched). | Deliberate: translations are saved as the original's author, so a per-post check would skip the repair for most translators. |
| Hand-edit detection ignores URLs | A button whose link alone was changed by hand can be overwritten by the next *Update outdated ones*. Deliberate, so WPML's own URL changes do not count as hand edits. | Change link text too, or use *Keep them*. |
| "Publish all drafts" after trials | If every page in scope was already translated as a trial, the *Publish all drafts* button is not shown. | Publish those drafts from the WordPress page list. |
| Translation memory and models | Memory entries do not record which service or model produced them. | After switching models, use *Translate again* where you want the new model's wording. |
| English slug | Applied only to new translations and to drafts that still carry the original's slug. Published URLs are never changed. | Changing live URLs needs redirects; do it deliberately. |
| Custom endpoint default | The default custom endpoint URL is local (`http://localhost:11434/v1`) while local addresses are blocked by default. | Turn on *Local servers* or enter a public URL. |

## Not translated

- ACF `post_object` / `relationship` field IDs are not mapped to translated posts (ACFML's job).
- Elementor Pro dynamic tags (`__dynamic__`) with internal links are not mapped.
- Shortcode attributes such as `text="Buy now"` are not translated (their meaning is unknown).
- Links inside category descriptions are not mapped.

## Not tested yet

- With WPML String Translation, Yoast SEO Multilingual, ACF Pro and Elementor Pro in a full end-to-end matrix (partially tested on a live site).
- WordPress multisite networks (install and uninstall code exists but was not run on a network).
- PHPUnit on WordPress 7.2 (end-to-end tests ran on 7.2, PHPUnit on 6.9).
- Real translation services in the automated tests (they use a fake service and a mock server; live services were tried by hand).
- Menu locations of classic themes (the test theme is a block theme).

## Before the first WordPress.org release

- Plugin name: "Lingobridge – AI Translator for WPML" follows the "Feature for Brand" form that WordPress.org's guideline 17 allows (the name and slug start with Lingobridge). Plugin Check may still show a trademark warning for "WPML"; the review team decides.
- `Stable tag` (2.0.0) needs the same tag in the WordPress.org SVN repository when the plugin is submitted.
