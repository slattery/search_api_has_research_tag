# Search API Has Research Tag

## Introduction

This module adds a Search API processor that keeps news out of a search index
unless it has the topic *Research*.

- Content of the type `yse_detail_news` is indexed only if its field
  `field_yse_topics_taxref` has a term named exactly `Research`. It can have
  other topics too.
- If the content type does not have that field, all news is indexed.
- Other content is not affected.

The content type, field and term name are fixed in the code.

## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- [Search API](https://www.drupal.org/project/search_api) 1.39 or later

Sites on Drupal 10 should stay on version 1.4.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/search_api_has_research_tag:^3.0
drush pm:install search_api_has_research_tag
```

Updating from version 1 needs no other steps. The same content is indexed.

## Configuration

1. Go to *Configuration > Search and metadata > Search API* and click the name
   of the index.
2. On the *Processors* tab, check *Search API Has Research Tag - Custom
   Processor* and save. It has no settings.
3. On the *View* tab, click *Queue all items for reindexing*, then *Index now*.
   Content that is already in the index is not checked until you do this.

After that, changing the topics of a news item updates the index. If you rename
a term to or from *Research*, queue all items for reindexing again.

With the core Help module installed, see also
`/admin/help/topic/search_api_has_research_tag.research_news`.

## Maintainers

- [slattery](https://github.com/slattery)
