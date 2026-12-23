# Import & Export

## Exporting objects as CSV

Click **Export CSV** next to a kind under **Museum Administration → Objects**, or on the kind's **Quick Browse** screen. You need permission to read private objects, which administrators and editors have.

The file has every object of that kind whatever its status, **including non-public fields**, so take care who you send it to. The columns are title, content, each field, permalink and status. The first row has the field labels and the second the internal field names.

A text value that starts with `=`, `+`, `-` or `@` is exported with a `'` in front, so that a spreadsheet doesn't run it as a formula.

## Object kinds {#object-kinds}

To copy a kind and its fields to another site, or to keep a backup:

1. On the first site, go to **Museum Administration → Objects** and click **Export Kind**. This downloads a JSON file.
2. On the other site, go to the same screen and click **Import Object Type**, then choose the file.
3. Edit the imported kind and choose its **ID Field** again. The import doesn't keep that setting.

Only the kind is copied, not its objects.

## Importing objects

There is no CSV import. To move objects between sites that both have the plugin, import the kinds first, then use WordPress's own **Tools → Export** and **Tools → Import**. To bring in records from another system, use the [REST API](rest-api.md).
