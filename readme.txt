=== Komplian ===
Contributors: komplian
Tags: ai chat, booking, forms, ai writing, seo
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your site to Komplian: the AI chat, your forms and booking calendars as blocks, and Kai's articles published with their SEO title.

== Description ==

[Komplian](https://komplian.com) is the AI-native business operating system for small and medium businesses: one record per customer, shared by the inbox, contacts, calendar, forms, flows and the AI agent that answers on your channels.

This plugin brings Komplian to your WordPress site with one click.

* **Connect in one click.** Press «Connect with Komplian», sign in to Komplian and choose your workspace. No keys to copy.
* **AI chat and website button.** Show your Komplian chat, or the website button with the options you chose in Komplian (chat, calendar, form, WhatsApp…), on every page.
* **Forms and booking calendars.** Add the «Komplian form» and «Komplian calendar» blocks, or the `[komplian_form]` and `[komplian_calendar]` shortcodes (Elementor's Shortcode widget, or any other page builder), in the page or behind a button that opens them over it.
* **Your blog, written with Kai.** The articles you approve in Komplian are published here, now, at their planned time or as drafts, with their cover and alternative text. With Yoast SEO or Rank Math active, each article also gets its SEO title and meta description.

You need a Komplian account. The plugin is free; Komplian has a 14-day free trial and paid plans.

= How Komplian publishes on your blog =

The plugin creates a user called «Komplian» with the Author role (or Editor, if you choose so). It is never an administrator. It cannot log in with a password: Komplian uses it only through an application password the plugin makes for it, and Komplian only creates its own posts and edits those posts again. You can revoke the application password at any time in the user's profile, or press «Disconnect» in Settings → Komplian.

== External services ==

This plugin connects your site to Komplian, a service run by Komplian. It does nothing until an administrator presses «Connect with Komplian».

* **api.komplian.com** (Komplian's API).
  * When you connect: the address and name of your site, the plugin's, WordPress's and the SEO plugin's versions, a single-use code, and the user name and application password of the «Komplian» user, sent once over HTTPS so Komplian can publish the articles you approve.
  * Once a day while connected, and when you open Settings → Komplian: the same versions, to read which forms, booking calendars and chat your workspace offers this site.
  * When you disconnect or uninstall: a request to forget this site.
  * On your public pages, only if you turned on the chat: the browser of each visitor loads `https://api.komplian.com/widget.js`, which talks to Komplian when the visitor opens the chat.
* **app.komplian.com** (Komplian's app).
  * When you connect, your browser opens it so you can sign in and choose a workspace.
  * On public pages that contain a Komplian form or calendar block or shortcode, each visitor's browser loads `form-embed.js` or `calendar-embed.js` and the form or calendar page from it. Elementor's editor loads both while you edit, so you see them in place.

Komplian's [terms of service](https://komplian.com/terms) and [privacy policy](https://komplian.com/privacy).

== Installation ==

1. Install and activate the plugin.
2. Go to Settings → Komplian and press «Connect with Komplian».
3. Sign in to Komplian, choose the workspace and press «Connect».
4. Back in WordPress, turn on the chat if you want it on every page, and add the blocks where you want your forms and calendars.

== Frequently Asked Questions ==

= Do I need a Komplian account? =

Yes. You can start a free trial at komplian.com.

= Why does Komplian not publish on my blog? =

Settings → Komplian says why. Usually application passwords are turned off: a security plugin or your host turned them off, or your site is not on https. The chat, the forms and the calendars work anyway.

= I use Rank Math and my pages show no SEO title =

Rank Math shows nothing until you finish its setup wizard (connect a Rank Math account or skip that step). The title and description Komplian writes are kept and show once it is set up. Settings → Komplian warns you while it is not.

= My site is in several languages (Polylang, WPML) =

The chat, forms and calendars open in the language of the page they are on. Each article Komplian publishes is filed in its own language when your site has it; otherwise it goes in your default language.

= What happens to the posts if I disconnect? =

Nothing: they stay where they are, and so does the «Komplian» user that wrote them.

= Does the plugin slow my site down? =

No. Komplian's scripts load asynchronously, only on the pages that use them (or every page if you turned on the chat).

== Changelog ==

= 1.0.0 =
* First version: connect with one click, chat and website button, form and calendar blocks and shortcodes, articles published with their SEO title and description in Yoast SEO or Rank Math.
