# REST API

Museum data is available as JSON under the `wp-museum/v1` namespace:

```
https://your-site.example/wp-json/wp-museum/v1/
```

## Public endpoints

| Route | Returns |
| --- | --- |
| `GET /all` | Objects of every kind |
| `GET /all/<id>` | One object, with its fields |
| `GET /all/<id>/images` | An object's images |
| `GET /all/<id>/children` | An object's parts, grouped by kind |
| `GET /<type>`, `GET /<type>/<id>` | The same for one kind, such as `wpm_instrument` |
| `GET /<type>/fields` | A kind's field definitions |
| `GET /search` | Objects matching a search |
| `GET /collections`, `GET /collections/<id>` | Collections |
| `GET /collections/<id>/objects` | The objects in a collection |
| `GET /mobject_kinds` | Object kinds |
| `GET /site_data` | The site's name, address and collections |

Lists are paginated with `page` and `per_page`. The totals are in the `X-WP-Total` and `X-WP-TotalPages` headers.

Without signing in you get published content and public fields. An unpublished object gives the same `404` as one that doesn't exist.

## Creating and editing objects

Use WordPress's own endpoints, `/wp-json/wp/v2/<type>`, with an [application password](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/#application-passwords). Fields are in `meta`, under their internal names:

```
curl -u "user:application password" \
  -H "Content-Type: application/json" \
  -d '{"title":"Orrery","status":"draft","meta":{"catalogue-number":"1998.12"}}' \
  https://your-site.example/wp-json/wp/v2/wpm_instrument
```

`GET /<type>/fields` lists the internal names (`slug`) and types.

## Administration endpoints

`/mobject_kinds` (writing), `/admin_options`, `/remote_clients` and `/dashboard_health` need an administrator.
