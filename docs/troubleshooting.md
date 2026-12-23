# Troubleshooting

Start with the health checks on **Museum Administration → Dashboard**. The [Dashboard](dashboard.md#health) page explains each one.

## Object or collection pages give a "not found" error

Go to **Settings → Permalinks** and click **Save Changes**. This rebuilds WordPress's list of addresses.

## An object's page shows no fields or images

- Check that the field is marked **Public** in the kind's settings.
- Edit the object and check that it has an **Object Fields** block. Objects created by an import may not.
- If you use a custom theme template, make sure it outputs the post's content.
- For images, check that **Display image gallery** is on in the [Customizer](appearance.md#customizer-options).

## A search finds nothing

- Only published objects are found.
- The search may be limited to titles. Untick **Only search titles**.
- Check that the Embedded Search block has the address of a page with a Basic or Advanced Search block.
- If your site uses a page cache, make sure it doesn't ignore query strings.

## A block isn't in the inserter

Object Fields, Object Image Attachments and Child Objects appear only when editing an object. Object pages have a fixed layout, so you can't add other blocks to them.

## A block shows out-of-date details

Object Image, Gallery and Infobox blocks keep a copy of the object's details. Choose the object again in the block to refresh it.

## The OAI-PMH address gives a "not found" error

Turn the feed on under **Museum Administration → General**, then save your permalinks as above.

## Getting help

Report problems on the [issue tracker](https://github.com/Epistemic-Technology/wp-museum/issues). Include your WordPress and PHP versions, which are on the museum dashboard.
