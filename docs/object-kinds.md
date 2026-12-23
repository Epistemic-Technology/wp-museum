# Object Kinds & Fields

An object **kind** is a type of thing your museum catalogues, such as *Artifact*, *Specimen* or *Scientific Instrument*. Each kind has its own fields and its own menu in the WordPress admin.

## Creating a kind

1. Go to **Museum Administration → Objects**.
2. Click **Add New Object Type**.
3. Fill in the object settings and add fields (below).
4. Save. The kind appears in the admin menu.

| Setting | What it does |
| --- | --- |
| Object Name, Object Name (Plural) | The names used in menus and headings. You can change them at any time. |
| Description | A note about what belongs in this kind. |
| Parent Object | Makes this a kind of *part*. Its objects are added from their parent's edit screen, not from a menu. See [Child objects](objects.md#child-objects). |
| ID Field | The field that holds the catalogue number. |
| Auto-generate ID when empty | Fills in the next number when an object is saved without one. **Prefix** and **Pad to digits** control the format: `OBJ-` and `4` give `OBJ-0001`. |
| Must have featured image, Must have image gallery | The [dashboard](dashboard.md) reports published objects without them. |
| Exclude from the site search | Leaves these objects out of your theme's search results. The museum search blocks still find them. |

## Fields

Click **Add New Field**, give it a label and choose its type.

| Type | For |
| --- | --- |
| Plain Text | Short text, with an optional maximum length. |
| Rich Text | Longer text with bold, italics and links. |
| Date | A calendar date. |
| Measure | One or more numbers with a unit, such as *height, width, depth* in *cm*. |
| Factor | One choice from a list you define. |
| Multiple Factor | Any number of choices from a list. |
| Flag | Yes or no. |
| Links | A list of links to other objects, pages or websites. |

Every field also has these options:

- **Public**: whether visitors see it. Non-public fields are shown only to signed-in users who can edit others' objects, and visitors can't search them.
- **Required**: the editor warns while it is empty, and the dashboard counts published objects without it.
- **Quick Browse**: shows it as a column on the kind's [Quick Browse](objects.md#quick-browse) screen.
- **Help Text** and **Detailed Instructions**: guidance for the people doing the cataloguing.
- **Public Description**: an explanation for visitors. **Appearance → Customize** controls [how it is shown](appearance.md).
- **Field Schema**: a pattern (a regular expression) the value should match, such as `\d{4}\.\d+`. On the ID field it also turns matching catalogue numbers in your site's posts and pages into links to those objects.

!!! note
    Renaming a kind or field changes only its label, so no data is lost. Deleting a field removes it from the edit screen and the site.

## The starter kind

New sites begin with a kind called *Object*, with fields for Catalogue Number, Location, Date Manufactured, Date Examined (not public) and Related. Edit it, rename it or delete it as you like.

## Copying kinds between sites

See [Import & Export](import-export.md#object-kinds).
