=== DadsFam SEO ===
Contributors: dadsfam
Tags: seo, sitemap, schema, ai, geo
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.19.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SEO, GEO and AEO with DadsFam AI built in: a self-learning SEO Brain that runs on your own server, plus sitemaps, schema and llms.txt.

== Description ==

**DadsFam SEO** is a complete, free SEO plugin for WordPress: on-page analysis, XML sitemaps, schema, OpenGraph, breadcrumbs and robots.txt, plus **GEO (Generative Engine Optimization)** tools that help AI answer engines such as ChatGPT, Google AI Overviews, Perplexity, Gemini and Claude find and cite your content. **DadsFam AI** is built in: SEO intelligence that learns your site and writes from your own words, entirely on your own server — no outside AI service, no API key, nothing sent anywhere. You can extend it with the optional **DadsFam SEO Pro** add-on plugin for the AI assistant, redirects and analytics — it plugs into the same dashboard.

Everything described below works on every site. Nothing is disabled, blurred out, time-limited or reduced.

= Free Features =

* **DadsFam AI, built in** — SEO, AEO and GEO intelligence that runs entirely on your own server: no outside AI service, no API key, no account, nothing sent anywhere and nothing to pay per use. It reads every page and builds a map of what your site knows: the ideas it writes about, the topics its pages form and the main page each topic should point to. With search results connected it learns your own click rate at every position in Google and which kinds of titles and descriptions earn clicks on your site, then writes that way. It never invents facts: everything it suggests comes from your own pages
* **SEO Brain** — A self-learning brain for SEO, AEO and GEO. It learns your site in the background, prepares fixes and explains each one in plain English (focus keywords, meta descriptions, SEO titles, alt text, schema, broken internal links, thin tag pages, empty settings), and on Autopilot applies them itself. DadsFam AI writes its descriptions from each page's own sentences, its titles to fit Google's width in pixels, its keywords from what people really type and its alt text from what the picture shows. It reads your sitemap pages the way Google does and keeps any that answer "noindex", redirect or fail to load out of the sitemap. It only ever fills in what is empty, keeps an undo for every change and learns from what you accept, undo or rewrite
* **X-ray any page** — See what DadsFam AI sees: the page's topic, SEO titles that fit Google, descriptions from your own words, focus keywords people would type, the questions people ask and whether the page answers them, the answer AI engines would quote, key takeaways, an FAQ from the page's own sections and what to fix first
* **Topics, gaps and near-duplicates** — Your site's topics and whether their pages link to the main one, subjects your headings cover that deserve a page of their own, pages that say nearly the same thing, and (with search results) what works on your site
* **The SEO Brain checks its own work** — It re-reads what it wrote by itself and takes back what its checks of today would not write (never your own words), learns from the values you rewrite, and notices and works around a run that dies part-way. About five weeks after each change to a description, schema type or homepage title, it compares real search results before and after, allowing for how your whole site moved: what worked teaches it, what cost clicks is changed back. It also learns what people really search for: keywords, pages close to page one, questions a page could answer, and what AI assistants do on your site. Needs a results source such as DadsFam SEO Pro (Google Search Console or its own visit counts); developers can supply their own through filters
* **The SEO Brain fixes what it finds on your live pages** — It reads your pages the way Google does and flags what breaks SEO from outside the plugin: another SEO tool also writing tags, a canonical pointing elsewhere, two titles, the same schema twice. It adds internal links to the pages that need them from your pages that already mention their focus keyword, finds pages losing search traffic and says why, lists pages that share one title in Google, and (with DadsFam SEO Pro) redirects dead addresses people still visit to the page they meant. Every change can be undone, and pages it changes are cleared from your page cache at once
* **Weekly SEO Brain email** — Off until you switch it on: every Monday, what the Brain changed, whether it worked, what is waiting for you, pages close to page one and pages losing traffic
* **On-Page SEO Analysis** — 26-point weighted scoring engine covering keyword placement, density, content length, heading structure, internal/external links, image alt text, readability (Flesch-Kincaid, sentence length, passive voice, transition words) and more. Keywords are matched the way people write them, and titles are measured in pixels, the way Google cuts them
* **Category & Tag SEO** — Full SEO panel on every category, tag, product category and custom taxonomy: title, description, focus keyword, canonical, noindex, live character counters and a Google preview
* **hreflang and Regional editions** — Automatic language tags for Polylang, WPML and TranslatePress, and Regional editions for one business on several country sites (a .com and a .co.za): every site prints the same tags with an x-default, and the SEO Brain checks the other sites agree. Does nothing on single-language sites
* **Site Health Tests** — Five SEO checks added to WordPress's own Tools → Site Health, including detection of the "Discourage search engines" box that silently deindexes entire sites
* **WP-CLI Commands** — `wp dfseo doctor`, `audit`, `rescore` and `sitemap` for bulk work and deploy scripts
* **SERP Preview** — Real-time desktop and mobile search result preview with character counters
* **Internal Link Suggestions** — Finds related published content to link to, ranked by relevance to your focus keyword and title, and shows what you've already linked
* **XML Sitemaps** — Cached index sitemap with per-type sub-sitemaps, a homepage sitemap, image sitemap, and search engine notification via IndexNow on publish
* **Schema / Structured Data** — JSON-LD for Article, WebPage, WebSite + SearchAction, Organisation, BreadcrumbList, and Speakable
* **OpenGraph & Twitter Cards** — Full social sharing meta tags with image support
* **Canonical URLs** — Auto-generated or custom per-post canonical
* **Robots Directives** — noindex, nofollow, noarchive, nosnippet per post
* **Robots.txt Management** — Live virtual robots.txt with custom rules support
* **Breadcrumbs** — Schema-enhanced breadcrumbs via `[dfseo_breadcrumbs]` shortcode
* **Image SEO** — Auto-inject focus keyword into alt text on upload
* **Site Verification** — Google (HTML tag or HTML file), Bing, Yandex, Pinterest
* **Instant Indexing** — IndexNow submission (Bing, Yandex, DuckDuckGo, Seznam, Naver), sent in the background and only from your live site, with manual bulk submission and history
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

* **DadsFam AI assistant** — Ask about your site's SEO in plain words: what to fix first, quick wins close to page one, pages losing traffic and why, keywords and titles for any page, the questions people search that you do not answer yet, how you do in AI answers, competing pages, links and topics, and a brief for a new page. Every answer comes from your own data, with changes you apply in one click and undo in another. It runs on your own server, like the rest of DadsFam AI
* **DadsFam AI in the editor** — Titles and descriptions, the focus keyword from real searches, a page review, FAQs, an answer-first summary, a brief for a new page and text tidy-ups, from the page as it stands in the editor. The writing stays yours
* **Alt text in the media library** — A "Write alt text" button next to every picture, from what your site knows about it
* **Real Keyword Data** — Actual search queries, clicks, impressions, CTR and ranking position straight from the Google Search Console API
* **Real results for the SEO Brain** — Google Search Console numbers (or Pro's own visit counts) so the free SEO Brain can judge its changes, learn from them and find opportunities, and DadsFam AI can learn what earns clicks on your site
* **Redirect Manager** — 301, 302, 307, 410 redirects with hit tracking and regex support
* **Auto-Redirect on URL Change** — Automatically creates a 301 when a published post's slug changes, with redirect-chain prevention
* **Analytics Dashboard** — Organic traffic trends, engine breakdown, and content decay detection over 7–90 day windows
* **Bulk SEO Editor** — Edit focus keyword, title, and description for hundreds of posts at once
* **FAQ Schema** — FAQ rich results, with questions suggested by DadsFam AI
* **Local SEO** — Full LocalBusiness schema with address, phone, geo-coordinates
* **Data Import** — One-click import from Yoast SEO, Rank Math, and All in One SEO
* **WooCommerce** — Product schema and integration
* **News Sitemap** — Google News-compatible sitemap
* **Google Indexing API** — Direct URL submission to Google

= A word about PRO =

Right, let me be straight with you, because I hate being sold to as much as you do.

Everything above is free and it stays free. The scoring engine, XML sitemaps, schema, OpenGraph, canonicals, robots directives, breadcrumbs, internal link suggestions, Instant Indexing and the whole GEO toolkit — none of those are premium features. Those are the things an SEO plugin should just do, and if I put them behind a paywall I would be taking the mickey.

There is a PRO add-on. It exists because I am a dad in Cape Town, and this is one of the things that puts food on the table at my house. That is the honest reason. Not "unlock your potential", not "supercharge your workflow". Just: if this plugin helped your work get found and you can spare it, PRO helps me keep building.

What PRO adds is the heavier lifting you reach for once the basics are in place — an AI assistant that knows your site, DadsFam AI in the editor and the media library, real keyword data from Google Search Console, a redirect manager that catches slug changes on its own, an analytics dashboard, bulk editing across hundreds of posts at once, and one-click import from Yoast, Rank Math or All in One SEO. That is time saved and depth added. It is not the plugin working properly, because the plugin already works properly.

So if the free one does everything you need, brilliant. Genuinely. Use it, and I hope it gets your work in front of the people looking for it. If you get to the point where the extra depth would save you real time, PRO is at plugins.dadsfam.co.za.

Either way, thanks for using something I built. — Zak, DadsFam

= DadsFam AI runs on your own server =

DadsFam AI is part of this plugin, not a connection to someone else's AI: it reads your pages from your own database, works on your own server and keeps what it learns there, with no API key, no account and nothing to pay per use. The DadsFam SEO Pro add-on's assistant and editor tools use the same engine.

== Installation ==

1. Upload the `dadsfam-seo` folder to `/wp-content/plugins/`
2. Activate the plugin in **Plugins → Installed Plugins**
3. Navigate to **DadsFam SEO → Settings** to configure
4. Edit any post or page to see the SEO meta box below the editor

== External services ==

This plugin connects to the services below, each only for the feature that needs it. No personal data is transmitted by the free plugin, and DadsFam AI is not one of them: it runs on your own server and sends nothing anywhere.

= IndexNow (instant indexing) =

While "Auto-Submit on Publish" is on (Settings → Instant Indexing; it is on by default), the plugin tells participating search engines that a page has been published, updated or deleted, so they can recrawl it sooner. It sends the public address of the page, your site's address, your site's IndexNow key and the public location of that key file. It sends no personal data and no post content.

The automatic notice goes about a minute after you publish, update or delete a post, in one request for every page changed meanwhile, and only from your live site: a local or staging copy, or a site set to discourage search engines, sends nothing. The manual bulk-submit button on the same screen sends the addresses you enter straight away.

The requests go to:

* api.indexnow.org - the shared IndexNow endpoint, which distributes the notification to participating engines including Bing, Yandex, Seznam and Naver. Terms: https://www.indexnow.org/terms - Privacy: https://www.indexnow.org/faq
* www.bing.com/indexnow - Microsoft Bing's own IndexNow endpoint, also pinged directly when you use the manual bulk-submit button. Terms: https://www.microsoft.com/servicesagreement - Privacy: https://privacy.microsoft.com/privacystatement

= Your own site =

The Health Check screen requests pages on your own site and reads the HTML that comes back, so it can see what a search engine actually receives rather than trusting the settings. These requests go to your own domain only, and are made while you are on that screen or running `wp dfseo doctor`.

While the SEO Brain's learning is switched on (Settings on the SEO Brain screen), its background run also loads pages of your own site: your homepage, when your theme builds it, so it can be scored and learned from what visitors see, and a few of the pages in your sitemap each hour, to find any that answer "noindex", redirect or do not load. These requests go to your own domain only and send nothing but an ordinary page request.

= Your other regional editions =

Only if you set up Regional editions (Settings → Advanced): the plugin loads the homepage of each other site you list there, at most once an hour, to check it carries the same hreflang tags as this one. It is an ordinary page request to the addresses you entered, with no data from this site attached, and it stops when you clear the list.

The DadsFam SEO Pro add-on is a separate plugin and discloses its own services (its licence server, Google Search Console and the Google Indexing API) in its own readme.

== Frequently Asked Questions ==

= Will the SEO Brain change my pages without asking? =

Not unless you switch on Autopilot. By default it learns and prepares fixes, and nothing changes until you tap Apply. On Autopilot it only fills in fields that are empty (it never overwrites what you wrote), every change is listed with the value it replaced, and any change, or all of them, can be undone. It also reads its own earlier changes again as its checks improve, and takes back any they would no longer write; values you changed since are yours and stay. It runs on your own server and sends nothing anywhere.

= Does DadsFam AI send my content to ChatGPT, Claude or another AI service? =

No. DadsFam AI is part of the plugin and runs inside WordPress on your own server. It reads your pages from your own database, learns from your own search results when DadsFam SEO Pro connects Google Search Console, and keeps what it learns in your own database. There is no outside AI service, no API key, no account and nothing to pay per use.

= Will DadsFam AI write my posts for me? =

No, and that is on purpose. It writes the short things search engines and answer engines read — SEO titles, meta descriptions, focus keywords, alt text, FAQs and a direct answer — from your page's own sentences, and with DadsFam SEO Pro it plans a new page with a brief: the headings people search, the questions to answer and the pages to link to. It never invents facts, and the writing stays yours.

= What is GEO (Generative Engine Optimization)? =

GEO is the practice of optimising your content to be found, understood, and cited by AI answer engines such as ChatGPT, Google AI Overviews, Perplexity, Gemini and Claude — as opposed to traditional SEO which targets the classic search results. As more people get answers from AI, GEO is becoming essential. DadsFam SEO includes an llms.txt generator, AI crawler controls, Speakable schema, and GEO-focused content checks.

= Do I need a Google service account for keyword data? =

To see real keyword data from Google Search Console (queries, clicks, impressions, position), yes — you add a Google service account (the same one used for the Google Indexing API) and grant it access in Search Console. The plugin walks you through it. IndexNow instant indexing for Bing and others works with no setup at all.

= Will this conflict with another SEO plugin? =

Run only one SEO plugin at a time. DadsFam SEO can import your existing data from Yoast, Rank Math, and All in One SEO so you can switch cleanly.

== Screenshots ==

1. Open it and you know if people can find you. One sentence answers whether Google and AI assistants can find your site, with a score built from real checks, one button for the next thing to do, and your homepage the way Google shows it and AI assistants read it.
2. It walks you through setting up. Nine steps that matter, each with a Do it button that takes you straight to the fix, ticking themselves off as you go, next to live site checks and the jobs you do every week.
3. Every page gets a checklist, and suggestions from DadsFam AI. A live Google preview and a score under the editor, an SEO title and description written from your own words to use in one click, and one press of Analyse lists exactly what to change, in plain English.
4. It reads your real pages the way Google does. Health Check catches what a settings screen cannot, such as a cache still serving an old copy, fixes what it safely can in one click, and remembers the last report.
5. When something goes wrong, it tells you what to do. Four things that actually happen, from not showing up on Google to AI assistants not mentioning you, each with the exact steps.
6. AI answers built in and free. Write the summary AI assistants read about you, and choose which AI crawlers may read your site, no add-on needed.
7. The SEO Brain: how well it knows your site, the fixes it has ready, and the Ask me first / Autopilot / Paused switch.
8. X-ray any page and see what DadsFam AI sees: SEO titles that fit Google, descriptions from your own sentences, the keywords people would type, the answer AI engines would quote, the questions people ask and whether the page answers them, and key takeaways. All worked out on your own server.
9. DadsFam AI on the SEO Brain screen: what it has learned about your site, your topics and whether their pages link to the main one, and the subjects worth a page of their own. Search numbers need a results source such as DadsFam SEO Pro.

== Changelog ==

= 2.19.1 =

* **Fixed: AI assistants see a draft's real score.** When an AI assistant (through DadsFam MCP, for example) asked for a post's SEO details, a draft always showed an SEO and GEO score of 0, because scores are only stored once a post is published. Drafts and scheduled, pending or private posts now get their score there and then, from the same checks the plugin always runs, and the answer says whether the score was stored or worked out just now. Published posts keep their stored score.
* **Fixed: saving SEO fields confirms what was kept.** When an assistant changes a post's SEO title, description, focus keyword, schema type, canonical address, noindex or nofollow, every field is read back after saving. The answer says which fields kept the value sent and names any that the plugin's checks refused or changed, along with the post's scores after the change.
* Nothing else changes: the same scores, checks, fixes and features.

= 2.19.0 =

* **Fixed: scheduled tasks no longer run out of memory.** DadsFam SEO loaded DadsFam AI and the SEO Brain on every request, even a page view or a scheduled task that never used them. On a site with many plugins and a 128 MB limit for scheduled tasks, that pushed the total over the limit, so the scheduled task stopped with a "memory exhausted" error and other tasks waited hours. They now load only when something uses them: every page view, wp-admin page and scheduled task uses about 4 to 6 MB less memory (11 MB less in the post editor) when PHP runs without a code cache.
* **Fixed: heavy scheduled jobs wait instead of crashing.** The SEO Brain, the score refresh and the daily clean-up first ask PHP for more memory. If there still is not enough, the job is skipped, tried again 15 minutes later, and one plain line is written to the PHP error log. The SEO Brain also checks there is room for the whole site before it works out fixes, so a large site stuck at a low limit no longer stops part-way; its screen says the run was cut short for memory.
* Nothing else changes: the same scores, checks, fixes and features.
* Developers: the dfseo_job_memory_need filter changes how much free memory, in MB, a heavy scheduled job needs before it starts.

= 2.18.1 =

* **Fixed: Search Console connected with DadsFam SEO Pro now counts.** The dashboard's "Connect Google Search Console" step only looked for a verification code, so it kept asking sites that had connected Search Console with DadsFam SEO Pro's key file to connect it. It now shows it as done. The SEO Brain screen stopped asking too: until Google has shown your pages 1,000 times in four weeks, it shows how many times so far.
* **Fixed: your IndexNow key stays the same.** Pressing Save Settings on the Instant Indexing tab deleted the key, and a new one was made on the next page load, so the key changed every time you saved. It now changes only when you press Generate key. Save Settings also no longer deletes the Google key saved with DadsFam SEO Pro 1.13.0 or older.
* **Fixed: IndexNow works on a site in a folder.** On a site installed in a folder (example.com/blog), the key file IndexNow checks was not found, so IndexNow turned every submission away. It is now found at the address each submission names, and search engines are asked not to list it.
* Fixed: the Instant indexing status for AI assistants said automatic submission was off on a site that never saved the Instant Indexing tab, where it is on.
* Developers: the dfseo_search_console_connected filter tells the dashboard and the SEO Brain that Search Console is connected another way.

= 2.18.0 =

* **New: the SEO Brain checks its own work.** Everything Autopilot wrote is read again with the Brain's checks of today. Autopilot takes back by itself only what cannot be read two ways: sample text WordPress, a theme or a page builder put there (WordPress's own "Sample Page" was the description on five sites), words a page builder split ("for a ll a ges"), a keyword that stops half-way ("acorn kids surf's"), a link on the start of a longer name ("Hand cuff" in "Hand cuff pouch"), a redirect to a page that is gone. Every judgment call it offers back with the reason, for you to decide: a line that says it is a test or will be replaced, a keyword that starts or ends on a small word ("a level tutors" may be just what people search), the writer talking ("Quick one for anyone…"), a client's praise, a sentence that leans on the one before it, your name on a link to one of your pages. Keep what it wrote on a page that reads like a test, put back what it took back from it, or say so on the SEO Brain screen, and the page counts as a real one. The page is thought about again at once, and a value taken back is never offered again. One click puts a value back, even after Autopilot has filled the field again; once you have put back two for one reason, the Brain asks before taking back anything for it again. Keywords from real searches are never taken back for their words, and your own work is never touched, not even what you save while a run is going. A redirect is judged by the page it was made for and where it sends people now, looked at again later in case that page is unpublished, kept when a new page takes the same address, made again when the page is published again, and never made and taken back in a loop. The weekly email lists what was taken back.
* **New: the SEO Brain learns from your edits.** When you rewrite a keyword, title or description it wrote, that kind of fix earns a little less trust, and it learns how you write: the length you like your descriptions, and what you add or take out (a question, your name in the title). A change you leave as it was for two weeks counts in its favour, and offers you turn down three times for one reason stop coming.
* **New: the SEO Brain heals itself.** On one site the Brain had stopped for nine days without anyone knowing. Now a run that dies part-way is recorded with the step, the page and the error. A PHP error on one page or fix: the run carries on with the others at once, and leaves that page or fix out for a week once the error comes up there three runs in a row, so a plugin that fails now and then never empties the site; the same error on most of the pages a part tries for the first time is that code at fault, not your pages, so that part of the run sits out a day and the screen names the plugin's file. One error on many pages is one note, written once or twice a run. A change saved just before another plugin's error is in the list of changes all the same, so it can be undone. A part of the run that keeps failing sits out a day too, and a reading pass that met errors on most pages never replaces what the Brain learned. Running short of memory or time is about the whole run, not the page it happened on: the Brain stops itself before memory runs out, and when the host's limit is reached anyway its runs are smaller for a week, stop in time and still reach every page. When the host kills a run without a word, every page is noted for a week, so a page that hangs is named exactly and left out; two pages that hang are told from the host's time limit, and a slow run from a dead one. Each run's note is also its lock, so two runs never overlap or wipe out each other's record. The SEO Brain screen says what happened and what was left out, in plain words, with a button to try everything again, and says when runs keep stopping early to stay inside PHP's memory limit. When WordPress's scheduled tasks stop running, it says so, and opening wp-admin starts a short Brain run from your browser after your page has loaded.
* **Improved: descriptions.** Never the writer talking about the post, a client's praise, a content note, a sentence that starts with "They…" or "It is also…", one said twice, sample text, or one that starts with a command ("makepkg -si…"). A page that says what it offers ("Our team will check your gate motor…", "Booking is highly recommended.") is never mistaken for any of these. Words a page builder's markup split are joined again, and spaces it left before a full stop are taken out. A sentence that starts with "It" right after one that names what the page is about, or a product's "It's a lightweight insect bite gel…", is offered with the name ("Microsoft Edge is not in the official repos…"), for you to check; never "It's a myth that…", "It's 2026…" or "It's Friday…".
* **Improved: keywords and links.** No keyword that stops half-way, none that starts or ends on a small word unless the page shows it is a name or a thing ("OR Tambo", "A Level tutors", "On Tap Plumbing", "in-ear headphones", "kids ride on"), and none that names a product line without what the product is, while what people really type stays: "plumber near me", "loodgieter naby my", "first aid kit" (also on a product page that is only a list of specs), "being a dad", "a la carte menu", "what is pepper spray used for", "gifts for her". What a product is comes from its name without sizes, colours, flavours or model numbers ("Kids Recorder – Yamaha YRS-24B" is a recorder). One word is never sure enough for Autopilot. No link on the start of another page's longer name, on your own name or a brand most of your products start with, or in a sentence many pages repeat word for word; a page named just that ("Web Hosting") or a guide whose title is about it ("Is Pepper Spray Legal…") gets its links, and Title Case copy ("Buy Hand Cuffs Online") keeps them.
* **Fixed: no "hidden from Google" warning for log-in, sign-up, members' portal, "coming soon" or thank-you pages.** Keeping those out of Google is right, and one client's weekly email warned about "Create Your Login". A page that sells or explains log-ins ("Login Security") still gets the warning. WooCommerce products are no longer called orphans: the shop links them.
* **Fixed: a page cache made every page look like it was losing traffic.** Visits counted as pages are built miss every visit a page cache answers. The SEO Brain now judges nothing by such counts, and with DadsFam SEO Pro 1.13.0, which counts cached visits too, starts again once eight weeks of complete counts are in.
* Improved: placeholder text also covers WordPress's own sample page and first post, WooCommerce's sample products, a page that only says "coming soon", and a page that says it is only a test. A page about testing, news that something "will be replaced", one that says "coming soon" about something new, a product whose short description says what it is, or a page with products, a form, a quiz, a video, events or links to other pages on it, is not placeholder.
* Improved: a tagline in capitals with bars ("WEB DESIGN | SEO | HOSTING") is written as words in the homepage title and llms.txt summary: "Web design, SEO and hosting". Names, places and brands keep their capitals ("Best pizza in Cape Town", "iPhone & Samsung repairs"), and your site's name is not said twice.
* Fixed: Autopilot never applies a fix to a page that was deleted or unpublished since the Brain looked at it, and a developer's own writer (the dfseo_brain_ai_text filter) gets the same checks as the Brain's.
* On update, suggestions made the old way are taken off the list, and the trust in keywords, descriptions and links starts afresh.

= 2.17.4 =

* Fixed: the SEO Brain no longer says your name twice. A site called "DadsFam Forum" was offered the keyword "dadsfam forum forum" and the homepage title "DadsFam Forum Forum | DadsFam Forum". Your own name is also never a topic in your llms.txt summary ("about dial sa").
* Fixed: no title that says less than the one you have. "In South Africa" is only added where the keyword is what the title leads with and the title names no place already, and the rest of the title stays where there is room ("Plumber in Cape Town – 24/7 Call-Outs"): never "SA News Roundup in South Africa", never "Missing Person in South Africa" for a whole headline, and never after a business name. A cut never leaves half a thought ("Local government contacts — add yours") or drops the focus keyword, a roundup keeps its date, and a how-to keeps its own "(3 commands)".
* Fixed: no focus keyword made of a series label ("part 2"), no link on half a sentence ("the numbers on this board work everywhere"), and no description that leans on what came before it ("Government ZA put it out again…") or stops before it says anything. Openings such as "There is no 24-hour waiting period…" and "WordPress 7.1.2 came out on 22 September." now count.
* Fixed: scanner probes such as /.git/HEAD, /.env, /.well-known/… and /admin/… are no longer offered a redirect, and when two pages fit a dead address equally ("/security"), numbers no longer pick one unless the address has them too. On a big site, matching a long list of dead addresses now stops before PHP's time limit.
* New: a page that still shows "Lorem ipsum" or a theme's "dummy text" is left alone, and the SEO Brain screen names it. A page about lorem ipsum, or a tool that makes it, is not one.
* On update, the suggestions made the old way are taken off the list and the SEO Brain thinks again within minutes.

= 2.17.3 =

* Fixed: the SEO Brain no longer suggests a focus keyword made from your name ("dadsfam contact", "ray tac shop") for a page that never uses it. A keyword the page does not use fails every keyword check, and on live sites it took 11 to 17 points off. Any keyword that would lower a page's score now waits for you, with the score before and after, until the title or description uses it.
* Fixed: a dead address that only says how much or how it is packed ("2-ply-24-rolls-300-sheets-pack") was sent to the first page with the same words, a kitchen towel. The SEO Brain now finds the product that lists the same amounts (24 rolls, 300 sheets) and offers it for you to check, or offers nothing.
* Fixed: a product's dead address is never sent to a product with other numbers in its address: the 24-roll pack is not the 12-roll pack, nor the iPhone 13 case the iPhone 14 case. Before, Autopilot could apply that. An article whose number changed ("best-laptops-2025") waits for you.
* Improved: the front page is scored by the title and description Google shows for it: its own, or else the Homepage Title and Description settings. A keyword in the Homepage Title was reported missing from the title.
* Fixed: alt text for a logo cropped in the Customizer no longer starts "Cropped cropped", and which logo file it is ("main", "transparent", "footer") is left out: "DadsFam logo".
* Fixed: a description never names its subject twice in a row ("Portable sensory play tray, 58cm x 43.5cm. A portable sensory play tray made for…").

= 2.17.2 =

* Fixed: a brief for a longer how-to ("How to set up DKIM on cPanel for a Cape Town business") came back as an empty "How to". The title now keeps who the page is for, and the sections plan the task itself.
* Fixed: briefs keep the capitals you type for a place or a name ("best braai spots in Durbanville"), and a heading that runs into its paragraph no longer makes an ordinary word look like a name ("a WordPress Site").

= 2.17.1 =

* Improved: DadsFam AI, tested on a live site's own pages and better for it. Descriptions start from the summary you wrote for a page (its excerpt), cut to fit Google only where what is left says the same thing: "except", "only", "unless" and "you need" always stay, a list is never cut short, and a sentence is never cut at a semicolon. A description is never half a sentence, the page's title said again, a line that leans on the one before it, a note about another version or a notice many of your pages share. Where nothing is good enough, the SEO Brain offers nothing.
* Improved: Autopilot never writes a description under 70 characters or one that does not say what the page is, never gives two pages the same one, never applies one that was cut to fit (even from your own summary: those wait for you), and never puts a price, a sale or an offer that ends in a product's description. Any other description that quotes a price or an offer waits for you, because Google keeps showing it after it changes.
* Improved: focus keywords are the name a title leads with ("DadsFam Live Chat", "AnyDesk not working on CachyOS"), never with "a" in front ("What Is a Staging Site?" is "staging site") and never an idiom or a filler ("wpvibe on your radar", "free version"). One that contains another page's keyword waits for you.
* Improved: names keep their spelling: "iPhone", "eThekwini" and "macOS" at the start of a sentence, "DKIM", "cPanel" and "WooCommerce" in briefs, and no "a" before a name or a subject such as SEO. A brief for "best braai spots in Durbanville" is a round-up ("The Best Braai Spots in Durbanville"), not a price guide.
* Improved: key takeaways come from the page's own "Key takeaways" or "In short" list when it has one, and are never a question, an invitation or a line that needs the one before it.
* Improved: questions and answers. Headings are asked properly, questions written In Title Case are asked in sentence case, a table is never read as one line, and a cost question is only answered with a price.
* Improved: alt text from the picture's own name when it says what the picture shows ("Opus 5.5 for WordPress – developer working late at night"), with version numbers kept and camera codes, dates, "1 of 4", emoji and stock-site names left out. Never a photo credit or a "Photo:" label, never "[SOLVED]", never "Screenshot" for a photo of a screen, never "Home", never a name stuffed with keywords, and never the same words for two pictures on one page.
* Improved: big sites. The SEO Brain's full pass writes fixes for at most 15 seconds at a time, inside PHP's time limit, so a site of 1,000 pages or more on shared hosting never hits it. Pages it does not reach keep their fixes and go first next time.
* Improved: your topics. Contact, the privacy policy and the terms are never a topic's main page, an orphan to fix or a page to link from, and a topic is named by a real subject, never your own name, a filler or a version.
* Fixed: the llms.txt summary no longer repeats your site name; X-ray no longer suggests covering another product's name or a version number; and a caption such as "Burst of colour at the office" is no longer taken for a stock photo credit. The setup wizard no longer logs deprecation notices on WordPress 6.4 and later.
* Developers: DFSEO_Content::site_pages() and the dfseo_site_pages filter.

= 2.17.0 =

* New: DadsFam AI, built into the free plugin. It runs entirely on your own server, from your own pages: no outside AI service, no API key, no account, nothing sent anywhere and nothing to pay per use. It builds a map of what your site knows (the ideas it writes about, the topics its pages form and the main page of each topic) and, with search results connected, learns your own click rate at every position in Google and which kinds of titles and descriptions earn clicks on your site.
* New: the SEO Brain writes with DadsFam AI. Meta descriptions are picked and tightened from the page's own sentences and scored by what earns clicks on your site. Focus keywords are what people really type: a page people find by your name gets one too ("dadsfam contact"), a how-to gets the whole task, and never half a sentence or a describing word. Alt text says what the picture shows, from its caption, what the camera saved in it, the product and its variation, and the heading above it. It never invents facts.
* New: SEO titles. Where a page's title is a problem (cut off in Google, the same as another page's, missing its focus keyword, not saying what people search, or leaving most of the line empty), the Brain offers one that fits Google's width in pixels. Never over a title you wrote, and Autopilot leaves titles to you unless you switch them on.
* New: X-ray, rebuilt on DadsFam AI: the page's topic, SEO titles that fit Google, descriptions from your own words, focus keywords people would type, the questions people ask and whether the page answers them, the answer AI engines would quote, key takeaways, an FAQ from the page's own sections and what to fix first, with examples.
* New on the SEO Brain screen: your topics and whether their pages link to the main one (the missing links are offered as fixes), what works on your site, subjects your headings cover that deserve a page of their own, pages that say nearly the same thing, and the spelling DadsFam AI writes in (as your pages spell, British and South African, or American). The weekly email adds what works and the pages worth writing.
* New: log-in, register, account, messages and other web-app pages are recognised, from any plugin. They get no keyword or description and are offered "Keep out of Google"; the ones DadsFam AI is sure of leave the sitemap at once.
* Improved: keywords are read the way people write them. "web design in Cape Town" uses "web design cape town", the address what-is-ssl-certificate uses "what is an ssl certificate", "An SSL certificate is…" opens a page about it, and singular and plural, "restoring" and "restore", "backup" and "back up" all match. Keyword density is uses per hundred words, as other SEO tools count it, and is not counted for a question keyword, which good writing answers rather than repeats. Scores are refreshed in the background after the update.
* Improved: the title check judges the title Google really shows (your SEO title, or your title template filled in) by its width in pixels, the way Google cuts it. A page without an SEO title of its own was told its title was 0 characters long.
* Improved: Instant Indexing works in the background. Changes go to IndexNow a minute later, in one request for everything changed meanwhile, so saving never waits on a search engine and an import of a thousand posts sends one request; and only from your live site, never from a local or staging copy or a site that discourages search engines.
* Improved: the SEO Brain asks WordPress for the memory it allows its own heavy work on big sites, and starts fresh on how far to trust its keywords, descriptions and alt text, because DadsFam AI makes them differently.
* Improved: shortcodes of plugins that are no longer active are not read as words of the page, and a word is written in capitals only when it is a real acronym (SEO, SSL).
* Improved: the Regional editions check reads your other sites past their page cache and CDN, and checks a problem again every 15 minutes instead of every hour.
* Fixed: dates were two hours early on South African sites (and out by the time zone's offset anywhere outside UTC). The sitemap's last-changed dates, the publish and update times in schema and social tags, and the dates in llms.txt now carry the right time and offset, and cached sitemaps are rebuilt when you update.
* Fixed: a homepage that shows your latest posts, or one your theme lays out with no page chosen, was in no sitemap, and a site with nothing else to list served an empty sitemap index. The homepage now has its own sitemap-home.xml, listed first.
* Fixed: five GEO checks in the editor's checklist showed their code ("geo_tldr_summary") instead of a name. Every check now has a plain name that can be translated, and the title check's name says what it checks (40–60 characters).
* Fixed: the sitemap index no longer prints an empty date, a post with no author no longer names "/author/" (a page that does not exist) in social tags, and a secondary button's label (Analyse, in the editor) no longer disappears under the pointer.
* Fixed: removing the plugin deletes everything DadsFam AI learned, every social profile setting (seven were left behind) and any AI key an earlier version saved.
* Developers: the dfseo_app_pages, dfseo_indexing_public_site and dfseo_sitemap_home filters; dfseo_brain_ai_text lets your own writer supply the Brain's text; DFSEO_Brain::record_post_change() journals a change with an undo, judged on search results like the Brain's own.

= 2.15.0 =

* New: page doctor. The SEO Brain reads your live pages and finds what breaks SEO from outside the plugin: another SEO tool also writing tags (Yoast, Rank Math, All in One SEO, SEOPress, The SEO Framework, Squirrly — even when built into a theme), a canonical pointing to another address, missing or printed twice, two titles or none, two robots or description tags, the same schema printed twice, two sets of social tags. Each one is an alert in plain English that names the pages and the fix.
* New: self-healing dead addresses (with DadsFam SEO Pro). An address that answers "not found" but people still visit — an old link, a bookmark, Google — is matched to the page it meant (a renamed page by its old address, a moved or misspelt one by its words) and sent there with a 301. Autopilot makes the sure ones, nothing is guessed, your own redirects are never touched, and Undo removes the Brain's.
* New: automatic internal links. Pages no page links to, pages with few links and pages close to page one in Google get a link from your pages that already mention their focus keyword: those words become the link, in the page's own text. Only in paragraphs and lists — never headings, quotes, buttons, captions or existing links, never on page-builder pages — one new link per page per run and three at most; each pair of pages is tried once, and Undo puts the page back exactly.
* New: pages losing search traffic. The last four weeks against the four before, allowing for how the whole site moved, with why each page fell (it slipped in the rankings, fewer people search, or fewer click) and what to do. A page losing clicks while Google shows it as often is offered a fresh description written for what people search now, judged five weeks later like every Brain change.
* New: pages that go out with the same title in Google are listed under "Worth a look".
* New: the weekly SEO Brain email, off until you switch it on, with a "Send a test now" button.
* New: a page the Brain changes is cleared from the page cache at once (DadsFam Cache, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, Cache Enabler, SiteGround Optimizer), so visitors and Google see the change now.
* New: the brain-weekly ability, `wp dfseo brain decay` and `wp dfseo brain report`. Developers can supply page totals with the dfseo_search_pages filter, and dead addresses with dfseo_broken_urls.
* Fixed: Jetpack's social tags are switched off while DadsFam SEO writes its own, so pages no longer carry two sets.
* Improved: the Brain's background events are removed when the plugin is deactivated.

= 2.14.0 =

* New: the SEO Brain checks its own work against real search results. About five weeks after it changes a page's meta description or schema type, or the homepage title or description, it compares the four weeks before with four weeks after, allowing for how the whole site moved in the same weeks. A page edited in other ways in those weeks is not judged.
* New: what worked makes the Brain more willing to make that kind of change and teaches it which wording earns clicks on your site (a number, two sentences, speaking to "you"…); new descriptions are written to suit.
* New: what cost clicks is changed back: by itself on Autopilot when the numbers are exact (Google Search Console) and the change was its own, otherwise offered to you with the numbers. After two misses on one page the Brain leaves that page's description to Google.
* New: the Brain learns what people really search for. Pages without a focus keyword get one from the real searches Google shows them for, the pages people see most are worked on first, "Close to page one" lists pages at position 4 to 20 with the clicks a month they could gain and exactly what is missing, and two pages competing for one search are flagged.
* New (AEO): questions people ask Google that a page is shown for but does not answer under a heading of its own.
* New (GEO): visitors sent by AI assistants (ChatGPT, Perplexity, Claude…) and the pages AI crawlers read most, with the ones that are hard for AI to quote flagged.
* New: "Did it work?", "Close to page one in Google" and "Answer engines" on the SEO Brain screen; the brain-results and brain-opportunities abilities for AI assistants; `wp dfseo brain results`.
* The numbers come from a results source: DadsFam SEO Pro supplies Google Search Console data or its own visit counts. Without one, nothing is measured and the Brain works exactly as before. Developers can supply their own with the dfseo_search_metrics, dfseo_search_queries and dfseo_ai_activity filters.
* Improved: the Brain's trust in each kind of fix counts real results as well as what you applied or undid.
* Fixed: on a phone, the plugin's header no longer makes its screens wider than the screen.

= Earlier versions =
The full history, 2.13.0 back to 1.0.0, is in the plugin under DadsFam SEO → What's new.

== Upgrade Notice ==

= 2.19.1 =
AI assistants now see a draft's real SEO and GEO score instead of 0, and are told which SEO fields really saved.

= 2.19.0 =
Uses less memory on every request and never runs out of memory in a scheduled task: heavy jobs wait and try again instead. Recommended for every site, and needed by DadsFam SEO Pro 1.14.0.

= 2.18.1 =
The dashboard counts Search Console connected with DadsFam SEO Pro, your IndexNow key no longer changes when you save the Instant Indexing tab, and IndexNow works on sites installed in a folder.

= 2.18.0 =
The SEO Brain checks its own work, learns from your edits and heals itself when a run dies. Better descriptions, keywords and links, and no false warnings for log-in pages.

= 2.17.4 =
Better SEO Brain suggestions: your name said once, no title that says less than yours, no link on half a sentence, no redirects for scanner probes, and placeholder text spotted. Old suggestions are refreshed on update.

= 2.17.3 =
No focus keyword that lowers a page's score, the right page for old shop addresses, cleaner logo alt text, and no product name said twice in a description.

= 2.17.2 =
Briefs: a longer how-to gets a full brief, and places and names keep the capitals you type.

= 2.17.1 =
DadsFam AI tested on a live site's own pages: descriptions from your own summary and whole sentences, keywords from your titles, the page's own key takeaways, alt text from your pictures' names, and topics without your contact or privacy page.

= 2.17.0 =
DadsFam AI is built in and runs on your own server: better keywords, descriptions, titles and alt text from the SEO Brain, a new X-ray, your topics and the pages worth writing. Also right dates in sitemaps and schema, and a homepage sitemap.

= 2.15.0 =
The SEO Brain now finds and fixes problems on your live pages: conflicts with other tools, dead addresses (with Pro), missing internal links and pages losing traffic. Plus an optional weekly email.

= 2.14.0 =
The SEO Brain now checks its own changes against real search results, changes back what cost clicks, learns what works on your site, and finds pages close to page one (with a results source such as DadsFam SEO Pro).

= 2.13.0 =
Fixes found on live sites: scores only for public content, product tags noindexed, a sitemap that obeys noindex, plain-text schema, Google file verification, theme-built homepages, and Regional editions (hreflang) for country sites.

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
