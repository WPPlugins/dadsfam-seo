<?php
/**
 * Changelog content — full version history.
 * Prepend a new block here every time you ship a release.
 *
 * @package DadsFam_SEO
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// This file is a static HTML view: one long block of markup with no logic in
// it. It is indented with spaces, like the markup in every other view, which
// the tab-indent sniff objects to on every single line. Scoped off here so the
// real signal in this file is not buried under a thousand indentation notices
// -- and so adding a changelog entry does not report as new violations.
// phpcs:disable Generic.WhiteSpace.DisallowSpaceIndent
?>

<div class="dfseo-changelog">

    <!-- ── v2.19.1 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.19.1</span>
            <span class="dfseo-cl-date">12 December 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>AI assistants see a draft&rsquo;s real score.</strong> When an AI assistant (through DadsFam MCP, for example) asked for a post&rsquo;s SEO details, a draft always showed an SEO and GEO score of 0, because scores are only stored once a post is published. Drafts and scheduled, pending or private posts now get their score there and then, from the same checks the plugin always runs, and the answer says whether the score was stored or worked out just now. Published posts keep their stored score.</li>
                    <li><strong>Saving SEO fields confirms what was kept.</strong> When an assistant changes a post&rsquo;s SEO title, description, focus keyword, schema type, canonical address, noindex or nofollow, every field is read back after saving. The answer says which fields kept the value sent and names any that the plugin&rsquo;s checks refused or changed, along with the post&rsquo;s scores after the change.</li>
                    <li>Nothing else changes: the same scores, checks, fixes and features.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.19.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.19.0</span>
            <span class="dfseo-cl-date">12 December 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Scheduled tasks no longer run out of memory.</strong> DadsFam SEO loaded DadsFam AI and the SEO Brain on every request, even a page view or a scheduled task that never used them. On a site with many plugins and a 128&nbsp;MB limit for scheduled tasks, that pushed the total over the limit, so the scheduled task stopped with a &ldquo;memory exhausted&rdquo; error and other tasks waited hours. They now load only when something uses them: every page view, wp-admin page and scheduled task uses about 4 to 6&nbsp;MB less memory (11&nbsp;MB less in the post editor) when PHP runs without a code cache.</li>
                    <li><strong>Heavy scheduled jobs wait instead of crashing.</strong> The SEO Brain, the score refresh and the daily clean-up first ask PHP for more memory. If there still is not enough, the job is skipped, tried again 15 minutes later, and one plain line is written to the PHP error log. The SEO Brain also checks there is room for the whole site before it works out fixes, so a large site stuck at a low limit no longer stops part-way; its screen says the run was cut short for memory.</li>
                    <li>Nothing else changes: the same scores, checks, fixes and features.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">For developers</span>
                <ul>
                    <li>The <code>dfseo_job_memory_need</code> filter changes how much free memory, in MB, a heavy scheduled job needs before it starts.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.18.1 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.18.1</span>
            <span class="dfseo-cl-date">15 November 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Search Console connected with DadsFam SEO Pro now counts.</strong> The dashboard&rsquo;s &ldquo;Connect Google Search Console&rdquo; step only looked for a verification code, so it kept asking sites that had connected Search Console with DadsFam SEO Pro&rsquo;s key file to connect it. It now shows it as done. The SEO Brain screen stopped asking too: until Google has shown your pages 1,000 times in four weeks, it shows how many times so far.</li>
                    <li><strong>Your IndexNow key stays the same.</strong> Pressing Save Settings on the Instant Indexing tab deleted the key, and a new one was made on the next page load, so the key changed every time you saved. It now changes only when you press Generate key. Save Settings also no longer deletes the Google key saved with DadsFam SEO Pro 1.13.0 or older.</li>
                    <li><strong>IndexNow works on a site in a folder.</strong> On a site installed in a folder (example.com/blog), the key file IndexNow checks was not found, so IndexNow turned every submission away. It is now found at the address each submission names, and search engines are asked not to list it.</li>
                    <li><strong>Instant indexing status.</strong> The status for AI assistants said automatic submission was off on a site that never saved the Instant Indexing tab, where it is on.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">For developers</span>
                <ul>
                    <li>The <code>dfseo_search_console_connected</code> filter tells the dashboard and the SEO Brain that Search Console is connected another way.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.18.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.18.0</span>
            <span class="dfseo-cl-date">20 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">SEO Brain</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>The SEO Brain checks its own work.</strong> Everything Autopilot wrote is read again with the Brain&rsquo;s checks of today. Autopilot takes back by itself only what cannot be read two ways: sample text WordPress, a theme or a page builder put there (WordPress&rsquo;s own &ldquo;Sample Page&rdquo; was the description on five sites), words a page builder split (&ldquo;for a ll a ges&rdquo;), a keyword that stops half-way (&ldquo;acorn kids surf&rsquo;s&rdquo;), a link on the start of a longer name (&ldquo;Hand cuff&rdquo; in &ldquo;Hand cuff pouch&rdquo;), a redirect to a page that is gone. Every judgment call it offers back with the reason, for you to decide: a line that says it is a test or will be replaced, a keyword that starts or ends on a small word (&ldquo;a level tutors&rdquo; may be just what people search), the writer talking (&ldquo;Quick one for anyone&hellip;&rdquo;), a client&rsquo;s praise, a sentence that leans on the one before it, your name on a link to one of your pages. Keep what it wrote on a page that reads like a test, put back what it took back from it, or say so on the SEO Brain screen, and the page counts as a real one. The page is thought about again at once, and a value taken back is never offered again. One click puts a value back, even after Autopilot has filled the field again; once you have put back two for one reason, the Brain asks before taking back anything for it again. Keywords from real searches are never taken back for their words, and your own work is never touched, not even what you save while a run is going. A redirect is judged by the page it was made for and where it sends people now, looked at again later in case that page is unpublished, kept when a new page takes the same address, made again when the page is published again, and never made and taken back in a loop. The weekly email lists what was taken back.</li>
                    <li><strong>It learns from your edits.</strong> When you rewrite a keyword, title or description it wrote, that kind of fix earns a little less trust, and it learns how you write: the length you like your descriptions, and what you add or take out (a question, your name in the title). A change you leave as it was for two weeks counts in its favour, and offers you turn down three times for one reason stop coming.</li>
                    <li><strong>It heals itself.</strong> On one site the Brain had stopped for nine days without anyone knowing. Now a run that dies part-way is recorded with the step, the page and the error. A PHP error on one page or fix: the run carries on with the others at once, and leaves that page or fix out for a week once the error comes up there three runs in a row, so a plugin that fails now and then never empties the site; the same error on most of the pages a part tries for the first time is that code at fault, not your pages, so that part of the run sits out a day and the screen names the plugin&rsquo;s file. One error on many pages is one note, written once or twice a run. A change saved just before another plugin&rsquo;s error is in the list of changes all the same, so it can be undone. A part of the run that keeps failing sits out a day too, and a reading pass that met errors on most pages never replaces what the Brain learned. Running short of memory or time is about the whole run, not the page it happened on: the Brain stops itself before memory runs out, and when the host&rsquo;s limit is reached anyway its runs are smaller for a week, stop in time and still reach every page. When the host kills a run without a word, every page is noted for a week, so a page that hangs is named exactly and left out; two pages that hang are told from the host&rsquo;s time limit, and a slow run from a dead one. Each run&rsquo;s note is also its lock, so two runs never overlap or wipe out each other&rsquo;s record. The SEO Brain screen says what happened and what was left out, in plain words, with a button to try everything again, and says when runs keep stopping early to stay inside PHP&rsquo;s memory limit. When WordPress&rsquo;s scheduled tasks stop running, it says so, and opening wp-admin starts a short Brain run from your browser after your page has loaded.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Descriptions.</strong> Never the writer talking about the post, a client&rsquo;s praise, a content note, a sentence that starts with &ldquo;They&hellip;&rdquo; or &ldquo;It is also&hellip;&rdquo;, one said twice, sample text, or one that starts with a command (&ldquo;makepkg -si&hellip;&rdquo;). A page that says what it offers (&ldquo;Our team will check your gate motor&hellip;&rdquo;, &ldquo;Booking is highly recommended.&rdquo;) is never mistaken for any of these. Words a page builder&rsquo;s markup split are joined again, and spaces it left before a full stop are taken out. A sentence that starts with &ldquo;It&rdquo; right after one that names what the page is about, or a product&rsquo;s &ldquo;It&rsquo;s a lightweight insect bite gel&hellip;&rdquo;, is offered with the name (&ldquo;Microsoft Edge is not in the official repos&hellip;&rdquo;), for you to check; never &ldquo;It&rsquo;s a myth that&hellip;&rdquo;, &ldquo;It&rsquo;s 2026&hellip;&rdquo; or &ldquo;It&rsquo;s Friday&hellip;&rdquo;.</li>
                    <li><strong>Keywords and links.</strong> No keyword that stops half-way, none that starts or ends on a small word unless the page shows it is a name or a thing (&ldquo;OR Tambo&rdquo;, &ldquo;A Level tutors&rdquo;, &ldquo;On Tap Plumbing&rdquo;, &ldquo;in-ear headphones&rdquo;, &ldquo;kids ride on&rdquo;), and none that names a product line without what the product is, while what people really type stays: &ldquo;plumber near me&rdquo;, &ldquo;loodgieter naby my&rdquo;, &ldquo;first aid kit&rdquo; (also on a product page that is only a list of specs), &ldquo;being a dad&rdquo;, &ldquo;a la carte menu&rdquo;, &ldquo;what is pepper spray used for&rdquo;, &ldquo;gifts for her&rdquo;. What a product is comes from its name without sizes, colours, flavours or model numbers (&ldquo;Kids Recorder &ndash; Yamaha YRS-24B&rdquo; is a recorder). One word is never sure enough for Autopilot. No link on the start of another page&rsquo;s longer name, on your own name or a brand most of your products start with, or in a sentence many pages repeat word for word; a page named just that (&ldquo;Web Hosting&rdquo;) or a guide whose title is about it (&ldquo;Is Pepper Spray Legal&hellip;&rdquo;) gets its links, and Title Case copy (&ldquo;Buy Hand Cuffs Online&rdquo;) keeps them.</li>
                    <li><strong>Placeholder text</strong> also covers WordPress&rsquo;s own sample page and first post, WooCommerce&rsquo;s sample products, a page that only says &ldquo;coming soon&rdquo;, and a page that says it is only a test. A page about testing, news that something &ldquo;will be replaced&rdquo;, one that says &ldquo;coming soon&rdquo; about something new, a product whose short description says what it is, or a page with products, a form, a quiz, a video, events or links to other pages on it, is not placeholder.</li>
                    <li><strong>Taglines.</strong> One in capitals with bars (&ldquo;WEB DESIGN | SEO | HOSTING&rdquo;) is written as words in the homepage title and llms.txt summary: &ldquo;Web design, SEO and hosting&rdquo;. Names, places and brands keep their capitals (&ldquo;Best pizza in Cape Town&rdquo;, &ldquo;iPhone &amp; Samsung repairs&rdquo;), and your site&rsquo;s name is not said twice.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>No &ldquo;hidden from Google&rdquo; warning for log-in, sign-up, members&rsquo; portal, &ldquo;coming soon&rdquo; or thank-you pages.</strong> Keeping those out of Google is right, and one client&rsquo;s weekly email warned about &ldquo;Create Your Login&rdquo;. A page that sells or explains log-ins (&ldquo;Login Security&rdquo;) still gets the warning. WooCommerce products are no longer called orphans: the shop links them.</li>
                    <li><strong>A page cache made every page look like it was losing traffic.</strong> Visits counted as pages are built miss every visit a page cache answers. The SEO Brain now judges nothing by such counts, and with DadsFam SEO Pro 1.13.0, which counts cached visits too, starts again once eight weeks of complete counts are in.</li>
                    <li><strong>Pages taken down since.</strong> Autopilot never applies a fix to a page that was deleted or unpublished since the Brain looked at it, and a developer&rsquo;s own writer (the dfseo_brain_ai_text filter) gets the same checks as the Brain&rsquo;s.</li>
                    <li><strong>A fresh start on update.</strong> Suggestions made the old way are taken off the list, and the trust in keywords, descriptions and links starts afresh.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.17.4 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.17.4</span>
            <span class="dfseo-cl-date">10 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">SEO Brain</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Your name, said once.</strong> A site called &ldquo;DadsFam Forum&rdquo; was offered the keyword &ldquo;dadsfam forum forum&rdquo; and the homepage title &ldquo;DadsFam Forum Forum | DadsFam Forum&rdquo;. Your own name is also never a topic in your llms.txt summary (&ldquo;about dial sa&rdquo;).</li>
                    <li><strong>No title that says less than yours.</strong> &ldquo;In South Africa&rdquo; is only added where the keyword is what the title leads with and the title names no place already, and the rest of the title stays where there is room (&ldquo;Plumber in Cape Town &ndash; 24/7 Call-Outs&rdquo;): never &ldquo;SA News Roundup in South Africa&rdquo;, never &ldquo;Missing Person in South Africa&rdquo; for a whole headline, and never after a business name. A cut never leaves half a thought (&ldquo;Local government contacts &mdash; add yours&rdquo;) or drops the focus keyword, a roundup keeps its date, and a how-to keeps its own &ldquo;(3 commands)&rdquo;.</li>
                    <li><strong>Keywords, links and descriptions.</strong> No focus keyword made of a series label (&ldquo;part 2&rdquo;), no link on half a sentence (&ldquo;the numbers on this board work everywhere&rdquo;), and no description that leans on what came before it (&ldquo;Government ZA put it out again&hellip;&rdquo;) or stops before it says anything. Openings such as &ldquo;There is no 24-hour waiting period&hellip;&rdquo; and &ldquo;WordPress 7.1.2 came out on 22 September.&rdquo; now count.</li>
                    <li><strong>Redirects.</strong> Scanner probes such as /.git/HEAD, /.env, /.well-known/&hellip; and /admin/&hellip; are no longer offered a redirect, and when two pages fit a dead address equally (&ldquo;/security&rdquo;), numbers no longer pick one unless the address has them too. On a big site, matching a long list of dead addresses now stops before PHP&rsquo;s time limit.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Placeholder text spotted.</strong> A page that still shows &ldquo;Lorem ipsum&rdquo; or a theme&rsquo;s &ldquo;dummy text&rdquo; is left alone, and the SEO Brain screen names it. A page about lorem ipsum, or a tool that makes it, is not one.</li>
                    <li><strong>A fresh list on update.</strong> The suggestions made the old way are taken off the list, and the SEO Brain thinks again within minutes.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.17.3 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.17.3</span>
            <span class="dfseo-cl-date">10 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">SEO Brain</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>No keyword that lowers a page&rsquo;s score.</strong> The SEO Brain no longer suggests a focus keyword made from your name (&ldquo;dadsfam contact&rdquo;, &ldquo;ray tac shop&rdquo;) for a page that never uses it: such a keyword fails every keyword check, and on live sites it took 11 to 17 points off. Any keyword that would lower a page&rsquo;s score now waits for you, with the score before and after, until the title or description uses it.</li>
                    <li><strong>Old shop addresses go to the right page.</strong> A dead address that only says how much or how it is packed (&ldquo;2-ply-24-rolls-300-sheets-pack&rdquo;) was sent to the first page with the same words, a kitchen towel. The SEO Brain now finds the product that lists the same amounts (24 rolls, 300 sheets) and offers it for you to check, or offers nothing.</li>
                    <li><strong>Other numbers, other product.</strong> A product&rsquo;s dead address is never sent to a product with other numbers in its address: the 24-roll pack is not the 12-roll pack, nor the iPhone 13 case the iPhone 14 case. Before, Autopilot could apply that. An article whose number changed (&ldquo;best-laptops-2025&rdquo;) waits for you.</li>
                    <li><strong>Your front page&rsquo;s score.</strong> It is judged by the title and description Google shows for it: its own, or else the Homepage Title and Description settings. A keyword in the Homepage Title was reported missing from the title.</li>
                    <li><strong>Logo alt text.</strong> A logo cropped in the Customizer no longer gets &ldquo;Cropped cropped&hellip;&rdquo;, and which logo file it is (&ldquo;main&rdquo;, &ldquo;transparent&rdquo;, &ldquo;footer&rdquo;) is left out: &ldquo;DadsFam logo&rdquo;.</li>
                    <li><strong>Descriptions.</strong> Never the same name twice in a row (&ldquo;Portable sensory play tray, 58cm x 43.5cm. A portable sensory play tray made for&hellip;&rdquo;).</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.17.2 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.17.2</span>
            <span class="dfseo-cl-date">10 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Briefs</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Longer how-to briefs.</strong> &ldquo;How to set up DKIM on cPanel for a Cape Town business&rdquo; came back as an empty &ldquo;How to&rdquo;. The title now keeps who the page is for, and the sections plan the task itself.</li>
                    <li><strong>Names keep their capitals.</strong> A place or a name you type keeps its capital in the brief (&ldquo;best braai spots in Durbanville&rdquo;), and a heading that runs into its paragraph no longer makes an ordinary word look like a name (&ldquo;a WordPress Site&rdquo;).</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.17.1 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.17.1</span>
            <span class="dfseo-cl-date">10 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">DadsFam AI on real pages</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Descriptions you can trust on Autopilot.</strong> The summary you wrote for a page comes first: its first sentence when the next only announces what follows, or the same summary cut to fit Google, never losing the part the page says matters most. Never half a sentence (&ldquo;When there&rsquo;s a new plugin.&rdquo;), never the page&rsquo;s title said again, never a line that leans on the one before it, never a note about another version, and never a notice many of your pages share. A long sentence is made to fit by taking out its aside, never by cutting off the part that turns it round. Where nothing on a page is good enough, the SEO Brain offers nothing and Google writes its own snippet; a description that is only fair waits for you.</li>
                    <li><strong>Cuts that never change the meaning.</strong> A description is only cut where what is left says the same thing: &ldquo;except&rdquo;, &ldquo;only&rdquo;, &ldquo;but not&rdquo; and &ldquo;you need&rdquo; always stay, and no list is cut short. Autopilot never writes a description under 70 characters or one that does not say what the page is, never gives two pages the same one, never applies one cut to fit (even from your own summary) and never puts a price, a sale or an offer that ends in a product&rsquo;s description. Any other description that quotes a price waits for you.</li>
                    <li><strong>Focus keywords from your titles.</strong> The name a title leads with (&ldquo;DadsFam Live Chat&rdquo;, &ldquo;AnyDesk not working on CachyOS&rdquo;), never with &ldquo;a&rdquo; in front, never an idiom or a filler (&ldquo;wpvibe on your radar&rdquo;, &ldquo;free version&rdquo;). One that contains another page&rsquo;s keyword waits for you.</li>
                    <li><strong>Names spelled right.</strong> &ldquo;iPhone&rdquo;, &ldquo;eThekwini&rdquo; and &ldquo;macOS&rdquo; keep their small first letter, and briefs spell &ldquo;DKIM&rdquo;, &ldquo;cPanel&rdquo; and &ldquo;WooCommerce&rdquo; properly.</li>
                    <li><strong>Big sites.</strong> The SEO Brain&rsquo;s full pass writes fixes for at most 15 seconds at a time, inside PHP&rsquo;s time limit; pages it does not reach keep their fixes and go first next time.</li>
                    <li><strong>Key takeaways</strong> come from the page&rsquo;s own &ldquo;Key takeaways&rdquo; or &ldquo;In short&rdquo; list when it has one, and are never a question, an invitation or a list item written out.</li>
                    <li><strong>Questions and answers.</strong> Headings asked properly (&ldquo;What does each plugin store on your site?&rdquo;), product names without &ldquo;a&rdquo;, Title Case questions in sentence case, tables never read as one line, cost questions only answered with a price, and pages with no searches to go by answered from their own question.</li>
                    <li><strong>Alt text</strong> from the picture&rsquo;s own name when the name says what it shows (&ldquo;Opus 5.5 for WordPress &ndash; developer working late at night&rdquo;), with version numbers kept and camera codes, dates, &ldquo;1 of 4&rdquo;, emoji and stock-site names left out. Never a photo credit or a &ldquo;Photo:&rdquo; label, never &ldquo;[SOLVED]&rdquo;, never &ldquo;Screenshot&rdquo; for a photo of a screen, never &ldquo;Home&rdquo;, never a name stuffed with keywords, never the same words for two pictures on one page, and spelled the way the page spells it.</li>
                    <li><strong>Your topics.</strong> Contact, the privacy policy and the terms are never a topic&rsquo;s main page, an orphan or a page to link from; a topic&rsquo;s main page is the one whose title names it; and a topic is named by a real subject, never your own name, a filler or a version.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>The llms.txt summary no longer repeats your site name, and keeps the capitals your pages use. X-ray no longer suggests covering another product&rsquo;s name or a version number, and does not ask the privacy policy or the terms for a definition. The setup wizard no longer logs deprecation notices on WordPress 6.4 and later.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--pro">With DadsFam SEO Pro 1.12.1</span>
                <ul>
                    <li>The AI assistant says what it can do when you ask (&ldquo;What do you do?&rdquo;), answers short follow-ups (&ldquo;Where?&rdquo;, &ldquo;How?&rdquo;, &ldquo;Why?&rdquo;, &ldquo;Apply it&rdquo;, &ldquo;Undo that&rdquo;) about its last answer, shows where a redirect leads, never cuts a reason off mid-sentence, finds quick wins on your pages without Search Console, and lists the pages with most to gain instead of saying all is well.</li>
                    <li>It understands typing slips (&ldquo;trafic&rdquo;, &ldquo;the smpt post&rdquo;), &ldquo;what&rsquo;s wrong with my &hellip; post&rdquo;, &ldquo;is my contact page in Google?&rdquo;, &ldquo;which of my posts are about &hellip;&rdquo;, &ldquo;how many pages&rdquo; and &ldquo;thanks&rdquo;; gives titles when you ask for a title; never offers a description worse than the one a page has; and says plainly that it does not rewrite text or delete pages.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">For developers</span>
                <ul>
                    <li><code>DFSEO_Content::site_pages()</code> and the <code>dfseo_site_pages</code> filter.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.17.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.17.0</span>
            <span class="dfseo-cl-date">9 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">DadsFam AI, built in</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>DadsFam AI, on your own server.</strong> SEO intelligence built into the free plugin. It runs entirely on your server, from your own pages: no outside AI service, no API key, no account, nothing sent anywhere and nothing to pay per use. It builds a map of what your site knows &mdash; the ideas it writes about, the topics its pages form and the main page of each topic &mdash; and, with search results connected, learns your own click rate at every position in Google and which kinds of titles and descriptions earn clicks on your site.</li>
                    <li><strong>The SEO Brain writes with DadsFam AI.</strong> Meta descriptions picked and tightened from the page&rsquo;s own sentences and scored by what earns clicks on your site. Focus keywords people really type: a page people find by your name gets one too (&ldquo;dadsfam contact&rdquo;), a how-to gets the whole task, and never half a sentence or a describing word. Alt text that says what the picture shows, from its caption, what the camera saved in it, the product and its variation, and the heading above it. It never invents facts.</li>
                    <li><strong>SEO titles.</strong> Where a page&rsquo;s title is a problem &mdash; cut off in Google, the same as another page&rsquo;s, missing its focus keyword, not saying what people search, or leaving most of the line empty &mdash; the Brain offers one that fits Google&rsquo;s width in pixels. Never over a title you wrote, and Autopilot leaves titles to you unless you switch them on.</li>
                    <li><strong>X-ray, rebuilt on DadsFam AI.</strong> The page&rsquo;s topic, SEO titles that fit Google, descriptions from your own words, focus keywords people would type, the questions people ask and whether the page answers them, the answer AI engines would quote, key takeaways, an FAQ from the page&rsquo;s own sections and what to fix first, with examples.</li>
                    <li><strong>Your topics, and the pages worth writing.</strong> The SEO Brain screen shows your topics and whether their pages link to the main one (the missing links are offered as fixes), what works on your site, subjects your headings cover that deserve a page of their own, and pages that say nearly the same thing. The weekly email adds what works and the pages worth writing.</li>
                    <li><strong>Spelling.</strong> DadsFam AI writes the way your pages spell, or British and South African, or American &mdash; your choice, on the SEO Brain screen.</li>
                    <li><strong>Log-in and account pages are recognised</strong>, from any plugin: log in, register, account, messages and the like. They get no keyword or description and are offered &ldquo;Keep out of Google&rdquo;; the ones DadsFam AI is sure of leave the sitemap at once.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Keywords are read the way people write them.</strong> &ldquo;web design in Cape Town&rdquo; uses &ldquo;web design cape town&rdquo;, the address what-is-ssl-certificate uses &ldquo;what is an ssl certificate&rdquo;, &ldquo;An SSL certificate is&hellip;&rdquo; opens a page about it, and singular and plural, &ldquo;restoring&rdquo; and &ldquo;restore&rdquo;, &ldquo;backup&rdquo; and &ldquo;back up&rdquo; all match. Keyword density is uses per hundred words, as other SEO tools count it, and is not counted for a question keyword, which good writing answers rather than repeats. Scores are refreshed in the background after the update.</li>
                    <li><strong>The title check judges the title Google really shows</strong> (your SEO title, or your title template filled in) by its width in pixels, the way Google cuts it. A page without an SEO title of its own was told its title was 0 characters long.</li>
                    <li><strong>Instant Indexing works in the background.</strong> Changes go to IndexNow a minute later, in one request for everything changed meanwhile, so saving never waits on a search engine and an import of a thousand posts sends one request; and only from your live site, never from a local or staging copy or a site that discourages search engines.</li>
                    <li>The SEO Brain asks WordPress for the memory it allows its own heavy work on big sites, and starts fresh on how far to trust its keywords, descriptions and alt text, because DadsFam AI makes them differently.</li>
                    <li>Shortcodes of plugins that are no longer active are not read as words of the page, and a word is written in capitals only when it is a real acronym (SEO, SSL).</li>
                    <li>The Regional editions check reads your other sites past their page cache and CDN, and checks a problem again every 15 minutes instead of every hour.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Dates were two hours early</strong> on South African sites (and out by the time zone&rsquo;s offset anywhere outside UTC). The sitemap&rsquo;s last-changed dates, the publish and update times in schema and social tags, and the dates in llms.txt now carry the right time and offset. Cached sitemaps are rebuilt when you update.</li>
                    <li><strong>The homepage has a sitemap of its own.</strong> A homepage that shows your latest posts, or one your theme lays out with no page chosen, was in no sitemap, and a site with nothing else to list served an empty one. It is now in sitemap-home.xml, listed first.</li>
                    <li><strong>Every check in the editor has a name.</strong> Five GEO checks showed their code (&ldquo;geo_tldr_summary&rdquo;) instead. Check names and the checklist&rsquo;s headings can now be translated, and the title check&rsquo;s name says what it checks (40&ndash;60 characters).</li>
                    <li>The sitemap index no longer prints an empty date, a post with no author no longer names a page that does not exist as its author in social tags, and a secondary button&rsquo;s label (Analyse, in the editor) no longer disappears under the pointer.</li>
                    <li>Removing the plugin deletes everything DadsFam AI learned, every social profile setting (seven were left behind) and any AI key an earlier version saved.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--pro">With DadsFam SEO Pro 1.12.0</span>
                <ul>
                    <li><strong>The AI assistant</strong> answers from your own data in plain words &mdash; what to fix first, quick wins, pages losing traffic, keywords, the questions you do not answer yet, links, topics &mdash; with changes you apply and undo in one click, and plans new pages with a brief. <strong>DadsFam AI in the editor</strong> and <strong>&ldquo;Write alt text&rdquo;</strong> in the media library. All on your own server, like everything here.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">For developers</span>
                <ul>
                    <li>The <code>dfseo_app_pages</code>, <code>dfseo_indexing_public_site</code> and <code>dfseo_sitemap_home</code> filters; <code>dfseo_brain_ai_text</code> lets your own writer supply the Brain&rsquo;s text; <code>DFSEO_Brain::record_post_change()</code> journals a change with an undo, judged on search results like the Brain&rsquo;s own.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.15.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.15.0</span>
            <span class="dfseo-cl-date">9 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">The Brain fixes your live pages</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Page doctor.</strong> The SEO Brain reads your live pages and finds what breaks SEO from outside the plugin: another SEO tool also writing tags (even one built into your theme), a canonical pointing somewhere else, missing or printed twice, two titles, two robots or description tags, the same schema twice, two sets of social tags. Each is an alert that names the pages and the fix.</li>
                    <li><strong>Dead addresses heal themselves</strong> (with DadsFam SEO Pro). An address that answers &ldquo;not found&rdquo; but people still visit is matched to the page it meant &mdash; a renamed page by its old address, a moved or misspelt one by its words &mdash; and sent there with a 301. Nothing is guessed, your own redirects are never touched, and Undo removes the Brain&rsquo;s.</li>
                    <li><strong>Internal links, added for you.</strong> Pages nothing links to, pages with few links and pages close to page one get a link from your pages that already mention their focus keyword. Those words become the link, in your own text: only in paragraphs and lists, never on page-builder pages, one per page per run. Undo puts the page back exactly.</li>
                    <li><strong>Pages losing search traffic.</strong> The last four weeks against the four before, allowing for how your whole site moved, with why each page fell and what to do. A page losing clicks while Google shows it as often is offered a fresh description for what people search now.</li>
                    <li><strong>The same title on several pages</strong> is listed under &ldquo;Worth a look&rdquo;.</li>
                    <li><strong>A weekly email</strong>, off until you switch it on: what the Brain changed, whether it worked, what is waiting for you, and the pages to watch. &ldquo;Send a test now&rdquo; shows you one straight away.</li>
                    <li><strong>Changes show at once.</strong> A page the Brain changes is cleared from your page cache (DadsFam Cache, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, Cache Enabler, SiteGround).</li>
                    <li><strong>For AI assistants and the command line.</strong> The brain-weekly ability, <code>wp dfseo brain decay</code> and <code>wp dfseo brain report</code>.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>Jetpack&rsquo;s social tags are switched off while DadsFam SEO writes its own, so pages no longer carry two sets.</li>
                    <li>The Brain&rsquo;s background events are removed when the plugin is deactivated.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.14.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.14.0</span>
            <span class="dfseo-cl-date">9 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">The Brain learns from Google</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>The SEO Brain checks its own work.</strong> About five weeks after it changes a description, a schema type or the homepage title, it compares four weeks of real search results before and after, allowing for how your whole site moved. A page edited in other ways in those weeks is not judged.</li>
                    <li><strong>It does more of what works.</strong> A change that earned clicks raises its trust in that kind of fix and teaches it which wording works on your site; new descriptions are written to suit.</li>
                    <li><strong>It changes back what did not.</strong> On Autopilot, with exact numbers from Google Search Console, it puts back its own change by itself; otherwise it offers to, with the numbers. After two misses on a page it leaves that page&rsquo;s description to Google.</li>
                    <li><strong>Real searches.</strong> Focus keywords come from the searches Google already shows a page for, and the pages people see most are worked on first.</li>
                    <li><strong>Close to page one.</strong> Pages at position 4 to 20 for a real search, with the extra clicks a month they could get and exactly what is missing on the page. Two pages competing for one search are flagged.</li>
                    <li><strong>Answer engines (AEO and GEO).</strong> Questions people ask Google that a page could answer under its own heading, visitors sent by ChatGPT, Perplexity and Claude, and the pages AI crawlers read most, with the hard-to-quote ones flagged.</li>
                    <li><strong>For AI assistants and the command line.</strong> New brain-results and brain-opportunities abilities, and <code>wp dfseo brain results</code>.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Good to know</span>
                <ul>
                    <li>The numbers come from a results source: DadsFam SEO Pro supplies Google Search Console data, or its own visit counts. Without one nothing is measured and the Brain works exactly as before. Nothing is sent anywhere by the free plugin.</li>
                    <li>On a phone, the plugin&rsquo;s header no longer makes its screens wider than the screen.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.13.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.13.0</span>
            <span class="dfseo-cl-date">8 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fixes &amp; new</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Only public content is scored.</strong> Private records (registrations, invoices, menu items, Customizer drafts, product variations), drafts and binned pages no longer get a score, and the ones they had are removed when you update. The dashboard average is now your real pages&#x27; average.</li>
                    <li><strong>Product tags are noindexed too.</strong> &quot;Noindex tag archive pages&quot; covers WooCommerce product tags as well as post tags.</li>
                    <li><strong>The sitemap obeys noindex.</strong> While tag pages are noindexed their sitemaps are left out and answer 404, the cart, checkout and account pages are never listed, and changing a sitemap or noindex setting refreshes the cached sitemap at once. New installs leave tags out of the sitemap.</li>
                    <li><strong>No empty sitemaps.</strong> A post type with nothing to list gets no sitemap, and an empty one answers 404.</li>
                    <li><strong>No &quot;Home › Home&quot;.</strong> The homepage has no breadcrumb trail, in its schema or on the page.</li>
                    <li><strong>Plain-text schema.</strong> Names and descriptions show a real dash and &quot;&amp;&quot;, not HTML codes. Product descriptions use the short description first and keep their sentences apart (Pro).</li>
                    <li><strong>Readable automatic descriptions.</strong> Headings, paragraphs and list items stay apart instead of running together.</li>
                    <li><strong>Password-protected pages stay private.</strong> Their text no longer appears in the meta description, social preview, schema or llms files.</li>
                    <li><strong>Plain-text homepage description.</strong> An &ldquo;&amp;&rdquo; in your site&rsquo;s tagline no longer shows as &ldquo;&amp;amp;&rdquo; in the Homepage Meta Description box.</li>
                    <li><strong>Setup wizard title.</strong> The wizard&rsquo;s browser tab has a title again, and no longer logs a PHP 8.1+ notice.</li>
                    <li><strong>Google verification.</strong> The name of Google&#x27;s HTML verification file is no longer stored as a meta tag code. Paste a file name and the file is served for you; paste the whole HTML tag and its code is kept.</li>
                    <li><strong>Theme-built homepages.</strong> A homepage laid out by the theme is scored from the page visitors see, not the empty editor. Saving it never waits for the page to load, and the last good copy is used until a new read succeeds.</li>
                    <li><strong>Sharper audit.</strong> A homepage title that is only the site name is flagged, and the focus keyword count leaves out noindexed pages, the cart, checkout, account and blog pages.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Regional editions.</strong> One business on several country sites (a .com and a .co.za): list them under Settings → Advanced and every site prints the same hreflang tags with an x-default. No theme code, and the SEO Brain checks the other sites agree.</li>
                    <li><strong>Tag bloat check.</strong> When near-empty tag pages outnumber your real pages, the audit warns and one click keeps them out of search and the sitemap. The SEO Brain proposes it too, and makes it on Autopilot.</li>
                    <li><strong>The Brain reads your sitemap like Google.</strong> A few pages an hour. Pages another plugin or the theme marks noindex, pages that redirect and pages that do not load are kept out of the sitemap until fixed, and a site hidden from Google raises an alert.</li>
                    <li><strong>Smarter about your homepage.</strong> The Brain learns a theme-built homepage from the live page, suggests a homepage title when yours is only the site name, and never overrides your homepage description.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.7 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.7</span>
            <span class="dfseo-cl-date">6 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">Improved</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Dead links find the right page.</strong> Matched by words, not letters: &quot;tactical-vest-pocketbook&quot; finds &quot;Tactical Vest (Pocketbook)&quot;, never a different vest. Typos still match, and when two pages fit equally well nothing is suggested.</li>
                    <li><strong>Product names as written.</strong> Names with a small word inside (&quot;Surf's Up Bubble Bath&quot;) can now be the keyword, exactly as the title says them.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.6 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.6</span>
            <span class="dfseo-cl-date">6 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">Improved</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>&quot;Fix all for me&quot; never lowers a score either.</strong> A fix that would lower a page's score is put straight back and left for you to look at. One you apply by hand is always applied.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>&quot;How to …&quot; is not a brand.</strong> Titles that simply start the same way (&quot;How to …&quot;, &quot;What is …&quot;) are no longer mistaken for a brand name when choosing keywords.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.5 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.5</span>
            <span class="dfseo-cl-date">5 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">Improved</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Autopilot never lowers a score.</strong> If a change would leave a page&#x27;s SEO score lower, it is undone on the spot and kept for you instead, and Autopilot does not try it again.</li>
                    <li><strong>Keywords match the way search engines read.</strong> Punctuation no longer hides a keyword: &quot;Super Slush - Red&quot; contains &quot;super slush red&quot;, and &quot;Dive &amp; Discover&quot; contains &quot;dive discover&quot;. Scores refresh in the background after the update.</li>
                    <li><strong>Better product keywords.</strong> The Brain no longer starts a keyword with the brand that is on every product (&quot;acorn kids …&quot;), or picks half a name (&quot;day gift set&quot; from &quot;Teacher&#x27;s Day Gift Set&quot;).</li>
                    <li><strong>WordPress sample content is left alone.</strong> The &quot;Sample Page&quot; and &quot;Hello world!&quot; post every new site starts with get no keyword or description. They are for deleting.</li>
                    <li><strong>One-word page names wait for you.</strong> A page called &quot;Shop&quot; or &quot;Home&quot; no longer gives its picture the alt text &quot;Shop&quot; by itself.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.4 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.4</span>
            <span class="dfseo-cl-date">5 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>One alt text suggestion per picture.</strong> A photo shown on more than one page (one picture for two products) gets one suggestion, from the more important page, instead of two that contradict each other.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Update steps run on every site.</strong> Refreshing scores and the Brain's fresh start on trust also run from the Brain's background run, so sites nobody logs into still get them.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.3 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.3</span>
            <span class="dfseo-cl-date">5 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Your own alt text is never offered for replacement.</strong> Even when it repeats the picture's file name or title. Only alt text exactly as the upload filler wrote it (&quot;Dadsfam News Updates&quot;) can be upgraded.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.2 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.2</span>
            <span class="dfseo-cl-date">4 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">Improved</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Alt text from the right place.</strong> A product's photos and a page's featured image now get the product or page name, with the site name taken off the end, instead of the file name with its camera codes and typos.</li>
                    <li><strong>File names only when they check out.</strong> A picture inside the text is named from its file only when every word of that name also appears on the page. Otherwise the page title is offered for you to check, and Autopilot leaves it alone.</li>
                    <li><strong>Upload-time alt text gets fixed too.</strong> Alt text that was only ever the file name, filled in automatically when the picture was uploaded (&quot;Toilet Bowel Cleaner&quot;), can now be replaced with the product or page name. Alt text you wrote yourself is never touched, and Undo puts the old one back.</li>
                    <li><strong>Every kind of fix gets its turn.</strong> On big sites, image and schema fixes are no longer crowded out of the list by hundreds of missing keywords, and Autopilot works on all of them at once.</li>
                    <li><strong>No one-word keywords on Autopilot.</strong> It prefers a phrase from the page's own title (&quot;returns policy&quot;, not &quot;policy&quot;), and a single word always waits for you.</li>
                    <li><strong>A better llms.txt summary.</strong> Built from the keywords of your most important pages, never from dates, and it always waits for your approval.</li>
                    <li><strong>A fresh start on trust.</strong> Alt text and keywords are now made differently, so the Brain forgets how much you trusted the old way.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.12.1 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.12.1</span>
            <span class="dfseo-cl-date">4 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">New</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>The SEO Brain: a self-learning brain for SEO, AEO and GEO, free.</strong> It reads every page in the background, a few dozen at a time so your site never slows down, and learns your site: which phrases each page is about, how rare each phrase is across the whole site, and which pages your own links treat as the most important.</li>
                    <li><strong>It prepares fixes and explains each one.</strong> A focus keyword for every page without one, a meta description written from the page's own sentences, alt text for pictures, the right schema for contact, about and FAQ pages, broken links between your own pages, and empty site settings: business name, logo, sharing picture and the llms.txt summary AI assistants read.</li>
                    <li><strong>Ask me first, or Autopilot.</strong> By default nothing changes until you tap Apply, or &quot;Fix all for me&quot;. On Autopilot it applies the fixes it is sure of by itself, new pages included, within minutes of publishing. It only ever fills in what is empty, never overwrites your own work, and lists every change with an Undo, plus &quot;Undo everything&quot;.</li>
                    <li><strong>It learns from you.</strong> Undo one kind of fix a few times and Autopilot stops doing it and asks instead. A keyword you turn down is never suggested for that page again, and it learns whether you like two- or three-word keywords.</li>
                    <li><strong>It keeps watch.</strong> Search engines blocked in Settings → Reading, a second SEO plugin running, plain ?p=123 addresses, important pages set to noindex, pages nothing links to (and which pages to link them from), pages chasing the same keyword, and repeated descriptions.</li>
                    <li><strong>Its ideas appear under the editor too.</strong> In the SEO box where you write, one tap fills in the suggested keyword or description for you to check. Nothing is saved until you save the page.</li>
                    <li><strong>No keyword clashes, ever.</strong> It never proposes the same keyword for two pages, or a piece of one another page already targets. Cart, checkout, account and hidden pages are left alone.</li>
                    <li><strong>Tested on a real shop.</strong> On a real 246-page shop and blog its keyword picks matched the ones already chosen by hand on 83% of pages, and it found real broken links between the site's own pages.</li>
                    <li><strong>X-ray any page.</strong> See the keyword the Brain would pick and why, a ready description, key takeaways and question headings AI answer engines like to quote, and the pages it should link to.</li>
                    <li><strong>Reachable by AI assistants and the command line.</strong> Eight new abilities and <code>wp dfseo brain</code>. It all runs on your own server; nothing is sent anywhere.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Prices in Rand now count in the GEO score.</strong> The check looks for prices, percentages and dates, but it reads your text in lower case and was looking for a capital R, so &quot;R500&quot; was never found and every South African price was ignored. Rand amounts such as R500, R 1 000, ZAR 250 and 500 rand now count, and &quot;for 2&quot; is not mistaken for a price.</li>
                    <li><strong>Keywords with a dot, an apostrophe, &quot;&amp;&quot; or an accent can now pass &quot;keyword in URL&quot;.</strong> WordPress turns &quot;WordPress 7.1.2&quot; into the address wordpress-7-1-2, but the check looked for wordpress-7.1.2, so version numbers and names like these could never pass. The keyword is now cleaned the same way WordPress cleans an address.</li>
                    <li><strong>A keyword with &quot;&amp;&quot; or an apostrophe now matches its own title and text.</strong> WordPress saves &quot;&amp;&quot; as &quot;&amp;amp;&quot;, and many editors turn ' into a curly one, so those keywords were never found. Both sides are now compared the same way.</li>
                    <li><strong>Full stops inside &quot;WordPress.org&quot;, version numbers, prices and web addresses no longer end a sentence.</strong> They chopped sentences into fragments, which threw off sentence length, transition words and reading ease.</li>
                    <li><strong>Content saved on one line is no longer read as one giant paragraph.</strong> Page builders, imports and the REST API often save it that way. Each paragraph, heading and list item now counts on its own, so the paragraph-length check judges the paragraphs you actually wrote.</li>
                    <li><strong>Transition words are matched as whole words.</strong> &quot;Concept&quot; no longer counts as &quot;once&quot;, &quot;seconds&quot; as &quot;second&quot;, or &quot;third-party&quot; as &quot;third&quot;.</li>
                    <li><strong>The home page is no longer marked down for a keyword missing from its address.</strong> Its address is just your domain name, but the check looked at the page's slug, which never appears in it. It now says there is nothing to do.</li>
                    <li><strong>Links to your own site count as internal however they are written.</strong> With or without &quot;www.&quot;, and with http:// or https://, they now count, and a look-alike address such as yoursite.com.example.net no longer does.</li>
                    <li><strong>Checks that do not apply to a page get their own group.</strong> They sit under &quot;Does not apply here&quot; in the editor instead of under &quot;Needs improvement&quot;.</li>
                    <li><strong>Scores you already have are refreshed for you.</strong> After the update, every page that already has a score is re-scored in the background, 25 pages a minute, so the dashboard shows the new numbers without you saving each page again.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.11.3 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.11.3</span>
            <span class="dfseo-cl-date">3 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Your page's title now counts as its H1 heading.</strong> Nearly every theme shows the title as the H1 at the top of a post, page or product, but the score only looked for an H1 inside the text you write. So a page laid out the right way lost points for having &quot;no H1&quot;, while a page with an extra H1 typed into its text was told it had &quot;exactly one H1&quot; when visitors actually saw two. The score now counts the title, and when the text adds a second H1 it says so and suggests changing it to an H2.</li>
                    <li><strong>The featured image and a product's photos now count as images on the page.</strong> Only pictures placed inside the text counted before, so every product with a photo was told to &quot;add images&quot;, and the alt text on its photo was never checked. The featured image and the product gallery now count, and their alt text is checked like any other image's.</li>
                    <li><strong>The Analyse button now scores the page as it really is.</strong> The classic editor sent the text with every heading, list, link and picture stripped out, and on a product it could send the short description instead of the description. The block editor sent nothing at all, so the page was scored as if it were empty. It now reads the full page, the title and the featured image from whichever editor you use.</li>
                    <li><strong>Scores you already have are brought up to date for you.</strong> After the update, every page that already has a score is re-scored in the background, 25 pages a minute, so the numbers on the dashboard and in your post lists follow the new rules without you saving each page again.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.11.2 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.11.2</span>
            <span class="dfseo-cl-date">3 October 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>robots.txt had two "User-agent: *" sections and the Sitemap line twice.</strong> Many crawlers only read the first section, so they missed the rules WordPress and your other plugins add, such as WooCommerce's rules that keep add-to-cart links, shop logs and private downloads out of search. There is now one section with every rule in it, and the Sitemap line once.</li>
                    <li><strong>AI crawlers you let in now follow your site's rules too.</strong> A crawler with its own section in robots.txt skips the general one, so they could crawl the admin area, search results and add-to-cart links. Bots that share a setting are now listed together.</li>
                    <li><strong>Custom robots.txt rules no longer wipe out everyone else's.</strong> Your rules are added to the ones WordPress and your other plugins write, and a rule typed without a "User-agent:" line now applies to every crawler instead of being ignored.</li>
                    <li><strong>/sitemap.xml and /llms.txt work straight after a new install.</strong> Before, they only worked once the permalinks had been saved by hand.</li>
                    <li><strong>/sitemap.xml and /llms.txt load at their own address.</strong> They were redirected to a version with a slash on the end first. They now load at the address robots.txt gives crawlers.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.11.1 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.11.1</span>
            <span class="dfseo-cl-date">26 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>The example under Site Summary spoke for DadsFam.</strong> On the AI / GEO tab it ended with "We sell premium WordPress plugins and offer support to small businesses" on every site. It now shows your own site name and tagline, and suggests what to add.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.11.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.11.0</span>
            <span class="dfseo-cl-date">26 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">New look</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>A redesigned plugin, and a dashboard that answers the question you actually have.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>"Can people find you on Google and in AI answers?"</strong> The dashboard answers it with a score out of 100 built from real checks on your site, a plain Yes, Mostly or Not yet, and one button for the next thing to do.</li>
                    <li><strong>Your homepage as the world sees it.</strong> A Google result and what AI assistants read about you, side by side, with a warning when the title or description would be cut off.</li>
                    <li><strong>A setup checklist</strong> with a Do it button on every step, plus the pages that most need work, the pages without a focus keyword, site checks, everyday jobs and an "If something goes wrong" section.</li>
                    <li><strong>Support tab.</strong> The ways to get help, the one line to paste into a message with a Copy button, and the other DadsFam plugins.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">Improved</span>
                <ul>
                    <li><strong>Every screen redesigned</strong>, in FREE and PRO: header, tabs, cards, buttons, fields and a full dark mode. The emoji used as icons are replaced by a crisp icon set that looks the same everywhere.</li>
                    <li><strong>Health Check remembers its last report</strong>, so you see your results straight away, and the dashboard shows the last score.</li>
                    <li><strong>Changelog is now What's new.</strong></li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>Pressing Analyse under the editor showed the checklist but left the score at 0 and "Not analysed" until you saved, and the reading-ease meter read 0. Both now update straight away.</li>
                    <li>The WordPress footer could sit on top of the dashboard's cards.</li>
                    <li>The "Get PRO" box appeared twice on the dashboard.</li>
                    <li>The dashboard's tips could not be translated.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.10.0 ───────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.10.0</span>
            <span class="dfseo-cl-date">9 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">GEO &amp; AEO</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>Two small signals answer engines actually use, and one misleading readout fixed.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">Improved</span>
                <ul>
                    <li><strong>llms.txt dates every article.</strong> Each entry now ends with its last-updated date, so an AI engine choosing between two similar pages can prefer the fresher one.</li>
                    <li><strong>Article schema leads with the focus keyword.</strong> The <code>keywords</code> property puts the phrase the page was written to answer first, then the tags. Before, only tags were listed.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>The get-settings ability made schema look switched off.</strong> Schema, Open Graph, breadcrumbs, speakable and search-engine pings are on by default when never saved, but the ability reported them as empty. Any assistant reading it would have thought schema was disabled when it was live. It now reports what the site actually does.</li>
                </ul>
            </div>
            <p class="dfseo-cl-note">Also carries the readme additions from 2.9.1 and 2.9.2: the &ldquo;A word about PRO&rdquo; note and the line that nothing in the free plugin is disabled, blurred out, time-limited or reduced.</p>
        </div>
    </div>

    <!-- ── v2.9.0 ────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.9.0</span>
            <span class="dfseo-cl-date">7 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Security &amp; compliance</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>Everything raised by the WordPress.org plugin review, addressed.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Security</span>
                <ul>
                    <li><strong>Schema output hardened.</strong> The JSON-LD block is now encoded with <code>JSON_HEX_TAG</code>, so a title or description containing <code>&lt;/script&gt;</code> can no longer close the block early and have the rest of the page treated as HTML.</li>
                    <li><strong>Analysis endpoints check the right permission.</strong> They report on one specific post but only checked the broad &ldquo;can edit posts&rdquo; capability. They now require edit access to <em>that</em> post, so nobody can read back the findings for a private or another author&rsquo;s draft.</li>
                    <li><strong>Sitemap cache keys can no longer collide.</strong> Unknown sitemap types are rejected with a 404 rather than having stray characters stripped out, which could have let one request overwrite another&rsquo;s cached sitemap.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Compliance</span>
                <ul>
                    <li><strong>Nothing is printed inline any more.</strong> Every script and stylesheet that used to be written straight into a page &mdash; health check, Instant Indexing, setup wizard, changelog, AI/GEO tab, category and tag fields, the product list column, the welcome notice &mdash; is now a registered, enqueued file. Better caching, and it plays properly with security policies.</li>
                    <li><strong>The welcome notice stays where it belongs.</strong> It used to appear on every admin screen until dismissed; now it shows only on the Dashboard and Plugins screens.</li>
                    <li>Dropped the <code>Tested up to</code> header from the main plugin file &mdash; it belongs only in readme.txt.</li>
                    <li>The add-on is called DadsFam SEO Pro everywhere now, and the description no longer makes claims it cannot back up.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.8.1 ────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.8.1</span>
            <span class="dfseo-cl-date">6 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Housekeeping</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>One timezone bug in the Instant Indexing log.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Log times were shown in the future.</strong> Entries were stored with a timestamp that WordPress had already shifted by your site&rsquo;s timezone, and the screen then applied that shift a second time &mdash; so on a UTC+2 site every row read two hours ahead of when it really happened. New entries store true UTC, and the ones already on your site are corrected once on update. Only rows that are genuinely dated in the future are touched, so nothing that was already right gets moved.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.8.0 ────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.8.0</span>
            <span class="dfseo-cl-date">6 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Analyser accuracy + easier Settings</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>Two scoring bugs that undersold well-structured pages, and three things that make Settings harder to get wrong.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>The analyser could not see headings inside a container.</strong> Two GEO checks &mdash; chunkable sections and question-and-answer pairs &mdash; only looked at the direct children of your content. A page whose content sat inside a wrapper div, a Gutenberg Group or Columns block, or any page-builder container was told it had &ldquo;no headings&rdquo; and &ldquo;no Q&amp;A pairs&rdquo; no matter how well it was written, and Pro&rsquo;s automatic FAQ schema never fired on it. The walker now reads the whole document in order, at any depth.</li>
                    <li><strong>Drafts always failed the URL check.</strong> An unpublished post&rsquo;s link is still <code>?p=123</code>, so &ldquo;focus keyword in URL&rdquo; failed on every draft. It now also judges the slug WordPress will use.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Faster</span>
                <ul>
                    <li><strong>Stopped loading an admin-only log on every page view.</strong> The Instant Indexing log runs to roughly 19&nbsp;KB at its 100-entry cap, and it was sitting in WordPress&rsquo;s autoload set &mdash; read from the database and unserialised on <em>every</em> request, front end included, purely to sit unused in memory. It is only ever shown on its own settings screen. Now excluded from autoload, with a one-time migration for existing sites: on a measured install that took the plugin&rsquo;s autoloaded footprint from 21.1&nbsp;KB down to about 2&nbsp;KB.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Find a setting.</strong> A search box above the Settings tabs filters the rows on the tab you are on, and when nothing matches it names the tabs whose subject does &mdash; &ldquo;Try: Schema &middot; Advanced&rdquo;.</li>
                    <li><strong>Live character counters</strong> under the homepage title and description, coloured for too short, just right, and &ldquo;Google will cut this&rdquo;.</li>
                    <li><strong>A save bar that tells you.</strong> Save Settings now stays in view, lights up the moment something changes, and the browser warns before you leave with unsaved changes.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.7.1 ────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.7.1</span>
            <span class="dfseo-cl-date">4 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Housekeeping</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>Two housekeeping fixes. Nothing about how the plugin works has changed.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Removed an invalid &ldquo;Network&rdquo; header.</strong> WordPress only accepts that header when it is switched on, and it should simply be left out otherwise. It never affected how the plugin ran, but it is not valid and WordPress.org&rsquo;s automated scan rejects it.</li>
                    <li><strong>Added a real translation template.</strong> The <code>/languages</code> folder the plugin points at was empty, and empty folders do not reliably survive being unzipped &mdash; which can leave the plugin pointing at a folder that is not there. It now carries a proper POT file covering all 761 translatable strings, so anyone translating the plugin has something to start from.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.7.0 ────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.7.0</span>
            <span class="dfseo-cl-date">4 September 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">More AI + Accuracy</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>Six new AI abilities, a fix to how your content is measured, and WordPress.org submission hardening.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Test a draft before you save it.</strong> An assistant can now score a title, meta description, focus keyword or rewritten body and get both scores back plus every failing check &mdash; without writing anything to your site. Get the wording right first, then save once, instead of saving a guess and re&#8209;scoring afterwards.</li>
                    <li><strong>Compare focus keywords properly.</strong> Give it a page and up to ten candidate keywords and it ranks them best&#8209;first, showing which keyword checks each one passes. Choosing a focus keyword used to be guesswork &mdash; the keyword has to land in your title, your opening, a heading and your URL, and which candidate does that best is not obvious by eye.</li>
                    <li><strong>A site&#8209;wide GEO report.</strong> A per&#8209;page score tells you one page is weak. This samples your published content and tells you which GEO checks your <em>whole site</em> keeps failing, with the average score and your weakest pages. That is the thing actually worth fixing.</li>
                    <li><strong>Internal link suggestions over the API.</strong> The link engine from the editor sidebar is now available to an assistant, so it can find related content to link to and see what you have already linked.</li>
                    <li><strong>Bulk SEO updates.</strong> Titles, descriptions, keywords, schema types and robots flags across up to 50 posts in one call, each re&#8209;scored. Rows are applied independently, so one bad post id fails that row rather than losing the batch.</li>
                    <li><strong>Instant indexing status.</strong> Whether IndexNow is configured, whether it fires automatically on publish, and what it recently sent to search engines.</li>
                    <li>That takes the free plugin from 9 AI abilities to 15.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Your content was being measured wrong, and shorter than it is.</strong> Stripping the HTML out of a page put nothing in place of each tag, so <code>&lt;h2&gt;Key takeaways&lt;/h2&gt;&lt;p&gt;Costs&hellip;</code> collapsed into <code>takeawaysCosts</code> &mdash; one nonsense token where there should be two real words. On any content written without line breaks between blocks &mdash; page builders, imported posts, anything minified &mdash; this undercounted the word total by roughly a quarter, skewed sentence and paragraph splitting, and made every check that looks for a word at a block boundary silently miss. Tags are now replaced with a space, so word count, readability, density and keyword matching are right on every kind of content.</li>
                    <li><strong>Five code&#8209;quality suppressions were silently doing nothing.</strong> They used an em dash where the code checker requires a double hyphen before the reason, so the instruction never parsed and the warnings stayed live the whole time. Written correctly now.</li>
                    <li><strong>An admin tab link was printed without escaping.</strong> A URL built for the header tab strip skipped the escaping helper. Not exploitable in the shipped code, but it should never have gone out unescaped.</li>
                    <li><strong>Form and URL data is now unslashed before it is cleaned.</strong> WordPress adds slashes to incoming data, so cleaning it without removing those first could leave a stray backslash in what got saved. Fixed across the setup wizard, the editor panel, the indexing screen and the admin tab strip.</li>
                    <li><strong>Translations no longer load too early.</strong> The old loading call has been unnecessary since WordPress 4.6 and on current versions it triggers a &ldquo;called incorrectly&rdquo; notice in debug mode. Removed &mdash; the same strings still translate, WordPress just loads them when they are first needed.</li>
                    <li><strong>A sitemap code-checker note was cancelling itself out</strong>, leaving a warning live that was meant to be accounted for.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Every outside service is now documented.</strong> A new section in the readme spells out exactly which third&#8209;party services the plugin contacts, what it sends, and when &mdash; the two IndexNow endpoints, and the fact that Health Check only ever requests pages on your own site. Nothing leaves your site until you switch the feature on.</li>
                    <li><strong>Checked against WordPress.org&rsquo;s own review tools.</strong> The plugin now reports zero errors and zero warnings under both Plugin Check rulesets, and zero compatibility issues from PHP 7.4 all the way through PHP 8.4.</li>
                    <li>Compatibility: tested up to WordPress 7.1.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.6.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.6.0</span>
            <span class="dfseo-cl-date">15 August 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">GEO Score + AI</span>
        </div>
        <div class="dfseo-cl-body">
            <p><strong>A separate GEO score, five new AI-citability checks, and AI assistant support.</strong></p>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                <li><strong>A GEO score, scored separately from your SEO score.</strong> Ranking on Google and getting quoted by ChatGPT are two different jobs, and one number cannot tell you how you are doing at both. Every page now carries its own 0&ndash;100 GEO score next to its SEO score, so you can spot a page that is strong for search and weak for AI answers &mdash; and fix exactly that.</li>
                <li><strong>Five more GEO checks</strong> &mdash; concrete figures, question-and-answer pairs, a summary block, chunkable sections, and a plain definition of your subject. Each one is based on what AI answer engines actually quote.</li>
                <li><strong>AI assistant support.</strong> Connect an AI assistant through an MCP plugin such as WPVibe and it can analyse a page, get every failing check in fix-this-first order, rewrite your title and meta description, find your weakest content by SEO or GEO score, run the site audit, and manage your llms.txt and AI-crawler settings. Requires WordPress 6.9 or newer.</li>
                <li>Every AI action requires the same permission the plugin&rsquo;s own screens use.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>The readme listed 8 tags when WordPress.org only indexes 5.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li>Compatibility: tested up to WordPress 7.0.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.2.1 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.3.0</span>
            <span class="dfseo-cl-date">17 July 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Health Check</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Health Check &mdash; one button that checks your site and fixes what it safely can.</strong> It doesn&rsquo;t just read your settings. It loads your real pages the way Google does and reads the HTML that comes back, so it catches what a settings screen never could: a caching plugin serving an old copy, a theme fighting the plugin, or a setting that looks saved but never reaches your visitors. Every problem is written in plain English, with the reason it actually matters to you.</li>
                    <li><strong>It refuses to guess.</strong> Deterministic problems &mdash; a wrong toggle, a missing logo when your site already has one, products left out of your sitemap, invalid stored data &mdash; get a one&#8209;click fix, or fix the lot at once. Anything needing a decision from you (your focus keywords, your homepage wording, your business address) is flagged &ldquo;Needs you&rdquo; and left alone. A wrong address is worse than a blank one, because Google cross&#8209;checks it against your Google Business Profile.</li>
                    <li>New <code>dfseo_health_checks</code> filter &mdash; register your own checks and fixes.</li>
                    <li><strong>Thin attachment pages are gone.</strong> WordPress mints a near&#8209;empty page for every image you upload &mdash; Google crawls them, and they can rank instead of the page the image belongs to. They now 301 to their parent post, or to the file itself when orphaned. On by default.</li>
                    <li><strong>llms-full.txt for AI engines.</strong> llms.txt tells ChatGPT, Claude and Perplexity what you have; the new <code>/llms-full.txt</code> hands them the content itself &mdash; clean markdown, headings and links intact, size&#8209;capped, cached, noindex respected. Being readable is how you get cited.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Your Home Title and Home Description now actually apply.</strong> On any site with a static homepage &mdash; which is most of them &mdash; neither setting did anything. A static front page is also a single page, so it was caught by the singular branch and returned before the home branch was ever reached. The result: the most valuable title on your whole site rendered as &ldquo;Home &ndash; Site Name&rdquo;, with a description scraped out of the page and cut off mid&#8209;sentence. Both settings now work, and an SEO title set on the homepage itself takes precedence over them.</li>
                    <li><strong>SEO meta is registered with WordPress, so the REST API can read and write it.</strong> Sending a <code>meta</code> payload to <code>/wp/v2/&lt;type&gt;/&lt;id&gt;</code> used to be discarded silently &mdash; the request returned <code>200 OK</code> and nothing saved, with no error to explain it. Any automation built on this plugin was failing without saying so. Writes from REST, WP&#8209;CLI and other plugins now run through the same sanitisers the SEO panel uses. Score, grade and word count are exposed read&#8209;only &mdash; they are earned by your content, not set by the caller.</li>
                    <li><strong>Schema Type is validated, and page types no longer collide with article types.</strong> The field accepted any text at all, so <code>@type</code> could be anything. Worse, picking &ldquo;Article&rdquo;, &ldquo;Blog Post&rdquo; or &ldquo;News Article&rdquo; retyped the page node, putting a <em>second</em> duplicate Article on the page next to the real one already output for every post. Those choices now steer the article node &mdash; what the setting always meant &mdash; the page node stays a WebPage subtype, and anything unrecognised falls back to the default.</li>
                    <li><strong>One business, one node.</strong> With a local site type selected you got two competing entities: an Organization with your logo and social profiles but no address, and a LocalBusiness with your address but no <code>@id</code>. Neither was complete. Local SEO data is now merged into your site&rsquo;s single Organization node.</li>
                    <li><strong>og:image:type no longer calls every image a JPEG.</strong> Any image without a known mime type &mdash; one taken from post content, or your default social image &mdash; was announced to Facebook, LinkedIn and X as <code>image/jpeg</code> regardless of what it actually was. The type is now read from the image, and the tag is left out rather than guessed when it genuinely can&rsquo;t be determined.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>The Local SEO tab tells you when it isn&rsquo;t switched on.</strong> It used to accept all ten fields and output precisely nothing whenever Site Type was left as &ldquo;Organisation&rdquo;, with no hint that a dropdown on a different tab was the cause. It now says so plainly and links straight to the setting.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><code>dfseo_organization_schema</code> filter &mdash; add to or override your site&rsquo;s Organization / LocalBusiness node.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.2.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.2.0</span>
            <span class="dfseo-cl-date">17 July 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">WooCommerce</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>The WooCommerce shop page finally uses its own SEO title and description.</strong> WooCommerce renders <code>/shop/</code> as a product archive rather than a page, so <code>is_singular()</code> is false there and the shop page&rsquo;s SEO meta was never read. Your title fell back to the archive label and <em>no meta description was output at all</em>, no matter what you saved &mdash; on the most commercially important page of a store. It now flows through to the <code>&lt;title&gt;</code>, meta description, og:title, og:description, Twitter card and schema.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><code>dfseo_archive_page_id</code> filter &mdash; point any other post type archive (portfolios, listings, directories) at a page whose SEO meta should drive it.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.1.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.1.0</span>
            <span class="dfseo-cl-date">11 July 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--new">Free + Pro Split</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>DadsFam SEO is now free core + Pro add-on.</strong> Everything that was free stays free &mdash; the 26-point analysis engine, SERP preview, internal link suggestions, XML sitemaps, schema, OpenGraph, breadcrumbs, robots.txt, full GEO suite (llms.txt, AI-crawler controls, Speakable) and IndexNow instant indexing. Pro features (AI tools, Google Indexing API, redirect manager, analytics, real Search Console keywords, bulk editor, local SEO, FAQ/HowTo/Video/Product/Event schema, Google News sitemap, WooCommerce schema de-duplication and one-click data import) now live in the separate <strong>DadsFam SEO Pro</strong> plugin. Install both and Pro plugs straight into this dashboard &mdash; same menus, same settings screen, one experience.</li>
                    <li><strong>Public extension API.</strong> Add-ons boot on the <code>dfseo_loaded</code> action and unlock features through the <code>dfseo_is_premium</code> filter, with dedicated hooks for admin menus, settings tabs/groups, header navigation, schema pieces, sitemap-index entries, Google indexing submission and post meta box tabs.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improve">Improved &mdash; SEO &amp; GEO optimisation pass</span>
                <ul>
                    <li><strong>AI crawler registry refreshed to the mid-2026 landscape</strong> &mdash; 18 verified crawlers, now including Anthropic's current three-bot split (<code>ClaudeBot</code> / <code>Claude-SearchBot</code> / <code>Claude-User</code>), <code>Perplexity-User</code>, <code>Meta-ExternalFetcher</code>, <code>DuckAssistBot</code> and <code>MistralAI-User</code>. Every bot is classified as <em>Training</em>, <em>AI Search</em> or <em>User Fetch</em>, with badges and guidance in the settings so you never accidentally block the retrieval bots that get you cited in AI answers. Deprecated Anthropic tokens (<code>Claude-Web</code>, <code>anthropic-ai</code>) automatically mirror ClaudeBot's rule for compatibility, and robots.txt output is now grouped by purpose with a warning that Bytespider and Perplexity-User may ignore it.</li>
                    <li><strong>Article rich-result eligibility</strong> &mdash; the Article schema now includes the publisher logo (a Google requirement), uses the full-size featured image with real width/height instead of the 'large' rendition, and declares <code>inLanguage</code>.</li>
                    <li><strong>Correct BCP-47 language codes</strong> in WebPage and Article schema (<code>en-ZA</code>, not <code>en_ZA</code>).</li>
                    <li><strong>Open Graph</strong> &mdash; WooCommerce products now emit <code>og:type=product</code>, and posts emit <code>article:publisher</code> when a Facebook page is configured.</li>
                    <li><strong>llms.txt</strong> &mdash; now sends a <code>Cache-Control</code> header (CDN/DF Cache friendly) and stamps its generation date as a freshness signal for AI agents.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improve">Improved</span>
                <ul>
                    <li><strong>Leaner, safer free install.</strong> The licence engine, premium REST endpoints and premium database tables no longer ship in the free plugin at all &mdash; less code loaded on every request and a smaller attack surface.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fix">Fixed</span>
                <ul>
                    <li><strong>Sitemaps could be empty on some setups.</strong> The noindex-exclusion query combined two contradictory clauses under an implicit AND (a post can't both lack the meta row and have one &ne; 1); the clauses now correctly OR together. A belt-and-braces PHP filter had been masking this, but the query itself is now right.</li>
                    <li><strong>llms.txt checked the wrong meta key</strong> (<code>_dfseo_robots_noindex</code> instead of <code>_dfseo_noindex</code>), so posts you'd marked noindex still appeared in the AI content map. They're now excluded as intended.</li>
                    <li><strong>Invalid RSS feeds.</strong> The plugin added an <code>&lt;atom:link rel="self"&gt;</code> that WordPress core already outputs, producing a duplicate that fails the RSS validator. The duplicate is gone.</li>
                    <li>The Instant Indexing module was loaded twice during boot.</li>
                    <li>Upgrade links pointed at a License page that doesn't exist without Pro &mdash; they now go to the DadsFam store, or to the in-dashboard License page once Pro is installed.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.0.1 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.0.1</span>
            <span class="dfseo-cl-date">5 July 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Critical Hosting Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fix">Fixed</span>
                <ul>
                    <li><strong>Site-wide fatal error on hosts without PHP's <code>mbstring</code> extension.</strong> Some shared and cPanel hosts ship PHP with <code>mbstring</code> switched off. On those servers the meta-description trimmer added in 2.0.0 called <code>mb_strrpos()</code>, which does not exist &mdash; and because it runs inside <code>&lt;head&gt;</code>, it brought the whole front end down with <em>"Call to undefined function mb_strrpos()"</em>. (WordPress core quietly provides <code>mb_strlen()</code> and <code>mb_substr()</code> but not <code>mb_strrpos()</code>, which is why only that one function tripped.) The plugin now ships its own small, UTF-8-aware multibyte compatibility layer that fills in any missing <code>mb_*</code> functions only when they are absent, so it runs safely with or without the extension. Servers that already have <code>mbstring</code> are completely unaffected and keep using the faster native functions.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v2.0.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">2.0.0</span>
            <span class="dfseo-cl-date">2 July 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Dark Mode Contained + SEO Core Overhaul</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fix">Fixed</span>
                <ul>
                    <li><strong>Dark mode no longer leaks into the rest of wp-admin.</strong> Three things combined to force dark mode onto the post editor and other plugins' panels: the theme class was added to the admin <code>&lt;body&gt;</code> on <em>every</em> screen, a CSS rule painted the core <code>#wpcontent</code> container near-black, and the JS injected full-screen aurora and spotlight layers wherever it happened to load. All three are fixed &mdash; the body class now only exists on DadsFam SEO screens, the dark backdrop lives inside the plugin's own wrapper, and the script hard-exits the moment it finds itself on someone else's page. Your dark theme looks identical on the plugin's pages; everything else in wp-admin is left completely alone.</li>
                    <li><strong>Duplicate <code>&lt;title&gt;</code> tag removed.</strong> The plugin printed its own title while WordPress printed another, so every page shipped two &mdash; a genuine ranking-signal muddle. Titles now flow through WordPress's own document-title pipeline, so there is exactly one, on every theme.</li>
                    <li><strong>Duplicate canonical link removed.</strong> WordPress core's canonical was never switched off, so posts and pages carried two canonical tags. Now exactly one.</li>
                    <li><strong>Robots meta merged into a single tag.</strong> The plugin's robots tag used to compete with the one WordPress outputs. Directives now merge through the official API, and indexable pages gain <code>max-image-preview:large</code>, <code>max-snippet:-1</code> and <code>max-video-preview:-1</code> for full rich-result eligibility in Google.</li>
                    <li><strong>Open Graph article tags</strong> were output twice per tag, once as an invalid property. Social scrapers now get one clean <code>article:tag</code> per tag.</li>
                    <li><strong>og:image dimensions corrected.</strong> The URL of one image size was paired with the dimensions of another, so Facebook and LinkedIn were told the wrong size. URL and dimensions now come from the same full-size image.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">Improved</span>
                <ul>
                    <li><strong>Paginated archives now canonical to themselves</strong> (Google's guideline) instead of pointing page 2+ back at page 1, and a static posts page gets its proper permalink as canonical.</li>
                    <li><strong>Auto meta descriptions trimmed to ~160 characters</strong> at a clean word boundary, matching what Google actually displays.</li>
                    <li><strong>Friendlier default robots.txt.</strong> No longer blocks <code>/wp-includes/</code>, <code>/wp-content/plugins/</code> or the cache folder &mdash; Google renders your pages like a browser and needs the CSS and JavaScript in those paths to judge mobile-friendliness properly.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.9.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.9.0</span>
            <span class="dfseo-cl-date">24 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">New Chart Engine</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">Rebuilt</span>
                <ul>
                    <li><strong>Brand-new traffic graph.</strong> The Analytics timeline has been rebuilt from the ground up as a pure SVG chart, completely replacing the Chart.js library that was behind every previous chart glitch. An SVG scales perfectly to whatever space it is given and works out its own height &mdash; so the graph simply cannot clip, hang, lag, or grow off the screen on mobile, ever. It keeps the smooth curve, amber gradient fill, soft glow, animated draw-in, gridlines, dates and hover tooltips, and it is lighter and faster because there is no longer an external charting library to download.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.8 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.8</span>
            <span class="dfseo-cl-date">24 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Chart Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Chart clipped at the bottom.</strong> The graph&rsquo;s scale appeared to start at 4 instead of 0, with the lower part cut off. The canvas was being positioned in a way that fought its container. It now uses the standard chart sizing approach with a clean, definite height, and the scale is locked to start at zero with a little headroom at the top &mdash; so the whole graph is always fully visible.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.7 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.7</span>
            <span class="dfseo-cl-date">23 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Chart Fix + Full QA</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Analytics chart, properly bulletproofed.</strong> The graph now lives in a container whose height the browser computes from its width (a fixed 16:7 proportion), and a ResizeObserver keeps it perfectly fitted through font loading, sidebar toggles and window resizes. It draws correctly on the first try every time &mdash; no clipping, no lag, no runaway growth on mobile.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Verified &amp; Tested</span>
                <ul>
                    <li>Full SEO + GEO quality pass: every PHP and JavaScript file lint-clean, all 15 subsystems wired, all 26 content checks present, the GEO llms.txt generator and AI-crawler controls functionally tested (allow / block / custom all correct), and every REST endpoint and head/robots hook confirmed.</li>
                    <li>Removed an unused internal file to keep the codebase lean.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.6 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.6</span>
            <span class="dfseo-cl-date">23 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Chart Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Chart clipped &amp; occasionally mis-sized.</strong> The traffic graph was being cut off at the bottom (its scale appeared to start partway up instead of at zero), and now and then it rendered at the wrong size until you refreshed. Removed the leftover height cap that was clipping it and added a self-correcting resize, so it now draws fully and correctly on the first try every time.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.5 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.5</span>
            <span class="dfseo-cl-date">23 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Mobile Chart Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Runaway chart on mobile.</strong> The Analytics traffic graph could keep growing taller and taller, stretching the whole page down endlessly on phones. The chart now keeps a fixed width-to-height proportion, so its height is always based on the available width and can never spiral out of control.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.4 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.4</span>
            <span class="dfseo-cl-date">22 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Chart Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Analytics chart hanging / re-rendering.</strong> The traffic timeline was being torn down and rebuilt from scratch every time the page loaded or auto-refreshed, which caused the lag and the messy redraw. It is now created a single time and simply has its data swapped on refresh &mdash; so it shows up instantly and stays rock-steady.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.3 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.3</span>
            <span class="dfseo-cl-date">21 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Fixes</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Invisible numbers in dark mode.</strong> The big stat values on the Analytics page (clicks, impressions, top engine, declining posts) were dark text on a dark card. They are now bright white and easy to read.</li>
                    <li><strong>Laggy traffic chart.</strong> The timeline now animates quickly on first load and updates instantly when it auto-refreshes, so it feels snappy instead of hanging.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.2 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.2</span>
            <span class="dfseo-cl-date">21 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fixed">Dark Mode Fixes</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Unreadable text in dark mode.</strong> Card and box headers had a light background, making their white titles invisible. Headers, analytics values, the 7/14/30/60/90-day buttons, and the search-engine bars now all have proper dark-mode contrast.</li>
                    <li><strong>Health gauge showed as a square.</strong> The decorative glow layers behind the ring could render as a square in some browsers. The gauge is now a clean, crisp SVG circle with a soft glowing pulse instead.</li>
                    <li><strong>Analytics chart hung on load.</strong> The traffic timeline used to half-render and only fix itself after a delay or resize. It now lives in a fixed-height container and draws instantly and correctly the first time.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.1 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.1</span>
            <span class="dfseo-cl-date">20 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">Whole-Plugin Dark</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Dark mode now covers the entire plugin.</strong> Every page &mdash; Settings, Redirects, Analytics, Bulk Editor, License, Changelog and the setup wizard &mdash; gets the full dark treatment: glassmorphism cards, dark tables, forms, tabs, callouts and code blocks.</li>
                    <li><strong>The animated aurora backdrop and cursor spotlight now follow you across every page</strong>, not just the dashboard, for a consistent premium feel throughout.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.8.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.8.0</span>
            <span class="dfseo-cl-date">20 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Dark Mode + Gauge</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Stunning dark mode.</strong> The entire plugin now has a gorgeous dark theme &mdash; deep navy radial background, glassmorphism cards, glowing accents &mdash; styled to match the DadsFam Login Security dashboard.</li>
                    <li><strong>Light / Dark / Auto toggle.</strong> A sun-moon button in the header switches themes instantly. It follows your system (light or dark) setting by default and remembers your personal choice for next time.</li>
                    <li><strong>Live SEO Health gauge.</strong> The dashboard now opens with a big animated circular gauge showing your overall SEO health from 0 to 100 &mdash; with a glowing ring that fills on load, a rotating sweep, a pulsing core, and a count-up number. Green when you are in great shape, amber when a few pages need love, red when it is time to optimise.</li>
                    <li><strong>Animated aurora backdrop &amp; cursor spotlight</strong> on the dashboard for a premium, alive feel.</li>
                    <li>Cards, tables, inputs and tabs all restyle cleanly in dark mode, and every animation respects reduced-motion.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.7.4 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.7.4</span>
            <span class="dfseo-cl-date">19 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Live Analytics</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>The Analytics page is now alive.</strong> It refreshes itself every 45 seconds &mdash; no reloading needed &mdash; with a pulsing <strong>LIVE</strong> indicator that flashes on each update.</li>
                    <li><strong>Numbers roll smoothly</strong> to their new values instead of snapping, so changes are easy to follow.</li>
                    <li><strong>A beautiful glowing chart</strong> &mdash; the traffic timeline now has a soft amber gradient fill, a glowing line, smooth curves, an animated draw-in, and a polished dark tooltip.</li>
                    <li><strong>Fluid engine bars</strong> &mdash; the &ldquo;Traffic by Search Engine&rdquo; bars now fill fluidly one after another with a moving sheen.</li>
                    <li><strong>Animated aurora backdrop</strong> behind the whole page for a premium, dynamic feel.</li>
                    <li>Auto-refresh pauses when the browser tab is hidden to save resources, and every animation respects reduced-motion.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.7.3 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.7.3</span>
            <span class="dfseo-cl-date">19 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">3D UI + Fixes</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>3D dynamic cards.</strong> Dashboard and analytics cards now tilt in 3D toward your cursor with a moving holographic glare &mdash; a proper premium, interactive feel. Automatically disabled on touch screens and for reduced-motion users.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>&ldquo;Welcome / configure your settings&rdquo; notice kept coming back.</strong> It appears on every WordPress admin screen, but the dismiss only worked on the plugin&rsquo;s own pages. It now dismisses reliably anywhere, stays gone for good, and disappears automatically once you&rsquo;ve configured the plugin or finished the setup wizard.</li>
                    <li><strong>Odd symbols in post titles.</strong> Titles with apostrophes or quotation marks were showing raw codes such as <code>&amp;#8217;</code> in the analytics tables. They now display correctly as real punctuation.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.7.2 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.7.2</span>
            <span class="dfseo-cl-date">18 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Premium UI</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>A beautiful, fully animated interface.</strong> The whole admin experience got a premium glow-up: a living animated gradient header with a sweeping light sheen and floating logo, glassmorphism dashboard cards whose numbers count up and which lift with a glossy sheen on hover, glowing gradient pill tabs (settings and SEO box), gradient-text headings and stat numbers, a sliding indicator on the SEO-box tabs, and buttons with a light-sheen sweep and glow.</li>
                    <li>Stat cards now carry colour-matched glows (green for great, red for poor) and rise in with a staggered entrance.</li>
                    <li>Every animation automatically switches off for visitors who have reduced-motion enabled in their system settings.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.7.1 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.7.1</span>
            <span class="dfseo-cl-date">18 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--improved">UI Polish</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Premium animated interface</strong> &mdash; the settings and SEO-box tabs now have smooth gradient underline indicators that grow when active, soft hover fills, and a gentle lift. Cards rise on hover, buttons have tactile micro-interactions, and the page header carries a subtle animated gold accent line. All motion respects your system’s reduced-motion preference.</li>
                    <li><strong>Easier GEO setup</strong> &mdash; the AI / GEO &ldquo;Site Summary&rdquo; field now has an <strong>Auto-fill from my site</strong> button and a clear plain-English example, so you never have to wonder what to type. Tap it, tweak it, done.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.7.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.7.0</span>
            <span class="dfseo-cl-date">18 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Major Update &mdash; GEO</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New: AI / GEO</span>
                <ul>
                    <li><strong>Generative Engine Optimization (GEO)</strong> &mdash; a whole new <strong>AI / GEO</strong> settings tab dedicated to getting your content discovered and cited by AI answer engines: ChatGPT, Google AI Overviews, Perplexity, Gemini, Claude and Bing Copilot. As more people ask AI instead of searching Google, this is the next frontier of SEO &mdash; and almost no other WordPress plugin offers it yet.</li>
                    <li><strong>llms.txt</strong> &mdash; the plugin now auto-generates and serves an AI content map at <code>/llms.txt</code> (the emerging llmstxt.org standard). Like robots.txt but for large language models, it gives AI a clean, curated markdown list of your pages and articles with descriptions, plus an optional site summary you control. Updates automatically as you publish.</li>
                    <li><strong>AI crawler controls</strong> &mdash; decide exactly which AI bots may read your site, right from robots.txt. Allow all (to become citable in AI answers), block all (keep your content out of AI), or pick per-bot. Covers 13 major crawlers including OpenAI GPTBot, ClaudeBot, Google-Extended, PerplexityBot, Applebot, Meta AI, CCBot and Bytespider.</li>
                    <li><strong>Speakable schema</strong> &mdash; marks your headline and opening paragraph as best suited to voice assistants and AI read-aloud, helping with voice search and AI summaries.</li>
                    <li><strong>3 new GEO content checks</strong> in the SEO analysis &mdash; question-style headings, presence of lists/tables, and a concise direct-answer opening. These are exactly the patterns AI engines prefer to quote.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Duplicate module load</strong> &mdash; the Instant Indexing module was being initialised twice, registering its hooks twice. Now loaded once.</li>
                    <li><strong>AI model default</strong> &mdash; the fallback model name for new installs was outdated; corrected to the current model.</li>
                    <li><strong>Smooth updates</strong> &mdash; the plugin now automatically refreshes its URL rules after an update, so new endpoints like <code>/llms.txt</code> work immediately without you having to re-save permalinks.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Verified</span>
                <ul>
                    <li>Full audit &mdash; all 51 PHP files and 3 JavaScript files pass syntax validation; the GEO crawler-directive engine was functionally tested; output escaped; uninstall cleans up all new options and caches.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.6.0 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.6.0</span>
            <span class="dfseo-cl-date">15 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Major Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Internal Link Suggestions (free)</strong> &mdash; a new <strong>Links</strong> tab in the SEO box on every post and product. Click &ldquo;Find Link Opportunities&rdquo; and DadsFam SEO scans your existing published content for related posts and pages you could link to, ranked by relevance to your focus keyword and title. It even shows which ones you&rsquo;ve already linked to. Internal linking is one of the strongest on-site ranking signals &mdash; this is the feature Link Whisper and Rank Math Pro charge for, and it&rsquo;s free here.</li>
                    <li><strong>One-click copy</strong> &mdash; copy any suggested page&rsquo;s URL and paste it straight into your content where it fits.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Performance</span>
                <ul>
                    <li><strong>Sitemap caching</strong> &mdash; sitemaps are now cached server-side and regenerated automatically only when you publish, edit, or delete content. On larger sites this means Googlebot and Bing hit a cached file instead of running a fresh database query every time, noticeably reducing server load. The time-sensitive Google News sitemap is intentionally never cached so it always stays fresh.</li>
                    <li>Smart cache invalidation &mdash; a single version flag busts every cached sitemap file at once the moment any content changes, so your sitemap is never stale.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Maintenance</span>
                <ul>
                    <li>Uninstall now fully cleans up the new sitemap-cache and Search-Console cache entries, leaving no orphaned data behind.</li>
                    <li>Full re-audit &mdash; all 50 PHP files and 3 JavaScript files pass syntax validation; output escaped; no debug code or exposed keys.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.5.1 ──────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.5.1</span>
            <span class="dfseo-cl-date">13 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Feature + Fixes</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Auto-redirect on URL change (Premium)</strong> &mdash; when you change the slug or permalink of a published post or page, DadsFam SEO now automatically creates a 301 redirect from the old URL to the new one. Visitors and Google never hit a dead 404, and the old URL&rsquo;s ranking transfers to the new one. The same feature Yoast Premium and Rank Math charge for. Toggle under Settings &rarr; Advanced.</li>
                    <li><strong>Smart redirect chain prevention</strong> &mdash; if you rename a URL more than once, older redirects are automatically repointed to the latest destination, so there are never redirect loops or chains that slow your site and confuse search engines.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>On-by-default toggles could not be switched off</strong> &mdash; settings checkboxes that default to on (redirect processing, 404 logging, analytics tracking, and more) were being deleted rather than set to off when unticked, so they silently reverted to on. They now save correctly in both directions.</li>
                    <li><strong>Modernised search-engine notification</strong> &mdash; Google permanently shut down its sitemap ping endpoint in 2023 and Bing deprecated theirs in favour of IndexNow. The plugin was still calling those dead URLs on publish. It now notifies search engines through IndexNow instead (Bing, Yandex, DuckDuckGo, Seznam, Naver in a single call), while Google continues to pick up your sitemap automatically via Search Console.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Verified</span>
                <ul>
                    <li>Full plugin audit &mdash; all 50 PHP files and 3 JavaScript files pass syntax validation, no debug code or exposed keys, output properly escaped, schema covers all major rich-result types (Article, Product, FAQ, HowTo, Video, Event, Organization, Breadcrumb, WebSite with sitelinks searchbox).</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.5.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.5.0</span>
            <span class="dfseo-cl-date">12 June 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Major Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>REAL keyword data from Google Search Console</strong> &mdash; the Analytics page now shows the actual search terms people type into Google to find your site, with clicks, impressions, CTR, and average ranking position per keyword. This is the data no plugin can get from referrers (Google removed it in 2013) &mdash; it comes straight from the official Search Console API.</li>
                    <li><strong>One credential, two features</strong> &mdash; uses the same Google service account JSON you already configure for Instant Indexing. Enable the &ldquo;Search Console API&rdquo; in Google Cloud, add the service account email as a user in Search Console, and keywords appear automatically.</li>
                    <li><strong>Position colour-coding</strong> &mdash; keywords ranking in the top 10 show green, 11&ndash;20 amber, beyond grey &mdash; spot your best opportunities at a glance.</li>
                    <li><strong>Follows the date range selector</strong> &mdash; 7/14/30/60/90 day keyword views, matching the rest of the Analytics dashboard.</li>
                    <li><strong>Smart caching</strong> &mdash; results cached for 6 hours to stay well within Google API quotas while keeping the dashboard fast.</li>
                    <li><strong>Domain-property aware</strong> &mdash; automatically tries sc-domain, www and non-www property formats so it finds your site however it was added to Search Console.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ── v1.4.5 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.4.5</span>
            <span class="dfseo-cl-date">31 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>AI Tools showing &ldquo;[object Object]&rdquo; instead of results</strong> &mdash; three AI tools (Keyword Suggestions, Content Optimisation, and Content Outline) returned structured data objects, but the display code treated each item as plain text. They now render properly with full detail.</li>
                    <li><strong>Keyword Suggestions</strong> now shows each keyword with its type (primary/long-tail/semantic), search intent, and difficulty &mdash; click any keyword to set it as your focus keyword.</li>
                    <li><strong>Content Optimisation</strong> now shows each recommendation with a colour-coded priority badge (high/medium/low), category, description, and a concrete how-to-fix tip.</li>
                    <li><strong>Content Outline</strong> now renders the full hierarchical outline (H1, intro, H2 sections, H3 subsections, key points, target keywords, conclusion, FAQs) with a one-click <strong>&ldquo;Insert outline into editor&rdquo;</strong> button that works in both the Block editor and Classic editor.</li>
                    <li><strong>More reliable AI responses</strong> &mdash; JSON extraction is now robust against any extra text the AI includes around the data, so tools no longer fail with &ldquo;Invalid response&rdquo;.</li>
                </ul>
            </div>
        </div>
    </div>
<!-- ── v1.4.3 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.4.3</span>
            <span class="dfseo-cl-date">2 Jun 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>AI API key wiped on every Save Settings</strong> — the API key field was <code>type="password"</code> with the real key in the HTML <code>value</code> attribute. Some browsers intentionally do not submit pre-filled password field values on form save. Every Save Settings wipe the key to empty. Now the field never exposes the real key in HTML (shows a safe masked placeholder like <code>sk-ant-••••••XXXXXX</code>), and an empty submission is skipped so the existing key is always preserved.</li>
                    <li><strong>Claude model string updated</strong> — <code>claude-sonnet-4-20250514</code> → <code>claude-sonnet-4-6</code> (current API model ID).</li>
                </ul>
            </div>
        </div>
<!-- ── v1.4.2 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.4.2</span>
            <span class="dfseo-cl-date">2 Jun 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>SEO score column broken on WooCommerce products list</strong> — <code>manage_posts_columns</code> fires for ALL post types including WooCommerce products. With 9 existing columns, the extra SEO column overflowed off-screen and the header was squashed into a vertical "S E O" text. Replaced the generic hook with type-specific hooks (<code>manage_post_posts_columns</code>, <code>manage_page_posts_columns</code>) and added a proper WooCommerce integration via <code>manage_product_posts_columns</code> with a compact 🏆 header and a 60px fixed width so it never overflows again.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.4.1 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.4.1</span>
            <span class="dfseo-cl-date">1 Jun 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Analytics "Traffic by Search Engine" and "Content Decay" stuck on "Loading…"</strong> — Chart.js was never enqueued as a WordPress script dependency. When the timeline had data, <code>new Chart(...)</code> threw <code>ReferenceError: Chart is not defined</code>, halting JS execution before the engine breakdown and content decay sections could render. Chart.js is now properly enqueued from CDN as a dependency. Each dashboard section is also wrapped in its own try-catch so one failure can never block the others.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.4.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.4.0</span>
            <span class="dfseo-cl-date">30 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Major Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Analytics dashboard completely rebuilt</strong> — four summary cards (Organic Clicks, Impressions, Top Search Engine, Declining Posts) each with trend arrows showing % change vs the previous period.</li>
                    <li><strong>Date range selector</strong> — 7, 14, 30, 60, 90 day views. Previously the REST endpoint supported date ranges but the UI had no way to use them.</li>
                    <li><strong>Trend comparison</strong> — every stat now shows ↑ or ↓ with a percentage compared to the same-length period before it, so you know immediately if traffic is growing or falling.</li>
                    <li><strong>Traffic by Search Engine</strong> — visual bar chart showing which engines (Google, Bing, DuckDuckGo, Yandex, Ecosia, etc.) are sending you traffic and their relative share.</li>
                    <li><strong>Content Decay detection</strong> — automatically identifies posts that received organic traffic before but have dropped &gt;30% in the current period. Prompts you to update those posts before rankings fall further.</li>
                    <li><strong>Smart empty state</strong> — instead of showing zeros, the chart now shows a clear explanation of why there&rsquo;s no data yet and what to do about it (common for new installs).</li>
                    <li><strong>Search engine source tracking</strong> — the plugin now records which search engine sent each visit so the engine breakdown chart fills in automatically over time.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>Stray <code>&lt;/div&gt;</code> immediately after the opening wrap div caused layout inconsistency on the analytics page.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.7 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.7</span>
            <span class="dfseo-cl-date">30 May 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Enhancement</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Google Search Console verification hint rewritten</strong> — the old placeholder <code>google-site-verification=...</code> was confusing. Now shows the meta tag and explicit instruction: paste only the value inside <code>content="..."</code>, nothing else.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.6 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.6</span>
            <span class="dfseo-cl-date">30 May 2026</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Instant Indexing tabs reverting to Submit URLs (confirmed fix)</strong> — v1.3.5 shipped with the same broken buttons because the fix script crashed halfway and never wrote to disk. Applied directly via <code>str_replace</code> and verified all three tab buttons carry <code>type="button"</code>.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.5 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.5</span>
            <span class="dfseo-cl-date">30 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Instant Indexing tabs reverted to Submit URLs on every click</strong> — the Configuration and History tab buttons had no <code>type="button"</code> attribute, so inside the settings form they defaulted to <code>type="submit"</code>. Every click submitted the form and reloaded the page, resetting the active tab.</li>
                    <li><strong>Tab state now persists through page reloads</strong> — active tab is saved to the URL hash (<code>#idx-config</code>, <code>#idx-history</code>). After saving settings the correct tab is restored automatically.</li>
                    <li><strong>Google API key simplified</strong> — changed from a JSON service account textarea to a plain text field matching SiteSEO. Paste your <code>AIzaSy…</code> API key directly.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.4 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.4</span>
            <span class="dfseo-cl-date">30 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Feature Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Instant Indexing completely redesigned</strong> to match the familiar 3-tab layout: <strong>Submit URLs</strong> (manual bulk submission with engine selection and Update/Remove action), <strong>Configuration</strong> (Bing key + Google service account), and <strong>History</strong> (showing Time, URL, Google Response, and Bing Response side by side — exactly like SiteSEO&rsquo;s interface).</li>
                    <li><strong>Bulk manual submission</strong> — paste up to 100 URLs (one per line), choose Google and/or Bing, choose Update or Remove, click Submit. Live results table appears immediately below.</li>
                    <li><strong>History shows both Google and Bing responses per URL</strong> — colour-coded (green = 200/202, muted = N/A, red = error).</li>
                    <li>Log now stores <code>google_response</code> and <code>bing_response</code> separately per entry so history is always accurate.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.3 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.3</span>
            <span class="dfseo-cl-date">29 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Navigation missing on premium-locked pages (Analytics, Bulk Editor)</strong> — the premium check fired before the header was rendered, so the blue nav bar was completely absent and users had no way to navigate back to Dashboard or other pages without using the browser back button. Header now renders first on all pages regardless of premium status, then the lock overlay appears below it.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.2 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.2</span>
            <span class="dfseo-cl-date">29 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>All settings tabs saved nothing, but always showed "Settings saved."</strong> — <code>handle_save()</code> checked for a nonce field named <code>dfseo_settings_nonce_dfseo_sitemap</code> but the form generates <code>dfseo_settings_nonce_sitemap</code> (no <code>dfseo_</code> prefix). The nonce check failed silently on every tab — nothing was ever written to the database — but the confirmation message still showed unconditionally. Fixed by deriving the correct nonce key from the group name.</li>
                    <li><strong>Sitemap stylesheet not applying</strong> — the XSL file was referenced via a rewrite rule (<code>/sitemap.xsl</code>) that required a permalink flush after every install. Changed to reference the file directly from the plugin URL (<code>wp-content/plugins/.../assets/sitemap.xsl</code>) which always works immediately with no flush needed.</li>
                    <li><strong>Sitemap stylesheet only applied to the sitemap index</strong> — the <code>&lt;?xml-stylesheet?&gt;</code> processing instruction was only injected into one of the four render methods. Now present in all four (index, post-type, taxonomy, and news sitemaps).</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.1 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.1</span>
            <span class="dfseo-cl-date">29 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Enhancement</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Styled sitemap browser view</strong> — added an XSLT stylesheet so <code>/sitemap.xml</code> displays as a beautiful branded page with your DadsFam SEO header, a summary table of all sitemap files (or URLs), last-modified dates, and a link to Google Search Console. Search engines still receive the raw XML — the stylesheet is purely for humans viewing the sitemap in a browser.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.3.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.3.0</span>
            <span class="dfseo-cl-date">29 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Feature Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New — Free</span>
                <ul>
                    <li><strong>Instant Indexing — IndexNow (Settings → Instant Indexing)</strong> — tells Bing, Yandex, DuckDuckGo, Seznam, and every other IndexNow-compatible engine the moment you publish, update, or remove content. No waiting for crawlers. Auto-generated verification key served at <code>/{key}.txt</code> automatically — no file uploads needed. Auto-submit on publish/update/delete (toggle). Manual one-click submit for any URL. Full submission log.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--pro">New — Premium</span>
                <ul>
                    <li><strong>Google Indexing API</strong> — submit URLs directly to Google for priority crawling. Paste your Google Cloud service account JSON key and Google is notified instantly on publish/update/delete. Uses OAuth2 JWT signing with <code>openssl</code> — no external libraries required. Step-by-step setup guide included in the settings panel.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.2.2 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.2.2</span>
            <span class="dfseo-cl-date">29 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Redirects page hung on a loading spinner</strong> — two root causes. (1) The loading overlay started visible in HTML with no <code>display:none</code>, so if anything prevented the AJAX call from running, it would stay visible forever. (2) The JS guard checked for <code>#dfseo-redirect-add-btn</code> which was never added to the HTML, so <code>loadRedirects()</code> was never called and the overlay never got hidden. Both fixed: overlay starts hidden, guard now checks for <code>#dfseo-redirects-list</code>, and the Add Redirect button has been added to the view.</li>
                    <li><strong>WordPress core sitemap not being disabled</strong> — WP 5.5+ registers its own sitemap at <code>/wp-sitemap.xml</code> which runs alongside ours, creating duplicate/conflicting sitemaps. Added <code>add_filter('wp_sitemaps_enabled', '__return_false')</code> so WordPress&rsquo;s built-in sitemap is disabled and DadsFam SEO&rsquo;s sitemap at <code>/sitemap.xml</code> is the only one active.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Analytics: broader search engine detection</strong> — the organic-visit tracker now uses domain-based detection instead of requiring <code>/search</code> in the URL path. Now correctly tracks DuckDuckGo, Ecosia, Brave, Qwant, Startpage, Ask, AOL, Sogou, Naver, Seznam, and Swisscows in addition to Google, Bing, Yahoo, Yandex, and Baidu.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.2.1 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.2.1</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>Redirects page hung on a loading spinner forever.</strong> The loading overlay was never hidden after the data loaded, and there was no error handler if the request failed. Now hides correctly and shows a clear message on success, empty, or error.</li>
                    <li><strong>License page was missing the Activate/Deactivate buttons and the last-check banner.</strong> The <code>$check_info</code> variable was used in the view but never defined, which threw an error on PHP 8 and broke the entire active-licence screen. Now defined correctly — buttons and banner are back.</li>
                    <li><strong>Premium could theoretically switch off during a server outage.</strong> If the licence server was reachable but returned a 500/503 error or a non-JSON response, the old code treated it as "licence invalid". Now any HTTP error or malformed response is treated as a temporary glitch — your active status is always preserved. Premium only ever deactivates on a genuine, clean "not valid" response, a real force-lock, or manual deactivation.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>"Re-check Now" button</strong> on the Licence page — manually re-verify your licence on demand. If the server can't be reached it tells you clearly and keeps premium active.</li>
                    <li><strong>Support card</strong> on the Licence and Changelog pages — <a href="mailto:support@dadsfam.co.za">support@dadsfam.co.za</a> for everyone. Premium customers see a ⭐ Priority badge, but free users are always welcome to reach out.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li>Changelog page redesigned with a branded hero header and clearer version cards.</li>
                    <li>WordPress.org compliance: tags trimmed to 5, and a full External Services disclosure added to the readme (licence server, Anthropic API, sitemap ping).</li>
                </ul>
            </div>
        </div>
<!-- ── v1.2.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.2.0</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Feature Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>First-Run Setup Wizard</strong> — a clean 5-step guided setup launches automatically after activation. Covers site info, social profiles, Google Search Console verification, and next steps. Fully skippable. Re-launchable any time from Dashboard → Run Setup Wizard.</li>
                    <li><strong>Getting Started checklist</strong> on the Dashboard — live progress tracker showing which setup steps are complete (homepage description, social profiles, Google Search Console, focus keyword on a post, Premium licence). Each item links directly to where you fix it.</li>
                    <li><strong>Contextual help on every settings field</strong> — every setting now has a 💡 plain-English explanation of what it does, why it matters, and what to enter. No more guessing what "noindex author archives" means.</li>
                    <li>Setup wizard link added to Dashboard Quick Actions for easy re-launch.</li>
                </ul>
            </div>
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li>General, Schema, Sitemap, Advanced, AI Tools, and Local SEO settings pages fully rewritten with friendly, plain-language descriptions on every single field.</li>
                    <li>Site Verification section now explains what each verification is for and where to get the code.</li>
                    <li>Sitemap settings now include a direct "Submit to Google →" link.</li>
                    <li>Local SEO country field now explains two-letter ISO codes with examples.</li>
                    <li>Coordinates fields explain how to get your latitude/longitude from Google Maps.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.1.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.1.0</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Feature Update</span>
        </div>
        <div class="dfseo-cl-body">

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New — Free</span>
                <ul>
                    <li><strong>RSS Feed SEO</strong> — new <code>DFSEO_RSS</code> class enhances all WordPress RSS feeds: featured image prepended to every item, canonical source attribution appended (deters content scrapers), <code>&lt;atom:link&gt;</code> self-reference in feed header, and <code>X-Robots-Tag: noindex</code> on feed URLs so Google indexes your posts — not your feeds.</li>
                    <li><strong>7 new social profile fields</strong> in Settings → Social: TikTok, Pinterest, Threads, WhatsApp Business, Mastodon, GitHub, Telegram. All automatically included in your Organisation <code>sameAs</code> schema array.</li>
                    <li><strong>Additional Profiles textarea</strong> — add any social/profile URL not listed (one per line). Each valid URL is appended to the <code>sameAs</code> schema. Covers Spotify, SoundCloud, Twitch, Substack, Goodreads, or any future platform without a plugin update.</li>
                </ul>
            </div>

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--pro">New — Premium</span>
                <ul>
                    <li><strong>SEOPress import</strong> — reads <code>_seopress_titles_title</code>, <code>_seopress_titles_desc</code>, <code>_seopress_analysis_target_kw</code>, <code>_seopress_robots_index</code>, and <code>_seopress_robots_canonical_url</code> meta keys.</li>
                    <li><strong>The SEO Framework import</strong> — reads <code>_genesis_title</code>, <code>_genesis_description</code>, <code>_genesis_noindex</code>, <code>_genesis_nofollow</code>, and <code>_genesis_canonical_uri</code> meta keys (autodescription plugin).</li>
                    <li><strong>Slim SEO import</strong> — reads the <code>slim_seo</code> JSON meta key and extracts title, description, canonical, and noindex values.</li>
                    <li><strong>SiteSEO import (Softaculous)</strong> — reads <code>_siteseo_titles_title</code>, <code>_siteseo_titles_desc</code>, <code>_siteseo_titles_canonical</code>, <code>_siteseo_robots_index</code>, and <code>_siteseo_robots_follow</code> meta keys. Note appended in Import settings if meta keys differ on your install.</li>
                    <li>Import page redesigned with plugin detection badges and per-source progress indicators.</li>
                </ul>
            </div>

        </div>
<!-- ── v1.0.6 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.6</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Enhancement</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li><strong>Last verified / Next check</strong> now shown on the Licence page — displays the exact date &amp; time plus a human-readable &ldquo;X minutes ago&rdquo; / &ldquo;in X minutes&rdquo; so you can always see when the licence was last confirmed and when the next hourly background check is due.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.0.5 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.5</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li><strong>License page showed wrong key and "Free Version" even when PRO was active.</strong> The shared header partial used $key and $is_active as loop variable names, which overwrote the same-named variables set by license.php. $key ended up as <code>changelog</code> (last nav item) and $is_active ended up as <code>false</code>. All header-internal variables now prefixed $_h_ and unset after use.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.0.4 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.4</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">UI Update</span>
        </div>
        <div class="dfseo-cl-body">
            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--improved">Improved</span>
                <ul>
                    <li><strong>Full admin UI redesign</strong> — replaced the plain WordPress-style page header with a full-width dark-blue branded header bar matching the DadsFam design system used across all DadsFam plugins.</li>
                    <li><strong>Horizontal tab navigation</strong> in the header bar (Dashboard, Settings, Redirects, Analytics, Bulk Editor, License, Changelog). Active tab highlighted with amber underline.</li>
                    <li><strong>PRO / Free indicator badge</strong> — top right of every page. Shows ⭐ PRO (amber) when licensed, or a "Free — Upgrade ↗" chip when not, linking directly to the License page.</li>
                    <li><strong>Version chip</strong> — plugin version always visible top right, monospace, subtle glass style.</li>
                    <li>Locked premium tabs show a 🔒 icon and reduced opacity so it's clear they require a licence.</li>
                </ul>
            </div>
        </div>
<!-- ── v1.0.3 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.3</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>
                        <strong>License recheck was running daily instead of hourly.</strong>
                        The DF License Manager guarantees Force Lock takes effect
                        <em>"within 1 hour"</em> even if the initial ping to the client site fails
                        (e.g. the site was offline or behind a firewall at that moment). The
                        license verify cron was scheduled <code>daily</code>, meaning a
                        suspended key could remain active for up to 24 hours when force lock
                        couldn't reach the site. Moved to its own <code>dfseo_license_cron</code>
                        event on an <code>hourly</code> schedule. Analytics prune and 404 log
                        cleanup remain on the daily cron — they don't need to run frequently.
                    </li>
                </ul>
            </div>

        </div>
<!-- ── v1.0.2 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.2</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>
                        <strong>Licensing — premium features never activated.</strong>
                        <code>is_active()</code> was checking for <code>status === 'active'</code>
                        but the DF License Manager server returns <code>valid: true</code>.
                        All premium gates were permanently locked regardless of having a valid key.
                        Now correctly reads <code>valid === true</code> from the server response.
                    </li>
                    <li>
                        <strong>Lock token not stored.</strong> The verify response includes a
                        <code>lock_token</code> used by the Force Lock feature in DF License Manager.
                        It was being discarded; now stored in <code>dfseo_license_lock_token</code>.
                        Without this, the Force Lock button in DF License Manager had no effect on
                        this plugin.
                    </li>
                    <li>
                        <strong>License info page showed wrong fields.</strong> The admin licence
                        page was trying to display <code>site_url</code> from the server response —
                        a field that doesn't exist. Now correctly shows <code>product</code>,
                        <code>expires</code>, and the masked key.
                    </li>
                    <li>
                        Deactivation now also clears <code>dfseo_license_lock_token</code>.
                        Uninstall routine updated to delete it too.
                    </li>
                </ul>
            </div>

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li>
                        <strong>Force-lock REST endpoint</strong> registered at
                        <code>POST /wp-json/dflm/v1/force-lock</code>. When dadsfam.co.za
                        suspends a licence via the DF License Manager "⚡ Force Lock" button,
                        it now pings this endpoint and premium access is revoked instantly
                        rather than waiting up to 12 hours for the transient to expire.
                        The endpoint verifies the incoming key matches the stored key before
                        clearing the cache.
                    </li>
                </ul>
            </div>

        </div>
<!-- ── v1.0.1 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.1</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--fix">Bug Fix</span>
        </div>
        <div class="dfseo-cl-body">

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--fixed">Fixed</span>
                <ul>
                    <li>
                        <strong>Critical — Plugin would not activate on PHP 7.4 / 8.0.</strong>
                        The <code>paginate()</code> method in <code>class-dfseo-db.php</code> used
                        <code>...$spread, $extra1, $extra2</code> syntax (positional args after spread)
                        which is only valid from PHP 8.1 onwards. Changed to
                        <code>array_merge( $where_vals, [ $per_page, $offset ] )</code>
                        so the plugin activates cleanly on all supported PHP versions (7.4+).
                    </li>
                </ul>
            </div>

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New</span>
                <ul>
                    <li>
                        <strong>Changelog admin page</strong> — <em>DadsFam SEO → Changelog</em> now shows
                        the full version history so site admins can see exactly what changed and when.
                    </li>
                    <li>
                        Separate class files introduced for <code>DFSEO_Local_Seo</code>,
                        <code>DFSEO_Bulk_Edit</code>, <code>DFSEO_Import</code>,
                        <code>DFSEO_Woocommerce</code>, and <code>DFSEO_Ajax</code>.
                        Previously all five were bundled inside a single
                        <code>class-dfseo-misc.php</code>; splitting them out makes each class
                        individually autoloadable and easier to maintain.
                    </li>
                </ul>
            </div>

        </div>
<!-- ── v1.0.0 ──────────────────────────────────────────────────────────── -->
    <div class="dfseo-cl-version">
        <div class="dfseo-cl-header">
            <span class="dfseo-cl-num">1.0.0</span>
            <span class="dfseo-cl-date">28 May 2025</span>
            <span class="dfseo-cl-tag dfseo-cl-tag--feature">Initial Release</span>
        </div>
        <div class="dfseo-cl-body">

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--new">New — Core (Free)</span>
                <ul>
                    <li><strong>23-point SEO analysis engine</strong> — weighted checks (total ≈ 100 pts) covering keyword placement in title, meta description, URL, intro paragraph, H1, subheadings and image alt text; keyword density; content length; heading structure; internal &amp; external links; image alt coverage; readability metrics (Flesch-Kincaid, sentence length, paragraph length, transition words, passive voice).</li>
                    <li><strong>SEO score (0–100)</strong> stored per post as <code>_dfseo_score</code>, recalculated automatically on every save. Colour-coded: green ≥ 80 / amber 50–79 / red &lt; 50.</li>
                    <li><strong>Tabbed meta box</strong> below the post editor — General, Readability, Social, Advanced tabs (+ Schema and AI Tools for Premium). Includes real-time SERP preview (desktop &amp; mobile toggle) with live character counters and progress bars for title (50–60 chars) and meta description (120–160 chars).</li>
                    <li><strong>XML Sitemap</strong> — sitemap index at <code>/sitemap.xml</code> with per-type sub-sitemaps for all public post types and taxonomies; image sitemap included. Auto-pings Google and Bing on publish.</li>
                    <li><strong>JSON-LD structured data</strong> — WebSite + SearchAction (homepage), Organisation, WebPage, Article / BlogPosting, BreadcrumbList. Schema type selectable per post (WebPage, Article, BlogPosting, NewsArticle, FAQPage, ContactPage, AboutPage, etc.).</li>
                    <li><strong>OpenGraph + Twitter Card</strong> meta tags — per-post OG image picker in the meta box, falls back to featured image then to a global default image set in Settings.</li>
                    <li><strong>Canonical URLs</strong> — auto-generated from permalink; per-post override field in Advanced tab.</li>
                    <li><strong>Robots directives</strong> — per-post noindex, nofollow, noarchive, nosnippet checkboxes; global noindex controls for date archives, author archives, tag archives, and paginated pages.</li>
                    <li><strong>Virtual robots.txt</strong> — DadsFam SEO takes over <code>/robots.txt</code> output; includes sitemap URL automatically; custom rules field in Advanced settings.</li>
                    <li><strong>Breadcrumbs</strong> — schema-enhanced HTML breadcrumb trail via <code>[dfseo_breadcrumbs]</code> shortcode. Separator and Home label configurable in settings.</li>
                    <li><strong>Image SEO</strong> — injects focus keyword as alt text for any image in content that is missing one; auto-populates alt text from filename on media upload.</li>
                    <li><strong>Site verification</strong> — meta tag support for Google Search Console, Bing Webmaster Tools, Yandex, Pinterest, and Norton Safe Web.</li>
                    <li><strong>SEO score column</strong> — sortable column added to all public post-type list screens showing the score badge at a glance.</li>
                    <li><strong>Admin dashboard page</strong> — site-wide SEO health overview with score distribution cards (Great / OK / Poor / No keyword), top 10 posts needing attention, quick-action links, HTTPS and robots.txt health indicators.</li>
                    <li><strong>WordPress dashboard widget</strong> — compact SEO health summary on the WP home screen.</li>
                    <li><strong>Tabbed settings</strong> — General, Social, Sitemap, Schema, Advanced, AI Tools, Local SEO, Import tabs. All settings registered via WordPress Settings API.</li>
                    <li><strong>Custom database tables</strong> on activation: <code>dfseo_redirects</code>, <code>dfseo_404_log</code>, <code>dfseo_keyword_rankings</code>, <code>dfseo_analytics</code>.</li>
                    <li>Clean <strong>uninstall</strong> — drops all custom tables, deletes all plugin options and scheduled events when deleted from wp-admin.</li>
                </ul>
            </div>

            <div class="dfseo-cl-group">
                <span class="dfseo-cl-label dfseo-cl-label--pro">New — Premium</span>
                <ul>
                    <li><strong>AI Meta Generator</strong> — one-click SEO title &amp; meta description generation using the Anthropic Claude API (model: claude-sonnet-4). API key stored server-side, never exposed to the browser.</li>
                    <li><strong>AI Keyword Suggestions</strong> — generates 10+ relevant keyword ideas including long-tail and semantic variations for the current post.</li>
                    <li><strong>AI Content Optimisation</strong> — returns specific, actionable recommendations to improve the post's SEO score.</li>
                    <li><strong>AI Title Variants</strong> — generates 5 alternative SEO title ideas optimised for click-through rate.</li>
                    <li><strong>AI Content Outline</strong> — produces a full SEO-optimised content outline with headings and key talking points.</li>
                    <li><strong>AI FAQ Generator</strong> — generates FAQ schema entries from post content; one-click adds them to the FAQ schema tab.</li>
                    <li><strong>Redirect Manager</strong> — full CRUD UI for 301, 302, 307, and 410 redirects with hit-count tracking and regex support. Redirects processed server-side on <code>template_redirect</code>.</li>
                    <li><strong>404 Log</strong> — captures every 404 with URL, referrer, user agent, IP hash, hit count, and last-seen timestamp. Includes "Create Redirect" shortcut directly from the log.</li>
                    <li><strong>Analytics Dashboard</strong> — tracks organic visits (identified by HTTP referrer from Google, Bing, Yahoo, DuckDuckGo, Yandex, Baidu) per post per day. Canvas line chart with 7 / 14 / 30 / 90 day range selector; top-10 posts by clicks. Configurable data retention (30–365 days).</li>
                    <li><strong>Bulk SEO Editor</strong> — filterable table of all published posts with inline-editable focus keyword, SEO title, and meta description. Filter by: no keyword, no meta description, poor score (&lt;50). Saves all changes in a single batch REST call and re-scores every updated post.</li>
                    <li><strong>FAQ Schema</strong> — add unlimited Q&amp;A pairs per post; outputs <code>FAQPage</code> JSON-LD for Google rich results.</li>
                    <li><strong>Local SEO</strong> — full <code>LocalBusiness</code> JSON-LD schema with address, phone, email, geo-coordinates, and 12 business type options.</li>
                    <li><strong>Data Import</strong> — one-click batch import of focus keywords, SEO titles, meta descriptions, and noindex flags from <strong>Yoast SEO</strong>, <strong>Rank Math</strong>, and <strong>All in One SEO</strong>. Runs in 50-post batches with live progress indicator.</li>
                    <li><strong>WooCommerce integration</strong> — removes WooCommerce's own structured data output to prevent duplication; DadsFam SEO schema takes over for product pages.</li>
                    <li><strong>Google News Sitemap</strong> — generates <code>/sitemap-news.xml</code> for Google News submission.</li>
                    <li><strong>DF License Manager integration</strong> — licence key activation/deactivation via <code>dadsfam.co.za/wp-json/dfem-licenses/v1/verify</code>. 12-hour transient cache; daily background re-verify via WP-Cron. All premium features gated behind <code>dfseo_is_premium()</code>.</li>
                </ul>
            </div>

        </div>

</div>
