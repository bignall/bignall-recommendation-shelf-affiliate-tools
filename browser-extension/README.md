# Recommendation Shelf – browser extension

Take a product's title, description and images from any web page and add it to your Recommendation Shelf site as an item, with your affiliate link or one of your cloaked links. Needs Recommendation Shelf Affiliate Tools 0.7.0 or newer on the site.

## Install

1. Unzip `bignall-rs-extension-<version>.zip`.
2. In Chrome (or Edge, Brave, any Chromium browser), open `chrome://extensions`, turn on **Developer mode**, click **Load unpacked** and choose the unzipped folder.
3. Pin the extension to the toolbar.

## Connect it to WordPress

1. In WordPress, go to **Users → Profile → Application Passwords**, enter a name such as "Recommendation Shelf extension" and click **Add New Application Password**. Copy the password it shows. Application Passwords need an HTTPS site.
2. Open the extension's **Settings** (right-click the icon → Options) and enter your site address, WordPress user name and the Application Password.
3. Click **Save & test connection** and allow access to your site when Chrome asks.

If your web host checks visitors for robots (SiteGround sometimes does), the extension may ask you to open your site in a tab first. It then uses the pass your browser was given. This needs Affiliate Tools 0.10.0 or newer if you're logged in to WordPress in the same browser.

The password is stored only in this browser. You can revoke it any time from your WordPress profile.

## Use it

1. Open the product's page and click the extension's button. A side panel opens and stays open while you work on the page.
2. Click **Read this page**. It fills in the title, short description and the page's address as the store link, picks the store from the link, and lists the page's images. It reads the shop's product data, social sharing tags and large images on the page.
3. Use **Pick** next to a field, then click text on the page to use it (select part of the text first to use just that). **Pick** on Full description adds to what's there. Write what you think of the product under **Your review**: a few rough notes are fine, and **Write with AI** on the item's edit screen can build on them later. (The review box shows when your site has Affiliate Tools 0.14.0 or newer.) **Pick an image on the page** adds any image you click, from this page or another one. You can also paste an image address.
4. For the link, paste your affiliate link, or choose **Use a cloaked link** and pick one of your Bignall Offer Links links. Click **Add link** to add another store's link; a link filled in when you save is added too.
5. Tick categories (or type new ones), tick the images to use and their image roles. Roles an image doesn't fit can't be ticked. The first image you use becomes the featured image unless you choose another.
6. Click **Add as a draft** (or **Add and publish**, if Recommendation Shelf → Affiliate Tools → Imported items is set to publish). Your site copies the images into its Media Library.

## Update an item you already have

1. Choose **Update an item** at the top of the panel and search for the item.
2. Its title, descriptions, review, store links, categories and images load into the panel. **Undo changes** puts them back as they are on your site.
3. Change what you need. **Read this page** and **Pick** add to the item: fields that already have text are kept, and the page's images are offered unticked. Add a link for another store, remove a store, tick or untick images (unticking takes the image off the item; it stays in your Media Library), and change image roles.
4. Click **Save changes**. The item keeps its status (draft or published).

If an item's full description or review has formatting (links, lists or headings), the panel says so. Leave it as it is to keep the formatting: it's only saved when you change it.

Amazon images are flagged: Amazon's rules don't allow copying its product images. Following each affiliate program's rules is up to you.

## Permissions

- **The page you're on:** read when you click Read this page or Pick. Chrome allows this on the tab where you clicked the extension's button. On other pages it asks once for permission to read the sites you use it on.
- **Your WordPress site:** requested when you save Settings.
- **storage:** your settings, and the item you're working on until you add it.
- **side panel:** to stay open beside the page.

## Development

`bin/build-extension-zip.sh` builds the zip; the release workflow attaches it to each GitHub release.
