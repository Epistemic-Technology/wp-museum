=== Museum for WordPress ===
Contributors: mikethicke
Tags: museum, collection, gallery, archive, catalog
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.10.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Catalogue museum objects with your own fields and image galleries, group them into collections, and show and search them with blocks.

== Description ==

Museum for WordPress turns your site into a museum catalogue. Describe each kind of object you hold with the fields you need, attach images, group objects into collections, and publish them with blocks that follow your theme.

It was developed with the University of Toronto Scientific Instruments Collection, and suits museums, university collections, archives and private collectors.

= Catalogue =

* Define **object kinds** (artifacts, specimens, instruments and so on), each with its own fields: text, dates, measurements, choices, yes/no flags and links.
* Decide which fields visitors can see and which are for staff only.
* Add an **image gallery** to each object.
* Generate **catalogue numbers** automatically, with a prefix and padding.
* Record the parts of an object as **child objects**.
* See missing information, missing images and duplicate catalogue numbers on the **dashboard**.

= Publish =

* Group objects into **collections**, nested as deeply as you like.
* Add blocks for basic, advanced and embedded **search**.
* Feature an object with the **Object Image**, **Object Gallery** and **Object Infobox** blocks.
* Show collections with the **Collection**, **Collection Objects**, **Collection Main Navigation** and **Featured Collection** blocks.

= Share =

* Export objects as **CSV**, and copy object kinds between sites as JSON.
* Read published objects and collections through a **REST API**.
* Publish an optional **OAI-PMH** feed in Dublin Core for libraries and aggregators.

The plugin doesn't contact any outside service or track anyone.

[Documentation](https://epistemic-technology.github.io/wp-museum/) | [Source code and issues](https://github.com/Epistemic-Technology/wp-museum)

== Installation ==

1. In your WordPress admin, go to **Plugins > Add New**, search for the plugin, then install and activate it.
2. Go to **Museum Administration > Objects**. A starter kind called *Object* is already there. Change its fields, or click **Add New Object Type**.
3. Create a collection under **Collections > Add New**.
4. Add objects from the kind's own menu, and tick their collections in the sidebar.
5. Create a page and add a **Basic Search** block so visitors can find them.

== Frequently Asked Questions ==

= Does it work with my theme? =

It uses your theme's own templates and styles, and works with block themes and classic themes. Colours, gallery position and other details can be adjusted in the Customizer.

= Who can add and edit objects? =

Administrators and editors can do everything with objects and collections. Authors can edit but not publish. Objects have their own capabilities, so you can create a role that catalogues objects without access to your pages. Only administrators can change object kinds and settings.

= Can visitors see everything I record? =

No. Visitors see published objects, and only the fields you mark as public.

= Can I import objects from a spreadsheet? =

Not yet. You can export to CSV, and add objects from other systems through the WordPress REST API.

= What happens to my data if I remove the plugin? =

It stays in your database, unless you tick **Delete all museum data on uninstall** under **Museum Administration > General** before deleting the plugin.

= What does the OAI-PMH feed make public? =

It is off until you turn it on. It then lists published objects and their public fields, and includes the site's administration email address, which the protocol requires.

= Where is the source code for the compiled JavaScript? =

The JavaScript and CSS in the `react` folder are built from TypeScript and Sass with `@wordpress/scripts`. The source and build instructions are at https://github.com/Epistemic-Technology/wp-museum

== Screenshots ==

1. An object's page, with its collections, fields and image gallery.
2. A collection's page, with a searchable list of its objects.
3. The Basic Search block.
4. Setting up a kind of object and its fields.
5. Cataloguing an object in the block editor.

== Changelog ==

= 0.10.0 =
* Security: drafts, private objects and unpublished collections can no longer be read through the REST API or the OAI-PMH feed. Non-public fields can no longer be searched by visitors or appear in the feed.
* The OAI-PMH feed is now a setting. It stays on for sites that are upgrading and is off for new ones.
* Renaming an object kind or field no longer disconnects existing objects from their data.
* The search, collection and navigation blocks are rendered on the server, so they load faster and work without JavaScript.
* Advanced search can find objects by a range of dates.
* "Include Sub Collections" now works.
* Deleting the plugin removes all museum data, if you have asked it to.
* Options and settings now have the plugin's prefix. Existing ones are converted automatically.
* Objects added at the same moment are no longer repeated or left out between pages of results.
* Field values can be saved through the REST API with an application password.
* The blocks work in the WordPress 7.2 editor.
* Removed the unfinished CSV import, and settings that had no effect.
* Tested with WordPress 7.2.

= 0.9.0 =
* OAI-PMH feed, dashboard health checks and quick actions.

= 0.8.0 =
* Relicensed under GPLv2 or later. Security hardening and sidebar widgets.

== Upgrade Notice ==

= 0.10.0 =
Security release: unpublished objects could be read through the REST API. Please update.
