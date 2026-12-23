# Dashboard

**Museum Administration → Dashboard** shows how many objects and collections you have, recent activity, and anything that needs attention.

## Quick Actions

Links to add an object of each kind, add a collection, and manage object kinds.

## Health

These checks run when you open the page. Results are kept for 10 minutes, so a problem you have just fixed may still be listed for a while.

| Check | What to do |
| --- | --- |
| A museum database table is missing, or the database version doesn't match | Deactivate and reactivate the plugin. |
| A kind has no fields, or no ID field | Follow the link and edit the kind. |
| A kind's OAI-PMH mapping is invalid | Correct it under [OAI-PMH](oai-pmh.md). |
| Requests are allowed from every website | List the domains that need access. See [Remote Access](museum-remote.md). |
| Objects are missing required fields, a featured image or a gallery | Follow the link to a list of just those objects. |
| Objects have no catalogue number, or share one | Follow the link. Duplicates are listed next to each other. |

Only published objects are checked.
