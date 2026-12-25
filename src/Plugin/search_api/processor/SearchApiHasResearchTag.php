<?php

declare(strict_types=1);

namespace Drupal\search_api_has_research_tag\Plugin\search_api\processor;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Field\EntityReferenceFieldItemListInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\search_api\Attribute\SearchApiProcessor;
use Drupal\search_api\Processor\ProcessorPluginBase;

/**
 * Keeps news without the Research topic out of the index.
 */
#[SearchApiProcessor(
  id: 'search_api_has_research_tag',
  label: new TranslatableMarkup('Search API Has Research Tag - Custom Processor'),
  description: new TranslatableMarkup('Requires presence of a Research tag to add nodes from News bundle to search index.'),
  stages: [
    'alter_items' => -50,
  ],
)]
class SearchApiHasResearchTag extends ProcessorPluginBase {

  /**
   * The content type to check.
   */
  protected const BUNDLE = 'yse_detail_news';

  /**
   * The field that holds the topics.
   */
  protected const FIELD = 'field_yse_topics_taxref';

  /**
   * The name of the topic that news must have.
   */
  protected const TOPIC = 'Research';

  /**
   * {@inheritdoc}
   */
  public function alterIndexedItems(array &$items): void {
    /** @var \Drupal\search_api\Item\ItemInterface $item */
    foreach ($items as $item_id => $item) {
      $entity = $item->getOriginalObject()->getValue();
      // Everything other than news is left alone, and so is news if the field
      // was removed from the content type.
      if (!$entity instanceof ContentEntityInterface || $entity->bundle() !== self::BUNDLE || !$entity->hasField(self::FIELD)) {
        continue;
      }
      $topics = $entity->get(self::FIELD);
      if ($topics instanceof EntityReferenceFieldItemListInterface && !$this->hasTopic($topics)) {
        unset($items[$item_id]);
      }
    }
  }

  /**
   * Checks whether the Research topic is one of the referenced terms.
   */
  protected function hasTopic(EntityReferenceFieldItemListInterface $topics): bool {
    foreach ($topics->referencedEntities() as $term) {
      if ($term->label() === self::TOPIC) {
        return TRUE;
      }
    }
    return FALSE;
  }

}
