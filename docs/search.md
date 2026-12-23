# Search

## Setting up a search page

1. Create a page, for example *Search the collection*.
2. Add a **Basic Search** or **Advanced Search** block and publish it.
3. Anywhere else you want a search box, add an **Embedded Search** block and give it the page's address.

To offer both kinds of search, make a page for each. The Basic Search and Embedded Search blocks can link to the advanced one.

## Basic search

Visitors type a term and get a grid of matching objects. They can search titles only, or titles, descriptions and fields.

## Advanced search

Visitors can combine:

- an object kind,
- collections and tags,
- flags, such as *On display*,
- values of individual fields, including date ranges.

You choose which of these to show in the block's settings. Turn on **Fix Search** and **Run Search on Load** to hide the form and always show the results of the search you set up in the editor, for example every telescope on display.

## Linking to a search

Searches are part of the page address, so they can be bookmarked and linked to:

```
https://your-site.example/search/?searchText=telescope&onlyTitle=0
```

## What is searched

- Published objects only.
- For visitors, public fields only.
- Catalogue numbers, unless the search is limited to titles.

Your theme's ordinary search box finds objects too, unless their kind is set to be left out.
