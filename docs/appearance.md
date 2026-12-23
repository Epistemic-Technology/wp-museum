# Appearance & Settings

The plugin uses your theme's templates, fonts and colours. A few details can be adjusted.

## General settings

Under **Museum Administration → General**:

- **Publish an OAI-PMH feed**: see [OAI-PMH](oai-pmh.md).
- **Delete all museum data on uninstall**: see [Uninstalling](installation.md#uninstalling).
- **Show post status in admin bar**: shows signed-in users whether the page they are viewing is a draft, private or public.
- **Redirect collection taxonomy archive pages to collection posts**: sends visitors from WordPress's automatic archive for a collection to the page you wrote for it.

## Customizer options

These are under **Appearance → Customize → Museum**. With a block theme, WordPress hides the Customize menu item; open `/wp-admin/customize.php` directly.

**Museum Objects**

- Collection links above each object, and the separator between them.
- Weight and colour of field labels, and colour of field text.
- Yes/no fields as a list of the ones that are true, or each as *Yes* or *No*.
- How public field descriptions are shown: not at all, above the value, in an expander, or as a tooltip.
- The image gallery: whether to show it, its position and margins, and the images' maximum size and border.

**Collections**

- How many objects to load for a [Collection](blocks.md#collection) block.

## Theme templates

Objects and collections are custom post types, so the usual WordPress template names work:

- one object: `single-{type}.php`, or `single-{type}.html` in a block theme
- one collection: `single-wpm_collection.php`

`{type}` is the kind's post type, such as `wpm_instrument`. You can see it in the address of the kind's admin list, after `post_type=`. The template must output the post's content, because the fields and gallery are blocks within it.

## CSS classes

| Class | Element |
| --- | --- |
| `.wpm-objectposttype-block` | everything the plugin adds to an object's page |
| `.wpm-objectposttype-image-gallery` | the image gallery |
| `.wpm_field-text` | one field |
| `.wpm_field-label`, `.wpm_field-label-div` | a field's label |
| `.wpm_obj-private-field` | a field visitors can't see |
| `.wpm-obj-categories` | the links to an object's collections |
| `.child-object` | one part of an object |
