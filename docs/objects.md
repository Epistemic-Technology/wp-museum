# Objects

Each object is one catalogue record: a post of one of your [object kinds](object-kinds.md), with that kind's fields.

## Creating an object

Go to the kind's menu and choose **Add New**. The edit screen always has the same four parts:

1. A **description**, for general text about the object.
2. **Object Fields**, with every field of the kind.
3. **Object Image Attachments**, for the image gallery.
4. **Child Objects**, if the kind has child kinds.

The object's collections, tags and featured image are in the sidebar. Save a draft or publish it as you would any post.

## Catalogue numbers

A kind's **ID Field** holds the catalogue number. If the kind generates numbers automatically, leave the field empty and the next number is filled in when you save. The number is based on the highest one in use with the same prefix.

Site and museum searches find objects by catalogue number as well as by title. The [dashboard](dashboard.md) reports numbers that are missing or used twice.

## Images

Use the **Object Image Attachments** block to add images from the media library or upload new ones, and to put them in order. They appear as a gallery on the object's page. Give each image alternative text in the media library, so the gallery works for visitors who use a screen reader.

If you don't set a featured image, the first gallery image is used wherever a thumbnail is needed.

## Child objects

For things made of separately catalogued parts, such as a microscope and its lenses:

1. Create a kind for the parts and set its **Parent Object** to the main kind.
2. Edit the main object. The **Child Objects** block has a section for each child kind, where you can add and remove parts.

A part gets its own record and page. The parent's page lists its published parts. Removing a part in the Child Objects block moves its record to the trash.

## Who can see what

Visitors see published objects and public fields only. Drafts, private objects and password-protected objects stay hidden from the site, the search blocks, the REST API and the OAI-PMH feed. See [Roles & Capabilities](roles.md).

## Quick Browse

**Quick Browse**, in each kind's menu, lists all objects of that kind in one table, whatever their status. The columns are the title and every field marked *Quick Browse*. Click a heading to sort, or **Export CSV** to download the whole kind in that order.
