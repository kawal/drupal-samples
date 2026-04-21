<?php

namespace Drupal\lead_gen;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\Core\Url;
use Drupal\lead_gen\Service\EntityHelper;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a list controller for the lead source entity type.
 */
class LeadSourceListBuilder extends EntityListBuilder {

  /**
   * Entity helper.
   *
   * @var \Drupal\lead_gen\Service\EntityHelper
   */
  protected EntityHelper $entityHelper;

  /**
   * Constructs a new LeadSourceListBuilder.
   *
   * @param \Drupal\Core\Entity\EntityTypeInterface $entity_type
   *   The entity type definition.
   * @param \Drupal\Core\Entity\EntityStorageInterface $storage
   *   The entity storage interface.
   * @param \Drupal\lead_gen\Service\EntityHelper $entity_helper
   *   Entity helper.
   */
  public function __construct(EntityTypeInterface $entity_type, EntityStorageInterface $storage, EntityHelper $entity_helper) {
    parent::__construct($entity_type, $storage);
    $this->entityHelper = $entity_helper;
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type) {
    return new static(
      $entity_type,
      $container->get('entity_type.manager')->getStorage($entity_type->id()),
      $container->get('lead_gen.entity_helper'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function render() {
    $total = $this->getStorage()
      ->getQuery()
      ->accessCheck(FALSE)
      ->count()
      ->execute();

    $build['summary']['#markup'] = $this->t('Total lead sources: @total', ['@total' => $total]);
    $build['table'] = parent::render();

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEntityListQuery() : QueryInterface {
    $query = $this
      ->getStorage()
      ->getQuery()
      ->accessCheck(TRUE)
      ->sort('created', 'DESC');

    if ($this->limit) {
      $query->pager($this->limit);
    }
    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['name'] = $this->t('Name');
    $header['sellers_json'] = $this->t('Sellers.json');
    $header['total_leads'] = $this->t('Total Leads');
    $header['processed_leads'] = $this->t('Processed Leads');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    $row['name'] = $entity->toLink($entity->name->value)->toString();

    if ($entity->sellers_json->entity) {
      $row['sellers_json'] = [
        'data' => [
          '#type' => 'html_tag',
          '#tag' => 'a',
          '#value' => $entity->sellers_json->entity->getFileName(),
          '#attributes' => [
            'href' => $entity->sellers_json->entity->createFileUrl(),
          ],
        ],
      ];
    }

    $leads = $this->entityHelper->getLeads([
      'lead_source' => $entity->id(),
    ]);
    $row['total_leads'] = [
      'data' => [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.lead.collection', [
          'lead_source' => $entity->id(),
        ]),
        '#title' => count($leads),
      ],
    ];

    $processed_leads = $this->entityHelper->getLeads([
      'is_processed' => TRUE,
      'lead_source' => $entity->id(),
    ]);
    $row['processed_leads'] = [
      'data' => [
        '#type' => 'link',
        '#url' => Url::fromRoute('entity.lead.collection', [
          'lead_source' => $entity->id(),
        ]),
        '#title' => count($processed_leads),
      ],
    ];

    return $row + parent::buildRow($entity);
  }

}
