# OAI-PMH

[OAI-PMH](https://www.openarchives.org/pmh/) is the protocol that libraries, museums and aggregators use to collect catalogue records from each other. The plugin can publish your objects this way as simple Dublin Core.

## Turning it on

1. Go to **Museum Administration → General** and tick **Publish an OAI-PMH feed**.
2. Give harvesters this address:

```
https://your-site.example/oai-pmh/
```

If your site uses plain permalinks, the address is `https://your-site.example/?wpm_oai_pmh=1`.

The feed is off on new sites. The protocol requires a contact address, so the feed shows the site's **administration email address** publicly.

## What is included

Published objects, unless **Include in OAI-PMH** is turned off in the object's **Museum Settings** panel. Non-public fields are never included, even if you map them.

## Mapping fields

Under **Museum Administration → OAI-PMH**, choose a kind and decide what goes in each Dublin Core element: one of its fields, a WordPress value such as the title or permalink, or fixed text. New kinds start with these:

| Element | Value |
| --- | --- |
| title | Post title |
| creator | Post author |
| description | Post excerpt |
| date | Post date |
| source | Permalink |
| identifier | Post ID, with a prefix made from your domain |

Consider changing *creator* and *date*. They describe who wrote the web page and when, not who made the object.

Settle on an identifier before you share the feed, because harvesters use it to recognise records they already have.

## For harvesters

- All six verbs are supported: `Identify`, `ListMetadataFormats`, `ListSets`, `ListIdentifiers`, `ListRecords` and `GetRecord`.
- The only metadata format is `oai_dc`.
- Each collection is a set named `collection:<slug>`.
- `from` and `until` select by modification date.
- Lists are returned whole, without resumption tokens.
- Deleted records are not tracked.

## Trying it out

```
https://your-site.example/oai-pmh/?verb=Identify
https://your-site.example/oai-pmh/?verb=ListRecords&metadataPrefix=oai_dc
```
