<?php

declare(strict_types=1);

namespace Drupal\search_api_has_research_tag\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for search_api_has_research_tag.
 */
class SearchApiHasResearchTagHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.search_api_has_research_tag') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'search_api_has_research_tag.research_news']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The Search API Has Research Tag module keeps news without the Research topic out of a search index. See <a href=":topic">Indexing only research news</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
