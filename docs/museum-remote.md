# Remote Access

Browsers normally stop a page on one website from reading another website's data. If you want a different site to show your collections by calling the [REST API](rest-api.md) from its pages, allow it under **Museum Administration → Remote Access**.

- **Allow requests from other websites** is off by default.
- **Only from these domains** limits access to the domains you list, separated by commas. A domain also covers its subdomains: `museum.org` includes `www.museum.org`.

!!! note
    This isn't a privacy setting. Published objects and collections are public, and other programs can read them through the REST API whatever you choose here. Unpublished objects and non-public fields are never available to other sites.

## Registered clients

A site can register itself with yours, and then appears in the **Registered Clients** table. Tick **Block** to refuse its registration.

## The Museum Remote plugin

Museum Remote is an experimental companion plugin with blocks that show collections from another museum site. Its source is in the [project repository](https://github.com/Epistemic-Technology/wp-museum/tree/main/museum-remote). It has no current release and isn't part of this plugin.
