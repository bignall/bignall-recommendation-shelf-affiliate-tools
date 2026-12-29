=== Bignall Recommendation Shelf Affiliate Tools ===
Contributors: bignall
Tags: affiliate, warriorplus, jvzoo, ai writing, bignall-recommendation-shelf
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.15.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free add-on for Recommendation Shelf: write items with AI, import WarriorPlus and JVZoo offers, cloak links and count clicks.

== Description ==

Formerly Where to Buy Affiliate Tools (and before that Where to Buy Pro). Free, with every feature included. Needs [Recommendation Shelf](https://rbcreativesolutions.net/bignall-recommendation-shelf/) 0.16.1 or newer and [Bignall Offer Links](https://rbcreativesolutions.net/bignall-offer-links/) 0.7.0, both free. If it saves you time, you can support its development: https://rbcreativesolutions.net/support/?plugin=bignall-recommendation-shelf-affiliate-tools

* **Write with AI**: a tab in the item editor that writes the short description, full description, social posts and review with Claude: tick the ones you want. For the descriptions and posts it reads the pages at the item's links, and uses what the fields already say unless you untick that. It writes in its own words, without prices or ratings, and can suggest the product image from a non-Amazon sales page. A "Product page for AI" field covers links that go through a bot check (WarriorPlus). The button only fills the form, and one click puts back what you had. A bulk action in the Items list writes the descriptions and posts of several items in the background and marks them "Needs review". Needs your own Anthropic API key (Recommendation Shelf → AI Writing, or the WTBP_ANTHROPIC_API_KEY constant).
* **Reviews that stay yours**: a review builds on the thoughts you've written in the Review tab. The only pages read for it are the other reviews you've linked to, and they're never passed off as your experience. Needs Recommendation Shelf 0.18.0.
* **Import Offers** (Recommendation Shelf → Import Offers): tick your approved WarriorPlus offers, or paste JVZoo links, and get one Recommendation Shelf item per offer. Each item uses the offer's cloaked /go/ link, so clicks are counted and the buy button hides itself if you're paused or banned, or the offer ends. Importing the same offer again finds the item you already have. WarriorPlus and JVZoo are added to your link sources the first time they're needed.
* **Cloak this link**: tick it under any pasted link in the item editor and saving makes a cloaked link for it (or reuses one you already have). Not offered for Amazon unless you switch it on under Recommendation Shelf → Affiliate Tools, because Amazon's rules require that people can tell a link goes to Amazon.
* **Clicks**: each cloaked link in the item editor shows its clicks this week, in 30 days and in all, and the items list has a "Clicks (30 days)" column. Counts come from Bignall Offer Links' click log, using the item as the sub-ID, so a link shared by several items is counted per item.
* **Weekly link check**: an email listing buttons that are hidden on published items, and why. Nothing is sent in weeks with no problems. Choose the address, or send it now, under Recommendation Shelf → Affiliate Tools.
* **Image roles**: give an item any number of images in its Images tab, drag them into order, and tick what each one is for: Featured image, or roles you add under Recommendation Shelf → Affiliate Tools, such as Banner or Icon. A role can require a size, exactly or at least. One image can have several roles, and a role several images. Other tools can read them from the REST API (wtbp_images).
* **Browser extension**: add an item from any product page. It reads the title, description and images, lets you pick text and images by clicking them, and sends them with your affiliate links (or your cloaked links), categories and image roles. You can write your review there too. It can also update an item you already have. Your site copies the images into its Media Library. Connects with an Application Password.

Items and links made with Affiliate Tools are ordinary Recommendation Shelf items and Bignall Offer Links links, so they keep working if you remove it.

== Installation ==

1. Install and activate Recommendation Shelf and Bignall Offer Links.
2. Install this plugin from Plugins → Add New, or upload the zip, and activate it.
3. For Write with AI, add your Anthropic API key under Recommendation Shelf → AI Writing.
4. For WarriorPlus offers, add your WarriorPlus API key under Offer Links → Settings, then use Recommendation Shelf → Import Offers.

== Frequently Asked Questions ==

= Is it really free? =

Yes. Every feature works on every site, with no licence or account.

= What does Write with AI cost? =

The plugin is free. Writing uses your own Anthropic API key, and Anthropic bills you for what you use. Claude reads the linked pages before it writes, so each use may cost several cents or more. Nothing is sent until you add a key.

= I used Where to Buy Affiliate Tools or Where to Buy Pro. What do I do? =

Install Recommendation Shelf and Recommendation Shelf Affiliate Tools. They turn off the old plugins and keep your settings, items and links. Then delete the old plugins.

== External services ==

Write with AI sends an item's title, short and full descriptions, categories and store links to Anthropic's API (https://api.anthropic.com) when you click "Write with AI" or use the bulk action. For a review, it sends the item's title and descriptions, what's in the review field, and your links to other reviews with their notes. Claude may read those store and review pages with Anthropic's web fetch tool. Nothing is sent until you add an API key. Anthropic's terms: https://www.anthropic.com/legal/commercial-terms and privacy policy: https://www.anthropic.com/legal/privacy.

Before writing, your site follows each store link's redirects (HEAD requests to the store or network, such as warriorplus.com or jvzoo.com) to find the product page the link ends on. Nothing but the request itself is sent.

If you choose to register (free, optional, from the box on the plugin's screens), it sends your name, email address, site address, plugin version, WordPress version and language to RB Creative Solutions at rbcreativesolutions.net, and only when you submit the form. You confirm your address by email first. Registering means occasional emails about plugin updates; regular tips and news need their own tick box. Every email has an unsubscribe link. One registration covers all RB Creative Solutions plugins. Privacy policy: https://rbcreativesolutions.net/privacy-policy/

== Development ==

    composer install          # also prefixes WP Foundation into vendor-prefixed/ with Strauss
    composer test
    bin/build-zip.sh          # release zip in dist/

Releases: bump "Version:" in bignall-recommendation-shelf-affiliate-tools.php and "Stable tag:" here, add release-notes/vX.Y.Z.md, commit, push a tag vX.Y.Z. The Release workflow builds the zip and publishes a GitHub release.

== Upgrade Notice ==

= 0.7.0 =
The browser extension can now update items you already have. Update the plugin before the extension (0.2.0).

= 0.6.0 =
Adds the Recommendation Shelf browser extension: add items from any product page.

= 0.5.0 =
Items can have any number of images, each with roles such as Banner or Icon.

= 0.4.1 =
Tidier code for the WordPress.org review. Nothing changes in how it works.

= 0.4.0 =
Renamed from Where to Buy Pro. Install this, then deactivate and delete Where to Buy Pro. Settings are kept.

== Changelog ==

= 0.15.1 =
* Import Offers: Bignall Offer Links 0.7.1 no longer looks up JVZoo product names, so add a name when you paste a JVZoo link. For a link you already have, the new item uses the link's name.

= 0.15.0 =
* Write with AI has its own tab in the item editor, next to Links, Description, Review, Social posts and Images. When it's done, the tabs it filled in are marked with a dot.

= 0.14.1 =
* Write with AI uses headings in most reviews and longer full descriptions, and a short list where it helps in a review.
* The browser extension (0.4.0) has a "Your review" box below the descriptions, for new items and for ones you already have.

= 0.13.0 =
* Write with AI is now above the item editor's tabs, with a Review option next to Short description, Full description and Social posts. The separate button in the Review tab is gone.
* For descriptions and social posts, Claude always reads the pages at the item's links first (up to five), instead of only when the item said too little.
* A review builds on what's in the review field, and reads only the links under Other reviews.
* Longer drafts: at least 3 or 4 paragraphs for a full description and 4 or 5 for a review, when there's enough to say.
* New "Use what's there as source" option for descriptions and social posts. It uses what's in the fields now, saved or not.
* "Put back what I had" works for every field, not just the review.
* Only what you tick is written, and fields that would be kept aren't written at all, so you don't pay for them. Pointing at the button shows a note about the cost.

= 0.12.0 =
* The Affiliate Tools page has two tabs, Settings and Image roles, like the rest of Recommendation Shelf. Saving brings you back to the same tab.
* The image roles table fits narrow screens.

= 0.11.1 =
* Import Offers lists your WarriorPlus offers 25 at a time, with a search by offer or vendor. Offers you tick stay ticked as you move between pages, and a count shows how many are selected. After creating items you come back to the same page of the list.
* Import Offers has the same tabs as the rest of Recommendation Shelf, and switching between WarriorPlus and JVZoo no longer reloads the page.
* Import Offers opens faster when you have a lot of offers.

= 0.10.1 =
* Works with hiding a link on one item (Recommendation Shelf 0.19.0): the weekly broken-link email skips hidden links, and updating an item with the browser extension keeps them hidden.
* Fixed: updating an item with the browser extension dropped the pasted link kept behind a cloaked one.

= 0.10.0 =
* Write with AI in the Review tab (needs Recommendation Shelf 0.18.0). Put your own thoughts in the review first: AI builds the review on them, and uses the other reviews you've linked to only as background. It reads up to five of them. It only fills the field, and one click puts back what you had.
* Write with AI no longer says it read the store page when the page couldn't be opened.
* Fixed: the browser extension (0.3.3) couldn't connect while SiteGround was checking visitors for robots, and wrongly said to check the site address. It now uses the pass your browser gets from that check, and tells you what to do if there isn't one yet.

= 0.9.3 =
* The item editor's Images box is now a tab, beside Links, Description, Review and Social posts. The tab shows how many images the item has, and a dot when there are unsaved changes to them.
* The Primary image role is now called Featured image, as WordPress calls it. Your images and the role's size setting stay as they are.

= 0.9.2 =
* "Longer notes" is now "Full description", as in Recommendation Shelf 0.17.4, in Write with AI and the browser extension (0.3.2).

= 0.9.1 =
* Fixed: when Recommendation Shelf or Bignall Offer Links was missing or too old, sites that show debug messages printed a notice on every page, which stopped cloaked links from redirecting.

= 0.9.0 =
* Needs Bignall Offer Links 0.7.0 or newer, the new name of Offer Link Cloaker, and Recommendation Shelf 0.16.1 or newer. Update Recommendation Shelf first, then install Bignall Offer Links, then update this add-on. Your items, links and click counts stay as they are.

= 0.8.0 =
* Now Recommendation Shelf Affiliate Tools, for Recommendation Shelf (formerly Where to Buy) 0.15.0. Installing it turns off Where to Buy Affiliate Tools and keeps all its settings.
* Write with AI sits in the item editor's Social posts tab.
* The item data it saves (when AI last wrote, and the product page for AI) moves to its own wtbp_ names on update.
* The AI filters are now `bignall_rs_affiliate_tools_ai_base_url` and `bignall_rs_affiliate_tools_ai_timeout`; the old names still work.
* Built on WP Foundation 0.1.11.

= 0.7.0 =
* The browser extension (0.2.0) can update an item you already have: change its text, add or remove store links, add, remove or re-role images, and change categories.
* New items from the extension can have several store links.
* New REST routes: GET wtbp/v1/extractor/items (search), GET and POST wtbp/v1/extractor/items/<id>.

= 0.6.0 =
* New Where to Buy browser extension (Chrome, Edge, Brave): read a product page, pick text and images by clicking them, choose your affiliate link or a cloaked link, categories and image roles, and add it to your site as an item. The extension zip comes with each release.
* New REST routes for the extension under wtbp/v1/extractor (setup, links, items), using an Application Password.

= 0.5.0 =
* Image roles: give an item any number of images in its new Images box, drag them into order, and tick the roles each one is for. Primary is the featured image.
* Set up roles under Where to Buy → Affiliate Tools → Image roles. A role can require an image size, exactly or at least; images that don't fit can't be given it.
* One image can have several roles, and a role can have several images.
* The REST API shows an item's images and their roles in a new wtbp_images field.

= 0.4.1 =
* Tidier code for the WordPress.org review: the import form cleans its choices before using them, and the click counts query names its table the way WordPress recommends.
* Translations are left to WordPress to load, as it does for plugins on WordPress.org.

= 0.4.0 =
* New name: Where to Buy Affiliate Tools (formerly Where to Buy Pro), getting ready for WordPress.org. The plugin folder is now where-to-buy-affiliate-tools, and its settings page is Where to Buy → Affiliate Tools.
* Moving from Where to Buy Pro: install this version, then deactivate and delete Where to Buy Pro. Your settings are kept. If both are installed, a notice says so.
* For developers: the filters are now `where_to_buy_affiliate_tools_ai_base_url` and `where_to_buy_affiliate_tools_ai_timeout`. The `wtbp_` names still work, with a deprecation notice when debugging is on.

= 0.3.2 =
* Works with Offer Link Cloaker, the new name for Affiliate Link Cloaker, from either its new folder or the old one.

= 0.3.1 =
* Much smaller: Write with AI now calls Anthropic's Messages API through WordPress's own HTTP functions. The Anthropic PHP SDK and its libraries are gone, and the zip drops from 6.3 MB to about 160 KB.

= 0.3.0 =
* Free: no licence needed, every feature works on every site. Freemius is removed.
* A support box on Import Offers and Pro Settings, with optional free registration shared with Where to Buy.
* Uses Where to Buy's new hook names (where_to_buy_*). Needs Where to Buy 0.14.0 or newer.
* Built on WP Foundation 0.1.10.

= 0.2.1 =
* Write with AI ignores store bot-check pages (eBay sends automated visits to one) and no longer suggests replacing links because of them.

= 0.2.0 =
* Write with AI: writes an item's short description, longer notes and social posts with Claude, from the item's own text or its store page. Button in the Social posts box, bulk action in the Items list, Where to Buy → AI Writing settings (API key, model, effort, voice). Uses the official Anthropic PHP SDK, bundled and prefixed, with requests going through WordPress.
* Takes over the settings and API key from the Write with AI preview in Where to Buy 0.12.0.
* Needs Where to Buy 0.12.0 (Social posts). Built on WP Foundation 0.1.6.

= 0.1.1 =
* Buy a licence and Freemius's buy and renew links now open the product page, so buyers see the same prices, refund terms and support wording as on the website. Freemius's built-in pricing screen is turned off.

= 0.1.0 =
* First version: Import Offers (WarriorPlus, JVZoo), Cloak this link, click counts, weekly link check.
