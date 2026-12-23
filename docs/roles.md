# Roles & Capabilities

Museum objects and collections have their own capabilities, so you can let someone catalogue objects without letting them edit your site's pages.

## Default access

| | Administrator, Editor | Author | Contributor, Subscriber |
| --- | --- | --- | --- |
| Create and edit objects and collections | Yes | Yes | No |
| Edit other people's, and published ones | Yes | Yes | No |
| See drafts and non-public fields | Yes | Yes | No |
| Publish and delete | Yes | No | No |
| See private objects, export CSV | Yes | No | No |

Only administrators can use **Museum Administration**, where kinds and settings are managed.

## The capabilities

For objects:

- `wpm_edit_objects`
- `wpm_edit_others_objects` (also shows drafts, non-public fields and Quick Browse)
- `wpm_edit_published_objects`
- `wpm_publish_objects`
- `wpm_delete_objects`
- `wpm_read_private_objects` (with `wpm_edit_others_objects`, also allows CSV export)

Collections have the same six, ending in `_collections`.

They apply to every object kind. They are added when the plugin is activated and removed when it is deactivated.

## Changing who can do what

Use a role editor plugin, or WP-CLI. For example, to add a *Cataloguer* who can write records but not publish them:

```
wp role create cataloguer "Cataloguer"
wp cap add cataloguer read upload_files wpm_edit_objects
```

The three default roles in the table get their capabilities back if you remove them, so to give someone less access, make a new role.
