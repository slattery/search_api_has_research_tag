<?php

declare(strict_types=1);

namespace Drupal\Tests\search_api_has_research_tag\Kernel;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\TypedData\ComplexDataInterface;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\Core\TypedData\MapDataDefinition;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\Tests\field\Traits\EntityReferenceFieldCreationTrait;
use Drupal\Tests\search_api\Kernel\Processor\ProcessorTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests which content the processor keeps in a search index.
 */
#[Group('search_api_has_research_tag')]
#[RunTestsInSeparateProcesses]
class ProcessorTest extends ProcessorTestBase {

  use EntityReferenceFieldCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'taxonomy',
    'search_api_has_research_tag',
  ];

  /**
   * Terms, keyed by name.
   *
   * @var \Drupal\taxonomy\Entity\Term[]
   */
  protected array $terms = [];

  /**
   * {@inheritdoc}
   */
  public function setUp(?string $processor = NULL): void {
    parent::setUp('search_api_has_research_tag');
    $this->installEntitySchema('taxonomy_term');
    foreach (['yse_detail_news', 'page'] as $type) {
      NodeType::create(['type' => $type, 'name' => $type])->save();
    }
    Vocabulary::create(['vid' => 'topics', 'name' => 'Topics'])->save();
    foreach (['Research', 'research', 'Research news', 'Forests'] as $name) {
      $this->terms[$name] = Term::create(['vid' => 'topics', 'name' => $name]);
      $this->terms[$name]->save();
    }
  }

  /**
   * Adds the topics field to a content type.
   */
  protected function addTopicsField(string $type): void {
    $this->createEntityReferenceField('node', $type, 'field_yse_topics_taxref', 'Topics', 'taxonomy_term', 'default', [], FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED);
  }

  /**
   * Creates a node.
   *
   * @param string $type
   *   The content type.
   * @param string $title
   *   The title.
   * @param string[] $topics
   *   The names of the topics, if any.
   */
  protected function createNode(string $type, string $title, array $topics = []): Node {
    $values = ['type' => $type, 'title' => $title];
    foreach ($topics as $topic) {
      $values['field_yse_topics_taxref'][] = $this->terms[$topic]->id();
    }
    $node = Node::create($values);
    $node->save();
    return $node;
  }

  /**
   * Indexes all waiting items and returns the titles found in the index.
   *
   * @return string[]
   *   The sorted titles.
   */
  protected function getIndexedTitles(): array {
    $this->indexItems();
    $this->assertSame(0, $this->index->getTrackerInstance()->getRemainingItemsCount());
    $query = $this->index->query();
    $query->setOption('search_api_bypass_access', TRUE);
    $titles = [];
    foreach ($query->execute()->getResultItems() as $item) {
      $titles[] = (string) $item->getOriginalObject()->getValue()->label();
    }
    sort($titles);
    return $titles;
  }

  /**
   * Tests that news needs the Research tag, and other content does not.
   */
  public function testIndexedContent(): void {
    $this->addTopicsField('yse_detail_news');
    $this->addTopicsField('page');
    $this->createNode('yse_detail_news', 'news: research', ['Research']);
    $this->createNode('yse_detail_news', 'news: research second', ['Forests', 'Research']);
    $this->createNode('yse_detail_news', 'news: other topic', ['Forests']);
    $this->createNode('yse_detail_news', 'news: no topic');
    // The name has to match exactly.
    $this->createNode('yse_detail_news', 'news: similar names', ['research', 'Research news']);
    $this->createNode('page', 'page: other topic', ['Forests']);
    $this->createNode('page', 'page: no topic');

    $this->assertSame([
      'news: research',
      'news: research second',
      'page: no topic',
      'page: other topic',
    ], $this->getIndexedTitles());
  }

  /**
   * Tests that all news is indexed if the content type has no topics field.
   */
  public function testNewsWithoutField(): void {
    $this->createNode('yse_detail_news', 'news');
    $this->assertSame(['news'], $this->getIndexedTitles());
  }

  /**
   * Tests that items that are not entities are kept.
   */
  public function testNonEntityItem(): void {
    $definition = MapDataDefinition::create()
      ->setPropertyDefinition('title', DataDefinition::create('string'));
    $data = $this->container->get('typed_data_manager')->create($definition, ['title' => 'Remote item']);
    $this->assertInstanceOf(ComplexDataInterface::class, $data);
    $items = [
      'remote/1' => $this->container->get('search_api.fields_helper')
        ->createItemFromObject($this->index, $data, 'remote/1'),
    ];
    $this->processor->alterIndexedItems($items);
    $this->assertSame(['remote/1'], array_keys($items));
  }

  /**
   * Tests that editing the topics adds news to the index and removes it.
   */
  public function testTopicsChanged(): void {
    $this->addTopicsField('yse_detail_news');
    $node = $this->createNode('yse_detail_news', 'news', ['Forests']);
    $this->assertSame([], $this->getIndexedTitles());

    $node->set('field_yse_topics_taxref', $this->terms['Research'])->save();
    $this->assertSame(['news'], $this->getIndexedTitles());

    $node->set('field_yse_topics_taxref', [])->save();
    $this->assertSame([], $this->getIndexedTitles());
  }

  /**
   * Tests that existing content needs a manual reindex, as the help says.
   */
  public function testManualReindexNeeded(): void {
    $this->addTopicsField('yse_detail_news');
    $this->index->removeProcessor('search_api_has_research_tag')->save();
    $this->createNode('yse_detail_news', 'news', ['Forests']);
    $this->assertSame(['news'], $this->getIndexedTitles());

    // Turning the processor on does not queue the content again.
    $this->index->addProcessor($this->processor)->save();
    $this->assertSame(['news'], $this->getIndexedTitles());
    $this->index->reindex();
    $this->assertSame([], $this->getIndexedTitles());

    // Nor does renaming a term.
    $this->terms['Forests']->setName('Research')->save();
    $this->assertSame([], $this->getIndexedTitles());
    $this->index->reindex();
    $this->assertSame(['news'], $this->getIndexedTitles());
  }

}
