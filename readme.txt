=== DadsFam SEO ===
Contributors: dadsfam
Tags: seo, sitemap, schema, ai, geo
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.12.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO and GEO for WordPress: on-page analysis with a separate AI-citability score, XML sitemaps, schema, llms.txt and AI-crawler controls.

== Description ==

**DadsFam SEO** is a complete, free SEO plugin for WordPress: on-page analysis, XML sitemaps, schema, OpenGraph, breadcrumbs and robots.txt, plus **GEO (Generative Engine Optimization)** tools that help AI answer engines such as ChatGPT, Google AI Overviews, Perplexity, Gemini and Claude find and cite your content. You can extend it with the optional **DadsFam SEO Pro** add-on plugin for AI tools, redirects and analytics — it plugs into the same dashboard.

Everything described below works on every site. Nothing is disabled, blurred out, time-limited or reduced.

= Free Features =

* **SEO Brain** — A self-learning brain for SEO, AEO and GEO. It learns your site in the background, prepares fixes and explains each one in plain English (focus keywords, meta descriptions, alt text, schema, broken internal links, empty settings), and on Autopilot applies them itself. It only ever fills in what is empty, keeps an undo for every change, learns from what you accept or undo, and runs entirely on your own server
* **On-Page SEO Analysis** — 26-point weighted scoring engine covering keyword placement, density, content length, heading structure, internal/external links, image alt text, readability (Flesch-Kincaid, sentence length, passive voice, transition words) and more
* **Category & Tag SEO** — Full SEO panel on every category, tag, product category and custom taxonomy: title, description, focus keyword, canonical, noindex, live character counters and a Google preview
* **hreflang** — Automatic language tags for Polylang, WPML and TranslatePress, with x-default. Does nothing on single-language sites
* **Site Health Tests** — Five SEO checks added to WordPress's own Tools → Site Health, including detection of the "Discourage search engines" box that silently deindexes entire sites
* **WP-CLI Commands** — `wp dfseo doctor`, `audit`, `rescore` and `sitemap` for bulk work and deploy scripts
* **SERP Preview** — Real-time desktop and mobile search result preview with character counters
* **Internal Link Suggestions** — Finds related published content to link to, ranked by relevance to your focus keyword and title, and shows what you've already linked
* **XML Sitemaps** — Cached index sitemap with per-type sub-sitemaps, image sitemap, and search engine notification via IndexNow on publish
* **Schema / Structured Data** — JSON-LD for Article, WebPage, WebSite + SearchAction, Organisation, BreadcrumbList, and Speakable
* **OpenGraph & Twitter Cards** — Full social sharing meta tags with image support
* **Canonical URLs** — Auto-generated or custom per-post canonical
* **Robots Directives** — noindex, nofollow, noarchive, nosnippet per post
* **Robots.txt Management** — Live virtual robots.txt with custom rules support
* **Breadcrumbs** — Schema-enhanced breadcrumbs via `[dfseo_breadcrumbs]` shortcode
* **Image SEO** — Auto-inject focus keyword into alt text on upload
* **Site Verification** — Google, Bing, Yandex, Pinterest
* **Instant Indexing** — IndexNow submission (Bing, Yandex, DuckDuckGo, Seznam, Naver) with manual bulk submission and history
* **SEO Score Column** — Score column on posts, pages, and WooCommerce products
* **Dashboard Widget** — Quick SEO health overview on WP admin home

= GEO — Generative Engine Optimization (Free) =

Get discovered and cited by AI answer engines, the next frontier of search:

* **llms.txt** — Auto-generated AI content map served at `/llms.txt` (the emerging llmstxt.org standard)
* **AI Crawler Controls** — Allow or block 13 major AI bots (OpenAI GPTBot, ClaudeBot, Google-Extended, PerplexityBot, Applebot, Meta AI, CCBot, Bytespider and more) from robots.txt
* **Speakable Schema** — Marks content for voice assistants and AI read-aloud
* **GEO Content Checks** — Analysis flags question-style headings, lists/tables, and concise direct-answer openings that AI engines prefer to quote

= Pro Features (DadsFam SEO Pro add-on) =

Install the DadsFam SEO Pro add-on plugin alongside this one and activate your licence to unlock:

* **AI Meta Generator** — One-click SEO title and meta description generation using Claude AI
* **AI Keyword Research** — Relevant keyword suggestions with type, intent and difficulty
* **AI Content Optimisation** — Actionable content improvement recommendations
* **AI Title Variants** — Generate click-worthy title alternatives
* **AI Content Outline** — Full SEO-optimised content outline, insertable into the editor
* **Real Keyword Data** — Actual search queries, clicks, impressions, CTR and ranking position straight from the Google Search Console API
* **Redirect Manager** — 301, 302, 307, 410 redirects with hit tracking and regex support
* **Auto-Redirect on URL Change** — Automatically creates a 301 when a published post's slug changes, with redirect-chain prevention
* **Analytics Dashboard** — Organic traffic trends, engine breakdown, and content decay detection over 7–90 day windows
* **Bulk SEO Editor** — Edit focus keyword, title, and description for hundreds of posts at once
* **FAQ Schema** — FAQ rich results with AI-assisted generation
* **Local SEO** — Full LocalBusiness schema with address, phone, geo-coordinates
* **Data Import** — One-click import from Yoast SEO, Rank Math, and All in One SEO
* **WooCommerce** — Product schema and integration
* **News Sitemap** — Google News-compatible sitemap
* **Google Indexing API** — Direct URL submission to Google

= A word about PRO =

Right, let me be straight with you, because I hate being sold to as much as you do.

Everything above is free and it stays free. The scoring engine, XML sitemaps, schema, OpenGraph, canonicals, robots directives, breadcrumbs, internal link suggestions, Instant Indexing and the whole GEO toolkit — none of those are premium features. Those are the things an SEO plugin should just do, and if I put them behind a paywall I would be taking the mickey.

There is a PRO add-on. It exists because I am a dad in Cape Town, and this is one of the things that puts food on the table at my house. That is the honest reason. Not "unlock your potential", not "supercharge your workflow". Just: if this plugin helped your work get found and you can spare it, PRO helps me keep building.

What PRO adds is the heavier lifting you reach for once the basics are in place — AI-written titles, descriptions and outlines, real keyword data from Google Search Console, a redirect manager that catches slug changes on its own, an analytics dashboard, bulk editing across hundreds of posts at once, and one-click import from Yoast, Rank Math or All in One SEO. That is time saved and depth added. It is not the plugin working properly, because the plugin already works properly.

So if the free one does everything you need, brilliant. Genuinely. Use it, and I hope it gets your work in front of the people looking for it. If you get to the point where the extra depth would save you real time, PRO is at plugins.dadsfam.co.za.

Either way, thanks for using something I built. — Zak, DadsFam

= AI Powered by Claude =

The DadsFam SEO Pro add-on can connect to the [Anthropic Claude API](https://www.anthropic.com/) for its AI features. Your API key is stored server-side and is never exposed to the browser.

== Installation ==

1. Upload the `dadsfam-seo` folder to `/wp-content/plugins/`
2. Activate the plugin in **Plugins → Installed Plugins**
3. Navigate to **DadsFam SEO → Settings** to configure
4. Edit any post or page to see the SEO meta box below the editor

== External services ==

This plugin connects to third-party services. Nothing is sent anywhere until you switch the relevant feature on, and no personal data is transmitted by the free plugin.

= IndexNow (instant indexing) =

When "Instant Indexing" is enabled, the plugin tells participating search engines that a URL has been published or updated, so they can recrawl it sooner. It sends the public URL of the post, your site's IndexNow key, and the public location of that key file. It sends no personal data and no post content.

This happens when you publish, update or delete a post with auto-submit enabled, and when you use the manual bulk-submit button. It is off until you generate an IndexNow key on the Indexing screen.

The requests go to:

* api.indexnow.org - the shared IndexNow endpoint, which distributes the notification to participating engines including Bing, Yandex, Seznam and Naver. Terms: https://www.indexnow.org/terms - Privacy: https://www.indexnow.org/faq
* www.bing.com/indexnow - Microsoft Bing's own IndexNow endpoint, pinged directly as a fallback. Terms: https://www.microsoft.com/servicesagreement - Privacy: https://privacy.microsoft.com/privacystatement

= Your own site =

The Health Check screen requests pages on your own site and reads the HTML that comes back, so it can see what a search engine actually receives rather than trusting the settings. These requests go to your own domain only, and are made only while you are on that screen or running `wp dfseo doctor`.

The DadsFam SEO Pro add-on is a separate plugin and discloses its own services (Google Search Console, Google Indexing API and the Anthropic Claude API) in its own readme.

== Frequently Asked Questions ==

= Will the SEO Brain change my pages without asking? =

Not unless you switch on Autopilot. By default it learns and prepares fixes, and nothing changes until you tap Apply. On Autopilot it only fills in fields that are empty (it never overwrites what you wrote), every change is listed with the value it replaced, and any change, or all of them, can be undone. It runs on your own server and sends nothing anywhere.

= What is GEO (Generative Engine Optimization)? =

GEO is the practice of optimising your content to be found, understood, and cited by AI answer engines such as ChatGPT, Google AI Overviews, Perplexity, Gemini and Claude — as opposed to traditional SEO which targets the classic search results. As more people get answers from AI, GEO is becoming essential. DadsFam SEO includes an llms.txt generator, AI crawler controls, Speakable schema, and GEO-focused content checks.

= Do I need a Google service account for keyword data? =

To see real keyword data from Google Search Console (queries, clicks, impressions, position), yes — you add a Google service account (the same one used for the Google Indexing API) and grant it access in Search Console. The plugin walks you through it. IndexNow instant indexing for Bing and others works with no setup at all.

= Will this conflict with another SEO plugin? =

Run only one SEO plugin at a time. DadsFam SEO can import your existing data from Yoast, Rank Math, and All in One SEO so you can switch cleanly.

== Screenshots ==

1. Open it and you know if people can find you. One sentence answers whether Google and AI assistants can find your site, with a score built from real checks, one button for the next thing to do, and your homepage the way Google shows it and AI assistants read it.
2. It walks you through setting up. Nine steps that matter, each with a Do it button that takes you straight to the fix, ticking themselves off as you go, next to live site checks and the jobs you do every week.
3. Every page gets a checklist. A live Google preview and a score under the editor, and one press of Analyse lists exactly what to change, in plain English.
4. It reads your real pages the way Google does. Health Check catches what a settings screen cannot, such as a cache still serving an old copy, fixes what it safely can in one click, and remembers the last report.
5. When something goes wrong, it tells you what to do. Four things that actually happen, from not showing up on Google to AI assistants not mentioning you, each with the exact steps.
6. AI answers built in and free. Write the summary AI assistants read about you, and choose which AI crawlers may read your site, no add-on needed.
7. The SEO Brain: how well it knows your site, the fixes it has ready, and the Ask me first / Autopilot / Paused switch.

== Changelog ==

= 2.12.7 =

* Improved: a dead link is matched to your page by its words, not its letters. "tactical-vest-pocketbook" now finds "Tactical Vest (Pocketbook)" at pocketbook-tactical-vest, never a different vest. Typos still match, and when two pages fit equally well nothing is suggested.
* Improved: product names with a small word inside ("Surf's Up Bubble Bath") can now be chosen as the keyword, exactly as the title says them.

= 2.12.6 =

* Improved: "Fix all for me" follows the same rule as Autopilot. A fix that would lower a page's score is put straight back and left for you to look at; one you apply by hand is always applied.
* Fixed: titles that simply start the same way ("How to …", "What is …") are no longer mistaken for a brand name when choosing keywords.

= 2.12.5 =

* Improved: autopilot never lowers a score. If a change would leave a page's SEO score lower, it is undone on the spot and kept for you instead, and Autopilot does not try it again.
* Improved: keywords match the way search engines read. Punctuation no longer hides a keyword: "Super Slush - Red" contains "super slush red", and "Dive & Discover" contains "dive discover". Scores refresh in the background after the update.
* Improved: better product keywords. The Brain no longer starts a keyword with the brand that is on every product ("acorn kids …"), or picks half a name ("day gift set" from "Teacher's Day Gift Set").
* Improved: wordPress sample content is left alone. The "Sample Page" and "Hello world!" post every new site starts with get no keyword or description. They are for deleting.
* Improved: one-word page names wait for you. A page called "Shop" or "Home" no longer gives its picture the alt text "Shop" by itself.

= 2.12.4 =

* Fixed: a picture shown on more than one page (one photo for two products) gets one alt text suggestion, from the more important page, instead of two that contradict each other.
* Improved: after an update, the update steps (refreshing scores, the Brain's fresh start on trust) also run from the Brain's background run, so sites nobody logs into still get them.

= 2.12.3 =

* Fixed: alt text you wrote yourself is never offered for replacement, even when it repeats the picture's file name or title. Only alt text exactly as the upload filler wrote it ("Dadsfam News Updates") can be upgraded.

= 2.12.2 =

* Improved: alt text for a product's photos and a page's featured image is now the product or page name, with the site name taken off the end. It used to come from the picture's file name, which carried camera codes and typos.
* Improved: a picture inside the text is named from its file only when every word of that name also appears on the page. Otherwise the page title is offered for you to check, and Autopilot leaves it alone.
* Improved: alt text that was only ever the file name, filled in automatically at upload ("Toilet Bowel Cleaner"), can now be replaced with the product or page name. Alt text you wrote yourself is never touched, and Undo puts the old one back.
* Improved: on big sites every kind of fix keeps a fair share of the fix list, so image and schema fixes are not crowded out by hundreds of missing keywords, and Autopilot works on all of them at once.
* Improved: Autopilot never sets a one-word keyword on its own, and the Brain prefers a phrase from the page's own title that contains the word ("returns policy", not "policy").
* Improved: the site summary for AI assistants (llms.txt) is built from the keywords of your most important pages, never from dates, and always waits for your approval.
* Changed: after this update the Brain starts fresh on how much to trust its alt text and keywords, because both are now made differently.

= 2.12.1 =

* New: the SEO Brain, a self-learning brain for SEO, AEO and GEO built into the free plugin. It reads every page in the background, a few dozen at a time so the site never slows down, and learns your site: which phrases each page is about, how rare each phrase is across the whole site, and which pages your own links treat as the most important.
* New: it prepares fixes and explains each one in plain English: a focus keyword for every page without one, a meta description written from the page's own sentences, alt text for pictures, the right schema for contact, about and FAQ pages, broken links between your own pages, and site settings left empty (business name, logo, sharing picture and the llms.txt summary AI assistants read).
* New: "Ask me first", the default, waits for one tap, or "Fix all for me". Autopilot applies the fixes it is sure of by itself, new pages included, within minutes of publishing. Either way it only fills in what is empty, never overwrites your own work, and lists every change with an Undo, plus "Undo everything".
* New: it learns from you. Apply, "Not this one" and Undo all teach it. Undo one kind of fix a few times and Autopilot stops doing it and asks instead, a keyword you turn down is never suggested for that page again, and it learns whether you prefer two- or three-word keywords.
* New: it keeps watch for things that quietly wreck search traffic: search engines blocked in Settings → Reading, a second SEO plugin running, plain ?p=123 addresses and important pages set to noindex. It also shows pages nothing links to (and which pages to link them from), pages chasing the same keyword, and descriptions repeated across pages.
* New: the Brain's ideas also appear in the SEO box under the editor, where you write. One tap fills in the suggested keyword or description for you to check, and nothing is saved until you save the page.
* New: it never proposes the same keyword for two pages, or a piece of one another page already targets, so it can't create the keyword clash it warns you about. Cart, checkout, account and hidden pages are left alone.
* Tested against a real 246-page shop and blog: its keyword picks matched the keywords already chosen by hand on 83% of pages, and it found real broken links between the site's own pages.
* New: X-ray any page to see the keyword the Brain would pick and why, a ready description, key takeaways and question headings AI answer engines like to quote, and the pages it should link to.
* New: AI assistants can reach all of it through eight new abilities (brain-status, brain-suggestions, brain-apply, brain-dismiss, brain-undo, brain-learn, brain-settings and brain-page), and so can the command line with `wp dfseo brain`. It all runs on your own server and nothing is sent anywhere.
* Fixed: prices in Rand now count as concrete figures in the GEO score. The check looks for prices, percentages and dates, but it reads your text in lower case and was looking for a capital R, so "R500" was never found and every South African price was ignored. Rand amounts such as R500, R 1 000, ZAR 250 and 500 rand now count, and "for 2" is not mistaken for a price.
* Fixed: keywords with a dot, an apostrophe, "&" or an accented letter can now pass "keyword in URL". WordPress turns "WordPress 7.1.2" into the address wordpress-7-1-2, but the check looked for wordpress-7.1.2, so version numbers and names like these could never pass. The keyword is now cleaned the same way WordPress cleans an address.
* Fixed: a keyword with "&" or an apostrophe now matches its own title and text. WordPress saves "&" as "&amp;", and many editors turn ' into a curly one, so those keywords were never found. Both sides are now compared the same way.
* Fixed: full stops inside "WordPress.org", version numbers, prices like R1.50 and web addresses no longer end a sentence. They chopped sentences into fragments, which threw off sentence length, transition words and reading ease.
* Fixed: content saved on a single line, as page builders, imports and the REST API often do, is no longer read as one giant paragraph. Each paragraph, heading and list item now counts on its own, so the paragraph-length check judges the paragraphs you actually wrote.
* Fixed: transition words are matched as whole words. "Concept" no longer counts as "once", "seconds" as "second", or "third-party" as "third".
* Fixed: the home page is no longer marked down for a keyword missing from its address. Its address is just your domain name, but the check looked at the page's slug, which never appears in it. It now says there is nothing to do.
* Fixed: links to your own site written with or without "www.", or with http:// instead of https://, now count as internal links, and a look-alike address such as yoursite.com.example.net no longer does.
* Fixed: checks that do not apply to a page, such as the home page's address, now sit in their own "Does not apply here" group in the editor instead of under "Needs improvement".
* Scores you already have are refreshed in the background after the update, 25 pages a minute, so the dashboard shows the new numbers without you saving each page again.

= 2.11.3 =

* Fixed: your page's title now counts as its H1 heading. Nearly every theme shows the title as the H1 at the top of a post, page or product, but the score only looked for an H1 inside the text you write. So a page laid out the right way lost points for having "no H1", while a page with an extra H1 typed into its text was told it had "exactly one H1" when visitors actually saw two. The score now counts the title, and when the text adds a second H1 it says so and suggests changing it to an H2.
* Fixed: the featured image and a product's photos now count as images on the page. Only pictures placed inside the text counted before, so every product with a photo was told to "add images", and the alt text on its photo was never checked. The featured image and the product gallery now count, and their alt text is checked like any other image's.
* Fixed: the Analyse button now scores the page as it really is. The classic editor sent the text with every heading, list, link and picture stripped out, and on a product it could send the short description instead of the description. The block editor sent nothing at all, so the page was scored as if it were empty. It now reads the full page, the title and the featured image from whichever editor you use.
* Scores you already have are brought up to date for you. After the update, every page that already has a score is re-scored in the background, 25 pages a minute, so the numbers on the dashboard and in your post lists follow the new rules without you saving each page again.
* For developers: two new filters, `dfseo_title_is_h1` and `dfseo_count_featured_image`, for themes that hide the title or the featured image.

= 2.11.2 =

* Fixed: robots.txt had two "User-agent: *" sections and the Sitemap line twice. Many crawlers only read the first section, so they missed the rules WordPress and your other plugins add, such as WooCommerce's rules that keep add-to-cart links, shop logs and private downloads out of search. There is now one section with every rule in it, and the Sitemap line once.
* Fixed: AI crawlers you let in now follow your site's rules too. A crawler with its own section in robots.txt skips the general one, so they could crawl the admin area, search results and add-to-cart links. Bots that share a setting are now listed together.
* Fixed: custom robots.txt rules no longer wipe out the rules WordPress and your other plugins add. Yours are added to them, and a rule typed without a "User-agent:" line now applies to every crawler instead of being ignored.
* Fixed: on a new install, /sitemap.xml and /llms.txt did not work until the permalinks were saved by hand. They now work straight after activation.
* Fixed: /sitemap.xml and /llms.txt were redirected to a version with a slash on the end before they loaded. They now load at the address robots.txt gives crawlers.

= 2.11.1 =

* Fixed: the example under "Site Summary" on the AI / GEO tab ended with DadsFam's own description ("We sell premium WordPress plugins and offer support to small businesses") on every site. It now shows your own site name and tagline, and suggests what to add.
* The screenshots are back on the plugin page, with a caption for each.

= 2.11.0 =

A new look, and a dashboard that answers the question you actually have:

* **The dashboard now answers "Can people find you on Google and in AI answers?"** A score out of 100 built from real checks on your site (can search engines get in, is your homepage title and description written, is the address secure, have you told AI assistants who you are, are your pages given a focus keyword), a plain Yes, Mostly or Not yet, and one button for the next thing to do.
* **See your homepage the way the world does.** The dashboard shows your homepage as a Google result, and what AI assistants read about you, side by side, and warns you when the title or description would be cut off.
* **A setup checklist** with a Do it button on every step, the pages that most need work, the pages without a focus keyword, site checks, everyday jobs and a "If something goes wrong" section.
* **Every screen redesigned**, in FREE and PRO: a new header, tabs, cards, buttons and fields, and a full dark mode to match. The emoji the screens used as icons are replaced by a crisp icon set that looks the same on every computer and phone.
* **New Support tab** with the ways to get help, the one line to paste into a message (with a Copy button), and the other DadsFam plugins.
* **Health Check remembers its last report**, so the page shows your results straight away instead of being empty, and the dashboard shows the last score.
* The Changelog tab is now called What's new.
* Fixed: pressing Analyse under the editor showed the checklist but left the score at 0 and "Not analysed" until you saved the post, and the reading-ease meter read 0. Both now update the moment you press Analyse.
* Fixed: the WordPress footer could sit on top of the dashboard's cards.
* Fixed: the "Get PRO" box appeared twice on the dashboard. There is now one.
* Fixed: the dashboard's tips could not be translated.

= 2.10.0 =

GEO and AEO:

* **llms.txt now dates every article.** Each entry carries its last-updated date, so an AI answer engine choosing between two similar pages can prefer the fresher one. The line stays valid llmstxt.org markdown.
* **Article schema leads with the focus keyword.** The `keywords` property now puts the phrase the page was written to answer first, ahead of the tags. Previously only tags were listed.
* **Fixed: the get-settings ability reported schema, Open Graph, breadcrumbs, speakable and search-engine pings as empty when they had never been saved** — even though the plugin treats an unsaved toggle as ON. Any assistant reading that output would have concluded schema was switched off when it was live. It now reports what the site actually does.
* The "A word about PRO" note and the "nothing is disabled, blurred out, time-limited or reduced" line from 2.9.1 and 2.9.2 are included.

= 2.9.2 =
* Readme only: added the plain-English "A word about PRO" note the other DadsFam plugins carry — what stays free, why the optional add-on exists, and what it actually adds. Nothing was moved behind a paywall and no code changed.

= 2.9.1 =
* Readme only: added the line the other DadsFam plugins already carry — everything described works on every site, and nothing is disabled, blurred out, time-limited or reduced. No change to the plugin itself.

= 2.9.0 =

Security and compliance, from the WordPress.org plugin review:

* **JSON-LD schema is now hardened against markup injection.** The structured-data block is encoded with `JSON_HEX_TAG`, so a post title or description containing `</script>` can no longer close the block early and have the rest of the page parsed as HTML.
* **The two analysis REST endpoints now check the right capability.** They report on one specific post, but only checked the broad `edit_posts`. They now require `edit_post` for the post being analysed, so a contributor or another author can no longer read back the title, description and content findings of a private or someone else's draft.
* **Sitemap cache keys can no longer collide.** The requested sitemap type was sanitised by stripping unexpected characters, which meant two different requests could map to one cache entry. Unknown types are now rejected with a 404, and the key is hashed.
* **No more inline scripts or styles.** Every `<script>` and `<style>` block that was printed into a page — the health check, Instant Indexing, setup wizard, changelog, AI/GEO tab, category and tag fields, the product list column and the welcome notice — is now a properly registered and enqueued file, with data passed through `wp_localize_script()`.
* **The welcome notice no longer follows you around.** It appeared on every admin screen until dismissed; it now shows only on the Dashboard and the Plugins screen, and still only until the plugin is configured or you dismiss it.
* Removed the `Tested up to` header from the main plugin file. It belongs only in readme.txt, where having it in both places can make the plugin page advertise a version you did not intend.
* Local file reads now go through `WP_Filesystem` instead of `file_get_contents()` with a silenced error, and the sitemap stylesheet is streamed with `readfile()`.
* Description tidied: dropped an unsupported "best-in-class" claim and the comparison to other plugins, and the add-on is now called DadsFam SEO Pro everywhere instead of switching between "Pro" and "Premium".

= 2.8.1 =

Fixed:

* **Instant Indexing log times were shown in the future.** Entries were stored with `current_time( 'timestamp' )`, which returns a UTC timestamp already shifted by your site's timezone, and the screen then applied the offset a second time. On a UTC+2 site every row read two hours ahead of when it actually happened. New entries store true UTC, and the entries already on your site are corrected once on update — only the ones that are genuinely in the future are touched, so nothing correct gets moved.

= 2.8.0 =

Fixed:

* **The analyser could not see headings inside a container.** Two GEO checks — "chunkable sections" and "question-and-answer pairs" — only looked at the direct children of the content, so any page whose content sat inside a wrapper div, a Gutenberg Group or Columns block, or a page-builder container was told it had "no headings" and "no question-and-answer pairs" no matter how well it was structured. Pro's automatic FAQ schema, which uses the same walker, never fired on those pages either. The walker now reads the document in order at any depth.
* **Drafts always failed the URL check.** An unpublished post's permalink is still `?p=123`, so "focus keyword in URL" failed on every draft. The check now also judges the slug WordPress will use — the saved slug, or the title's slug before one exists.

Faster:

* **Stopped loading an admin-only log on every page view.** The Instant Indexing log reaches roughly 19 KB at its 100-entry cap, and it was in WordPress's autoload set — meaning it was read from the database and unserialised on every single request on the site, including every front-end page view, purely so it could sit unused in memory. It is only ever displayed on its own settings screen. It is now excluded from autoload, and a one-time migration moves it on existing sites. On a measured install this cut the plugin's autoloaded footprint from 21.1 KB to about 2 KB.

New:

* **Find a setting.** A search box above the Settings tabs filters the rows on the tab you are on, and when nothing matches it names the tabs whose subject does — "Try: Schema · Advanced" — so you are never left hunting.
* **Live character counters** under the homepage title and description, coloured for too short, just right, and "Google will cut this".
* **A save bar that tells you.** The Save Settings bar now stays in view and lights up the moment something on the tab changes, and the browser warns before you leave with unsaved changes.

= 2.7.1 =

Fixed:

* **Removed an invalid "Network" header** from the plugin file. WordPress only accepts that header when it is set to true, and it should be left out otherwise. It had no effect on how the plugin ran, but it is not valid and WordPress.org's automated scan rejects it.
* **Shipped a proper translation template.** The `/languages` folder the plugin points at was empty, and empty folders do not reliably survive being unzipped — which would leave the plugin pointing at a folder that is not there. It now contains a real POT file covering all 761 translatable strings, so translators have something to work from.


= 2.7.0 =

**Six new AI abilities, a fix to how content is measured, and WordPress.org submission hardening.**

New:

* **Test a draft before you save it.** A new `analyse-draft` ability scores a hypothetical title, meta description, focus keyword or rewritten body and returns both scores plus every failing check, without writing anything. Get it right first, then save once.
* **Compare focus keywords.** `compare-keywords` scores a page against up to ten candidate keywords and ranks them best-first, showing which keyword checks each one passes. Choosing a focus keyword was guesswork before this.
* **Site-wide GEO report.** `get-geo-report` samples your published content and tells you which GEO checks the whole site keeps failing, plus the average GEO score and the weakest pages. Answers "what do I fix everywhere", not "how is this page doing".
* **Internal link suggestions over the API.** `suggest-internal-links` exposes the editor sidebar's link engine, so an assistant can find related content and see what you have already linked.
* **Bulk SEO updates.** `bulk-update-seo` applies titles, descriptions, keywords, schema types and robots flags across up to 50 posts in one call, re-scoring each. Rows apply independently, so one bad post id fails that row, not the batch.
* **Instant indexing status.** `get-indexing-status` reports whether IndexNow is configured, whether it fires automatically, and what it recently submitted.
* That takes the free plugin from 9 AI abilities to 15.

Fixed:

* **Content measurement no longer welds words together.** Stripping HTML replaced each tag with nothing, so `<h2>Key takeaways</h2><p>Costs...` collapsed to `takeawaysCosts` — one nonsense token where there should be two words. On markup written without line breaks between blocks (page builders, imported content, anything minified) this undercounted the word total by roughly a quarter, skewed sentence and paragraph splitting, and made any check looking for a word at a block boundary silently miss. Tags are now replaced with a space, so word counts, readability and keyword matching are correct on every kind of content.
* **Five code-quality suppressions were silently doing nothing.** They used an em dash where PHP_CodeSniffer requires a double hyphen before the reason, so the directive never parsed and the warnings stayed live. Now written correctly.
* **An admin tab link was output without escaping.** A URL built for the header tab strip skipped `esc_url()`. Not exploitable in the shipped code, but it should never have been unescaped.
* **Every `$_GET`, `$_POST` and `$_SERVER` read is now unslashed before it is sanitised.** WordPress adds slashes to superglobals, so sanitising without unslashing first can leave a stray backslash in stored values. Affected the setup wizard, the editor meta box, the indexing screen and the admin tab strip.
* **`parse_url()` replaced with `wp_parse_url()`** in three places. The PHP function returns different things on different PHP versions for edge-case URLs; the WordPress wrapper is consistent.
* **Translations no longer load early.** `load_plugin_textdomain()` has been unnecessary since WordPress 4.6 and on modern WordPress it triggers a "called incorrectly" notice. Removed — the same strings still translate, WordPress just loads them when they are first needed.
* **A sitemap suppression was cancelling itself out.** An inline code-checker directive silently replaced the one on the line above it, leaving a warning live.

Improved:

* Documented every third-party service the plugin contacts, what it sends and when, in a new "External services" section — including the IndexNow endpoints and the fact that Health Check only ever requests your own site.
* Verified against WordPress.org's own Plugin Check review rulesets with zero errors and zero warnings, and against PHP 7.4 through 8.4 with zero compatibility issues.
* Compatibility: tested up to WordPress 7.1.


= 2.6.0 =
**A separate GEO score, five new AI-citability checks, and AI assistant support.**
* **New: a GEO score, scored separately from your SEO score.** Classic SEO and getting quoted by AI answer engines are not the same job, and one number cannot tell you how you are doing at both. Every page now carries its own 0–100 GEO score alongside its SEO score, so you can see at a glance that a page is strong for Google and weak for ChatGPT — and fix exactly that. Stored per page, so you can sort your whole site by it.
* **New: five additional GEO checks**, each based on what AI answer engines actually quote:
* *Concrete figures* — pages carrying real numbers, percentages, prices and dates get cited far more often than vague prose.
* *Question-and-answer pairs* — a question heading followed by a short, self-contained answer is the single most quotable structure there is.
* *Summary block* — a "Key takeaways" or "In short" section gives an answer engine a ready-made extract instead of making it guess.
* *Chunkable sections* — AI systems split pages by heading, so a 900-word run with no subheading gets cut mid-thought and loses the context that made it worth quoting. This check finds those.
* *Entity definition* — if you never plainly say what your subject *is*, an answer engine may confidently answer about something else entirely.
* **New: AI assistant support.** If you connect an AI assistant to your site through an MCP plugin such as WPVibe, it can now do real SEO work: analyse a page and get back both scores plus every failing check in fix-this-first order, rewrite titles and meta descriptions (and see the new score immediately), find your weakest content by SEO *or* GEO score, run the site audit, re-score content in bulk, and manage your llms.txt and AI-crawler settings. Uses the WordPress Abilities API (WordPress 6.9 and newer).
* Security: every AI action requires the same permission the plugin's own screens use.
* Fixed: the readme listed 8 tags. WordPress.org only indexes 5 and ignored the rest, so the list is now the 5 that matter.
* Compatibility: tested up to WordPress 7.0.
* On WordPress versions without the Abilities API, nothing changes and the plugin works exactly as before.

= 2.5.0 =
**Category and tag SEO — the missing editor.**
* The output engine has read `_dfseo_title`, `_dfseo_meta_desc` and `_dfseo_noindex` from term meta since v1.0 — in the title builder, the description resolver, the robots directives and the sitemap — but **nothing ever wrote them**. There was no editor anywhere on the site. Every category, tag and product category was stuck with whatever the automatic fallbacks produced.
* Every public taxonomy now has a full SEO panel: SEO title, meta description, focus keyword, canonical URL, noindex, live character counters and a Google preview.
* The term keys are now registered with WordPress, so they work over the REST API and WP-CLI too. Previously a `meta` payload sent to /wp/v2/categories/<id> was silently discarded while the request still returned 200.
* Term list tables gained an SEO column showing at a glance which archives are Set, Partial, Auto or Hidden.
* Terms can now carry their own canonical URL and their own social share image, with WooCommerce category thumbnails used as a sensible fallback.

**hreflang for multilingual sites.**
* Emits `rel="alternate" hreflang` tags plus `x-default`, detecting Polylang, WPML and TranslatePress automatically. Without these, a translated site serves several near-identical URLs per page and search engines have to guess which one to show to whom — frequently guessing wrong, or treating the set as duplicate content.
* Does nothing at all on single-language sites, so it is safe to leave switched on.
* New `dfseo_hreflang_alternates` filter for regional domains, headless setups, or any multilingual plugin not detected automatically.

**WordPress Site Health integration.**
* Adds five SEO tests to Tools → Site Health, plus a DadsFam SEO panel on the Info tab that is copyable straight into a support request.
* The headline one: **"Discourage search engines" detection.** That single checkbox in Settings → Reading adds a site-wide noindex, is invisible from Site Health unless something puts it there, and is routinely left on by accident after a site is built on staging. Sites sit deindexed for months behind it.
* Also checks: plain permalinks (which break /sitemap.xml and /llms.txt outright), a physical robots.txt overriding the plugin, missing homepage title/description, and other SEO plugins running at the same time.

**WP-CLI command suite.**
* `wp dfseo doctor` — full SEO health check over SSH, no browser needed.
* `wp dfseo audit --post_type=product --missing=description --format=csv` — export exactly what still needs writing.
* `wp dfseo rescore --post_type=product` — recalculate scores in bulk after an import, a migration, or a change to your title templates. There was no way to refresh stored scores from the dashboard; browser-based bulk work simply times out on a large catalogue.
* `wp dfseo sitemap flush|list`.
* Costs a normal page load nothing — the file returns immediately unless WP-CLI is actually running.

**Other.**
* The attachment-page redirect and hreflang now have visible toggles on the Advanced tab.
* Uninstall cleans up term meta and the new transients.

= 2.4.0 =
**Structured data rebuilt as one connected graph.**
* Every JSON-LD node now ships in a single `@graph` block instead of five separate scripts. Nodes reference each other by `@id`, so search engines read one entity model for the page rather than a pile of disconnected fragments.
* Fixed: the WebSite node had no `@id` at all, and was only output on the homepage — while every inner page pointed `isPartOf` at it. That reference resolved to nothing on every URL except one. WebSite and Organization are now emitted on every page.
* Archives, categories, tags, author pages and search results finally get a page-level node (CollectionPage / ProfilePage / SearchResultsPage). Previously only single posts and pages had one.
* Authors are now a proper Person node with a stable `@id` reused across the whole site, instead of an anonymous block repeated inside every article — the groundwork for author/E-E-A-T signals.
* Articles gained articleSection, keywords, wordCount, commentCount, thumbnailUrl and isAccessibleForFree.
* The page's main image is now a referenced ImageObject with real dimensions.
* New `dfseo_schema_graph` filter for adding, removing or rewriting any node.

**Meta descriptions no longer leak page-builder code.**
* Auto-generated descriptions now strip shortcodes and block markup first. On Elementor, WPBakery, Divi and Fusion sites, descriptions could previously read `[vc_row][vc_column width=1/2]` — and that shipped straight into the meta tag and every social preview.
* Author archives fall back to the author bio; post type archives fall back to their registered description. Both used to ship with no description at all.
* Newlines are collapsed, so a description written across several lines no longer breaks the `<head>` open.

**Title templates: 7 variables to 27.**
* Added %excerpt%, %primary_category%, %tag%, %author%, %post_type%, %parent_title%, %id%, %date%, %modified%, %month%, %day%, %currentdate%, %pagenumber%, %pagetotal%, %term_title%, %term_description%, %searchphrase%, and WooCommerce %price%, %sku% and %currency%.
* A separator left stranded by an empty variable is now trimmed away, so templates degrade cleanly instead of rendering "– Site Name".
* Paginated archives append "Page 2" automatically, so page 2 is no longer a byte-for-byte duplicate title of page 1.

**Social tags.**
* WooCommerce products now output product:price:amount, price:currency, availability and retailer_item_id. The plugin declared `og:type=product` and then said nothing about the product.
* A `summary_large_image` card with no image now correctly falls back to `summary` — the large card rendered as a bare text link on X.
* Content images are made absolute and mapped back to their attachment, recovering real width/height/alt. Relative sources were being handed to Facebook as-is and rejected.
* Added og:image:secure_url, profile:first_name/last_name on author pages, and a site-logo fallback so pages with no imagery still get a branded card.
* article:tag now appears in document order instead of above og:type.

**Breadcrumbs.**
* Custom post types now show their archive and taxonomy trail. WooCommerce products showed "Home › Product Name"; they now show "Shop › Category › Product", picking the deepest category when a product sits in several.
* A separate posts page is included above blog posts.
* Added the `dfseo_breadcrumbs()` template function the docs have referenced since v1.0 but which was never actually defined.
* Fixed: a term whose taxonomy had been unregistered produced an `href="Array"` in the trail.
* New `dfseo_breadcrumb_items` and `dfseo_breadcrumb_taxonomy` filters.

**Sitemaps.**
* Taxonomy sitemaps now carry real lastmod dates taken from the newest post in each term. Previously every taxonomy file was stamped "now" on every single request, which told crawlers the whole taxonomy changed constantly.
* Empty taxonomies are no longer advertised in the index — that was generating "sitemap is empty" warnings in Search Console for nothing.
* Image entries are deduplicated, made absolute, and restricted to images this site actually hosts. Hotlinked and lazy-load placeholder images were being listed as ours.
* Password-protected posts are excluded.
* Sitemaps now send Cache-Control headers so CDNs can hold them.
* Fixed: robots.txt contained the `Sitemap:` line twice, and lost it entirely the moment you saved a custom robots.txt.

**Image SEO.**
* Alt text is now resolved per image from its own alt, title, caption or a cleaned-up filename. Every image missing an alt used to receive the same focus keyword — textbook keyword stuffing, and it told screen-reader users that eight different pictures were the same thing. The keyword is now used once, as a last resort.
* Filename-derived alt text strips `-1024x768`, `-scaled`, edit stamps and duplicate counters, and refuses to store meaningless camera serials like `IMG_4821` as a description.
* Alt injection no longer runs during feeds or REST requests.

**Other.**
* Title, description and canonical are each resolved once per request instead of up to seven times.
* The Open Graph, Twitter Card and Structured Data on/off switches were saved but never actually read by anything. They now work, and have visible toggles on the Social and Schema tabs.
* Password-protected pages, noindexed terms, and attachment pages (when redirection is off) are now correctly set to noindex.
* The SEO panel's schema type now runs through the same allowlist as the REST API — the admin form was the one path that skipped it.
* New filters: dfseo_title, dfseo_description, dfseo_canonical, dfseo_robots_directives, dfseo_template_variables, dfseo_social_meta_tags, dfseo_og_type, dfseo_article_post_types, dfseo_sitemap_posts.

= 2.3.3 =
* Fixed: the "Get Premium" / upgrade buttons pointed at pages that no longer exist. The purchase buttons now open the correct product page (product/dadsfam-wordpress-pro-license-keys), and the general upgrade/"Go Pro" links now open the plugins site at plugins.dadsfam.co.za. The old store URL (/plugins/dadsfam-seo) returned a 404.
* Fixed: the Documentation and Support links on the Plugins screen also pointed at dead pages (/docs/dadsfam-seo and /support both 404'd). Documentation now opens plugins.dadsfam.co.za and Support now opens an email to support@dadsfam.co.za.

= 2.3.2 =
* Improved: deleting the plugin now removes every option, transient and log it ever created — including the newer attachment-redirect and llms-full.txt settings, the IndexNow key and submission log, and setup-wizard bookkeeping. A public plugin should leave a site exactly as it found it.

= 2.3.1 =
* Fixed: the Health Check button did nothing when clicked. The page's script read its settings before WordPress had printed them (they were output in the page footer, after the script had already run), so the first click failed silently. The settings are now printed directly above the script, the strings fall back to English if anything is ever missing, and if the essentials genuinely cannot be found the button says so plainly instead of doing nothing.

= 2.3.0 =
* New: **Health Check** — a new page under DadsFam SEO that checks your site and fixes what it safely can. It does not just read your settings: it loads your real pages the way Google does and reads the HTML that comes back, so it catches what a settings screen cannot — a caching plugin serving an old copy, a theme conflict, or a setting that looks saved but never reaches your pages. Every problem is explained in plain English with the reason it matters. Anything deterministic gets a one-click fix, or fix them all at once.
* New: Health Check deliberately refuses to guess. Your focus keywords, your homepage wording and your business address are never auto-filled — a wrong address is worse than a blank one, because Google cross-checks it against your Google Business Profile. Those are flagged "Needs you" with a link to the right screen instead.
* New: `dfseo_health_checks` filter, so add-ons and site-specific code can register their own checks and fixes.
* New: thin attachment pages are now redirected. WordPress creates a near-empty page for every file you upload; they waste crawl budget and can rank instead of the real content the image belongs to. They now 301 to their parent post (or to the file itself when orphaned). On by default; switch off under Settings for the rare gallery site that genuinely uses them.
* New: llms-full.txt — the companion to llms.txt. Where llms.txt is a map of your content, llms-full.txt is the content itself, converted to clean markdown with headings, lists and link URLs preserved, capped in size, cached, and honouring noindex. This is what an AI answer engine ingests to actually quote and cite you rather than merely know you exist. Served at /llms-full.txt and advertised in robots.txt alongside the map.
* New: two more Health Checks — attachment page handling (with a one-click fix) and a live check that your llms.txt is genuinely being served to AI engines, not just switched on.
* Fixed: a meta description you write yourself is now output exactly as you wrote it. Anything over 160 characters was being silently cut short and given an ellipsis, even when you had deliberately written it that way. Auto-generated descriptions are still trimmed, which is all that was ever intended.
* Fixed: choosing FAQPage as a page's schema type no longer puts two FAQPage entries on the page when that page also has FAQ items. The one carrying your actual questions is kept.
* Fixed: several changelog badges rendered unstyled because the markup used class names the stylesheet did not define.
* Fixed: publishing a WooCommerce product — or anything that is not a standard blog post — now notifies search engines through IndexNow. The ping was hooked to an event WordPress only fires for ordinary posts, so products and custom post types were published in silence. Re-saving something already published does not re-ping.
* Fixed: URLs are no longer submitted to IndexNow twice on publish. Both the sitemap module and the Indexing module were notifying search engines for the same event; the Indexing module now owns submission, and the sitemap ping only acts as a fallback when auto-submit is switched off.
* Fixed: relative links now count as internal links in the content analysis. A link written as /shop/ instead of the full address was counted as neither internal nor external, so pages using relative links failed the internal-links check despite doing everything right.
* Fixed: the setup wizard validates the Site Type it saves instead of storing free text into the option that types your site's schema entity and gates the entire Local SEO output.
* Fixed: the sitemap index no longer advertises pages that would render empty. The page count included posts marked noindex even though the sitemap itself correctly leaves them out, so a site with enough noindexed content listed trailing sitemap files with nothing in them — which Search Console reports as errors.
* Fixed: the Home Title and Home Description settings had no effect on any site using a static homepage. A static front page is also a single page, so it was matched by the singular branch first and returned before the home branch was ever reached — leaving your homepage, the most valuable title on the site, rendering as "Home – Site Name" with a description auto-scraped from its own content. Both settings now apply, and a SEO title set on the homepage itself takes precedence over them.
* Fixed: SEO meta is now registered with WordPress, so the REST API can read and write it. Previously a `meta` payload sent to /wp/v2/<type>/<id> was silently discarded — the request still returned 200 OK while nothing was saved, which broke any automation and gave no indication why. Writes made outside the SEO panel (REST, WP-CLI, other plugins) now also run through the same sanitisers the panel uses. The score, grade and word count are exposed read-only; they are computed from your content, not set by the caller.
* Fixed: Schema Type is now validated against an allowlist instead of accepting free text, and page types and article types are kept apart. Choosing "Article", "Blog Post" or "News Article" retyped the page node itself, which placed a second, duplicate Article on the page alongside the real one already output for posts. Those choices now steer the article node, which is what the setting always meant. The page node stays a WebPage subtype, and unrecognised values fall back to the default rather than reaching @type.
* Fixed: LocalBusiness and Organization are no longer emitted as two competing nodes. With a local site type selected you got one node carrying the logo and social profiles but no address, and a second carrying the address but no @id — two entities for one business, neither complete. Local SEO data is now merged into the site's single Organization node.
* Fixed: og:image:type no longer claims every image is a JPEG. The mime type is now read from the image itself, and the tag is omitted rather than guessed when it genuinely cannot be determined. PNG and WebP images — including any image taken from post content or used as the default social image — were previously all announced to Facebook, LinkedIn and X as image/jpeg.
* Improved: the Local SEO tab now warns you when its fields are not being output, and links straight to the setting that switches them on. Previously the whole panel accepted input and silently produced nothing whenever Site Type was left as "Organisation", with no clue that a dropdown on another tab was the reason.
* New: `dfseo_organization_schema` filter, for adding to or overriding the site's Organization / LocalBusiness node.

= 2.2.0 =
* Fixed: post type archives backed by a real page — most importantly the WooCommerce shop page — now use that page's SEO title and meta description. WooCommerce renders /shop/ as a product archive rather than a page, so `is_singular()` is false there and the shop page's own SEO meta was never read: the title fell back to the archive label ("Shop – Site Name") and no meta description was output at all, no matter what you saved on the page. The shop page's title and description now flow through to the `<title>` tag, meta description, og:title, og:description, Twitter card and schema.
* New: `dfseo_archive_page_id` filter, for pointing any other post type archive (portfolios, listings, directories) at a page whose SEO meta should drive that archive's title and description.

= 2.1.0 =
* New: DadsFam SEO is now split into a fully free core plugin and a separate DadsFam SEO Pro add-on. Everything that was free stays free — full on-page analysis, sitemaps, schema, OpenGraph, breadcrumbs, robots.txt, GEO (llms.txt, AI-crawler controls, Speakable), and IndexNow instant indexing. Pro features (AI tools, Google Indexing API, redirects, analytics, Search Console keywords, bulk editor, local SEO, FAQ/HowTo/Video/Product/Event schema, Google News sitemap, WooCommerce schema, data import) now live in the Pro add-on, which plugs into the same dashboard — install both and it all appears in one place.
* New: public extension API for add-ons — `dfseo_loaded` boot action, `dfseo_is_premium` filter, plus hooks for admin menus, settings tabs and groups, header navigation, schema pieces, sitemap-index entries, Google indexing submission, and post meta box tabs.
* Improved: the licence engine, premium REST endpoints and premium database tables no longer ship in the free plugin at all — a leaner install with a smaller attack surface for free users.
* Improved: AI crawler registry refreshed to the mid-2026 landscape — 18 verified bots including Anthropic's Claude-SearchBot/Claude-User split, Perplexity-User, Meta-ExternalFetcher, DuckAssistBot and MistralAI-User, each classified as Training / AI Search / User Fetch with settings badges and guidance so you never accidentally block the crawlers that get you cited in AI answers. Deprecated tokens (Claude-Web, anthropic-ai) mirror ClaudeBot's rule for compatibility, and robots.txt output is grouped by purpose.
* Improved: Article schema now includes the publisher logo (required for Google rich results), the full-size featured image with real dimensions, and inLanguage; WebPage/Article language codes are proper BCP-47 (en-ZA).
* Improved: WooCommerce products emit og:type=product; posts emit article:publisher when a Facebook page is set; llms.txt sends a Cache-Control header and stamps its generation date.
* Fixed: sitemap noindex-exclusion query used two contradictory meta_query clauses under an implicit AND, which could produce empty sitemaps on some setups — clauses now correctly OR together.
* Fixed: llms.txt checked the wrong meta key, so noindexed posts still appeared in the AI content map.
* Fixed: duplicate atom:link rel="self" in RSS feeds (WordPress core already outputs it) — feeds now validate.
* Fixed: the Instant Indexing module was loaded twice during boot.
* Fixed: upgrade links no longer point at a License page that doesn't exist when Pro isn't installed — they now go to the DadsFam store (or to the in-dashboard License page once Pro is active).

= 2.0.4 =
* Improved: post type archive titles no longer carry WordPress's "Archives:" prefix. The WooCommerce shop (and any custom post type archive) now reads as its own clean name in the browser tab, search results and social previews — e.g. "Shop – Site Name" instead of "Archives: Shop – Site Name". Category, tag, author and taxonomy titles were already prefix-free; date archives keep their descriptive label. Only the SEO `<title>`/`og:title`/schema is affected — the theme's on-page archive heading is untouched.

= 2.0.3 =
* Hardened: extended the archive-title fix into a guarantee that no HTML can ever reach a title anywhere the plugin outputs one. The page title used for the `<title>` tag, `og:title`, `twitter:title` and the WebPage schema is now stripped to plain text at a single choke point, so every case is covered — archives (shop/category/tag/author/date/custom taxonomy), custom title templates, term names, and even a post whose title itself contains markup. Also stripped tags from the Article schema `headline`, all BreadcrumbList schema names, the visible breadcrumb trail, the news-sitemap and image-sitemap titles, and the llms.txt content map. Verified end-to-end against WordPress core's own `get_the_archive_title()` and `wp_strip_all_tags()`.

= 2.0.2 =
* Fixed: raw `<span>` HTML appearing in archive page titles — e.g. `Archives: <span>Shop</span>` — in Google results, browser tabs and social share previews. Since WordPress 5.5, core wraps the title portion of `get_the_archive_title()` in a `<span>` for theme styling; the plugin was passing that straight into the `<title>` tag, og:title and JSON-LD schema, where the markup is escaped and shows literally. Archive titles are now stripped to clean plain text everywhere (document title, Open Graph, and breadcrumb structured data). Affects shop, category, tag, author, date and custom taxonomy archives.

= 2.0.1 =
* Fixed: fatal error ("Call to undefined function mb_strrpos()") that could take the entire site down on hosts where the PHP mbstring extension is not enabled — common on shared/cPanel hosting. WordPress core polyfills mb_strlen() and mb_substr() but not mb_strrpos(), which the 2.0.0 meta-description trimmer relied on. The plugin now bundles a self-contained, UTF-8-aware mbstring compatibility shim that defines the multibyte functions it needs only when they are missing, so it runs safely with or without the extension. No effect on servers that already have mbstring.

= 2.0.0 =
* Fixed: dark mode was leaking out of the plugin. The theme class was added to the admin body on EVERY wp-admin screen, a CSS rule painted WordPress core containers (#wpcontent) near-black, and the JS injected full-viewport aurora/spotlight layers wherever it loaded — together this forced dark mode onto the post editor and other plugins' panels. The theme system is now fully contained: the body class only exists on DadsFam SEO screens, the dark backdrop lives inside .dfseo-wrap, and the JS hard-exits on any non-plugin screen.
* Fixed: duplicate <title> tags. The plugin echoed its own <title> while also enabling core title-tag support, so every page shipped two titles. The title now flows through WordPress's own pre_get_document_title pipeline — exactly one tag, compatible with every theme.
* Fixed: duplicate canonical link. Core's rel_canonical was never removed, so singular pages had two canonicals (a serious mixed-signal for Google). Now exactly one.
* Fixed: duplicate/conflicting robots meta. The plugin echoed its own robots tag alongside core's wp_robots output. Directives now merge through the wp_robots API into a single tag, and indexable pages gain max-image-preview:large, max-snippet:-1 and max-video-preview:-1 for full rich-result eligibility.
* Fixed: Open Graph article tags were output twice per tag, once as an invalid article:tag:Name property.
* Fixed: og:image mixed the 'large' image URL with full-size dimensions, giving social scrapers wrong sizes. URL and dimensions now come from the same full-size rendition.
* Improved: paginated archive pages now canonical to themselves (Google guideline) instead of dropping the page number, and a static posts page gets its correct permalink as canonical.
* Improved: auto-generated meta descriptions are trimmed cleanly at a word boundary to Google's ~160 character display limit.
* Improved: default robots.txt no longer blocks /wp-includes/, /wp-content/plugins/ or /wp-content/cache/ — Google renders pages and needs the CSS/JS in those paths.
* Fixed: typo'd admin page hook names and Plugin URI.

= 1.9.0 =
* Rebuilt the Analytics traffic graph from scratch as a pure SVG chart, replacing Chart.js entirely. An SVG scales cleanly to its container and computes its own height, so the chart can no longer clip, lag, hang, or grow uncontrollably on any device. Keeps the smooth curve, amber gradient fill, glow, animated draw-in, gridlines, date labels and hover tooltips. Also removes the external Chart.js download for a lighter, faster page.

= 1.8.8 =
* Fixed: the Analytics chart was clipped at the bottom (scale appeared to start at 4 instead of 0). Switched to the standard chart sizing pattern and forced the scale to start at zero with headroom, so the full graph is always visible.

= 1.8.7 =
* Fixed (bulletproof): the Analytics chart now sizes from a browser-computed aspect-ratio container with a ResizeObserver, so it draws correctly the first time, every time — no clipping, no lag, no runaway growth.
* Verified: full SEO + GEO test pass — all 51 PHP and 3 JS files lint-clean, all 15 subsystems wired, 26 analysis checks present, GEO llms.txt + AI crawler controls functionally tested, all REST endpoints and head/robots hooks confirmed.
* Cleanup: removed an unused internal file.

= 1.8.6 =
* Fixed: the Analytics chart was being clipped at the bottom (axis starting partway up) and occasionally rendered at the wrong size until a refresh. Removed the clipping and added a self-correcting resize so it draws fully and correctly every time.

= 1.8.5 =
* Fixed: the Analytics chart could grow endlessly and stretch the page on mobile. The chart now holds a fixed proportion so its height can never run away.

= 1.8.4 =
* Fixed (properly this time): the Analytics traffic chart no longer hangs, flashes or re-renders awkwardly. It is now built once and simply updates its data on refresh, so it appears instantly and stays stable.

= 1.8.3 =
* Fixed: the big stat numbers on the Analytics page were invisible in dark mode — now bright white and clearly visible
* Improved: the traffic chart now animates quickly on first load (0.55s) and updates instantly on auto-refresh, so it no longer feels laggy

= 1.8.2 =
* Fixed: unreadable text in dark mode — card/box headers, analytics values, range buttons and engine bars now have proper contrast
* Fixed: the health gauge rendered as a square in some browsers — rebuilt as a clean, crisp circle with a glowing pulse
* Fixed: the Analytics traffic chart no longer hangs or half-renders on load; it now sizes instantly in a fixed container

= 1.8.1 =
* Improved: dark mode and the animated aurora + cursor spotlight now apply across the ENTIRE plugin — Settings, Redirects, Analytics, Bulk Editor, License, Changelog and the setup wizard — not just the dashboard. Every table, card, form, tab and callout is styled for dark.

= 1.8.0 =
* New: full dark-mode overhaul with a light/dark/auto theme toggle (sun/moon in the header) that follows your system setting by default and remembers your choice
* New: dashboard hero with an animated circular SEO Health gauge (0-100), glowing ring, aurora backdrop and cursor spotlight — modeled on the DadsFam Login Security dashboard
* Improved: glassmorphism cards, tables, inputs and tabs all restyle beautifully in dark mode

= 1.7.4 =
* New: the Analytics page is now LIVE — it auto-refreshes every 45s with smoothly rolling numbers, a pulsing LIVE indicator, a glowing gradient-filled chart that animates as it draws, fluidly filling engine bars with a shimmer, and an animated aurora backdrop. All motion respects reduced-motion.

= 1.7.3 =
* New: 3D dynamic card tilt — dashboard and analytics cards now lean toward your cursor with a holographic glare (disabled on touch and reduced-motion)
* Fix: the Welcome notice now stays dismissed permanently and auto-disappears once the plugin is configured
* Fix: post titles containing apostrophes/quotes no longer show raw codes like &#8217; in the analytics tables

= 1.7.2 =
* New: dramatically upgraded interface — animated living-gradient header with light sheen, glassmorphism stat cards that count up and lift on hover, glowing pill tabs, gradient headings and numbers, sliding meta-box tab indicator, and sheen-sweep buttons. All motion respects reduced-motion.

= 1.7.1 =
* New: premium animated GUI — gradient sliding tab indicators, card hover lift, button micro-interactions, animated header accent (with reduced-motion support)
* Improved: GEO Site Summary field now has an "Auto-fill from my site" button and a plain-English example so it is obvious what to write

= 1.7.0 =
* New: Generative Engine Optimization (GEO) — new AI / GEO settings tab
* New: llms.txt auto-generated AI content map at /llms.txt
* New: AI crawler controls for 13 major bots in robots.txt
* New: Speakable schema for voice and AI read-aloud
* New: 3 GEO content checks (question headings, lists/tables, direct answer)
* Fix: Instant Indexing module was initialised twice
* Fix: outdated AI model default for new installs
* Fix: URL rules now refresh automatically after an update so /llms.txt works immediately

= 1.6.0 =
* New: Internal Link Suggestions (free) — a Links tab in the SEO box
* Performance: server-side sitemap caching with automatic invalidation on content changes
* Maintenance: uninstall cleans up new cache entries

= 1.5.1 =
* New: Auto-Redirect on URL change (Premium) with redirect-chain prevention
* Fix: on-by-default toggles could not be switched off
* Fix: modernised search-engine notification via IndexNow (Google retired sitemap ping in 2023)

= 1.5.0 =
* New: real keyword data from the Google Search Console API (queries, clicks, impressions, CTR, position)

= 1.4.x =
* Analytics dashboard rebuilt with trend arrows, engine breakdown, content decay detection
* Chart.js enqueue fix; WooCommerce SEO column layout fix; AI key preserve-on-save fix
* AI Tools rendering fixes (keywords, content optimisation, content outline)
* Dashboard branded banner, SEO tip of the day, robots.txt health check fix

= 1.3.x =
* Instant Indexing (IndexNow + Google) with 3-tab UI, bulk submit, and history
* Styled XSL sitemap browser view; settings save fixes

= 1.2.0 - 1.0.0 =
* Initial release and early iterations: on-page analysis, sitemaps, schema, OpenGraph, redirects, breadcrumbs, image SEO, import, and the freemium licensing system

== Upgrade Notice ==

= 2.12.7 =
Dead links are matched to the right page by its words, and product names with a small word inside can be keywords.

= 2.12.6 =
Autopilot and "Fix all" never lower a page's score, keywords match punctuation the way search engines do, and better product keywords.

= 2.12.5 =
Autopilot never lowers a page's score, keywords match the way search engines read punctuation, and better product keywords.

= 2.12.4 =
One alt text suggestion per picture, and update steps that run even on sites nobody logs into.

= 2.12.3 =
The SEO Brain never offers to replace alt text you wrote yourself.

= 2.12.2 =
Better alt text (the product or page name instead of the file name), no one-word keywords on Autopilot, and an llms.txt summary built from your real keywords.

= 2.12.1 =
New self-learning SEO Brain: it learns your site, prepares and explains fixes, and on Autopilot applies them with full undo. Also: Rand prices count in GEO, keywords with version numbers or "&" can pass, and text is read correctly.

= 2.11.3 =
Scores now count the title your theme shows as the H1, and the featured image and product photos as images. The Analyse button reads the real page in both editors, and existing scores are refreshed in the background.

= 2.11.2 =
Fixes robots.txt (one section for all crawlers, the Sitemap line once, AI crawlers follow your rules too) and makes /sitemap.xml work straight after a new install.

= 2.11.1 =
Fixes the example text under the AI summary box, which showed DadsFam's own description on every site.

= 2.11.0 =
A redesigned plugin and a dashboard that tells you, in plain words, whether people can find you on Google and in AI answers, and what to do next.

= 2.10.0 =
GEO: llms.txt entries now carry their last-updated date, and Article schema leads with the focus keyword. Fixes the get-settings ability reporting unsaved toggles as off.

= 2.9.2 =
Readme wording only. No code changed — safe to skip.

= 2.9.1 =
Readme wording only. No code changed — safe to skip.

= 2.9.0 =
Security release. Hardens JSON-LD schema against markup injection, tightens the capability check on the analysis endpoints, and removes a sitemap cache-key collision. Everything previously printed inline is now properly enqueued.

= 2.8.1 =
Fixes Instant Indexing log times, which displayed hours in the future on any site not on UTC. Includes everything in 2.8.0.

= 2.8.0 =
Faster on every page view: an admin-only 19 KB log is no longer autoloaded. Analyser fix: content inside wrapper divs, Gutenberg groups or page-builder containers now gets its headings and Q&A pairs counted (and Pro's auto-FAQ fires on it). Drafts are judged by their slug. Plus a settings search, live counters and an unsaved-changes bar. Re-scoring happens on each post's next save.

= 2.7.1 =
Housekeeping only. Removes an invalid plugin header and ships a proper translation template. No functional change.


= 2.7.0 =
Six new AI abilities including draft testing, keyword comparison and a site-wide GEO report. Fixes a measurement bug that undercounted words on content written without line breaks between blocks, so scores are now accurate on page-builder and imported content. Tested up to WordPress 7.1.


= 2.6.0 =
Adds a separate GEO score (how quotable your pages are to AI answer engines), five new AI-citability checks, and AI assistant support via the WordPress Abilities API (WP 6.9+). Nothing about your existing SEO output changes.

= 2.0.4 =
Removes the "Archives:" prefix from shop and custom post type archive titles — cleaner tabs, search snippets and social previews (e.g. "Shop" instead of "Archives: Shop").

= 2.0.3 =
Fully removes raw <span> / HTML from every title output — shop, categories, tags, authors, dates, breadcrumbs, schema and sitemaps — on Google, browser tabs and social previews. Recommended for all sites.

= 2.0.2 =
Fixes raw <span> HTML showing in archive titles (shop, categories, tags) on Google, browser tabs and social previews. Recommended for all sites with archive pages.

= 2.0.1 =
Critical fix: prevents a site-wide fatal error on hosts without the PHP mbstring extension. Recommended for everyone; essential on shared/cPanel hosting.

= 1.7.0 =
Adds Generative Engine Optimization (GEO): llms.txt, AI crawler controls, Speakable schema, and GEO content checks — plus bug fixes. Get your content cited by ChatGPT, Google AI Overviews, Perplexity and more.
