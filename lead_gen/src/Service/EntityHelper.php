<?php

namespace Drupal\lead_gen\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Provides EntityHelper service for data.
 */
class EntityHelper {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs an EntityHelper object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(
    EntityTypeManagerInterface $entity_type_manager,
  ) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Method to return lead sources.
   *
   * @param array|null $filters
   *   Filters.
   *
   * @return \Drupal\lead_gen\LeadSourceInterface[]
   *   Array of lead sources.
   */
  public function getLeadSources(?array $filters = NULL): array {
    $result = [];
    $query = $this->entityTypeManager->getStorage('lead_source')->getQuery();
    $query->accessCheck(FALSE);

    if (isset($filters['id'])) {
      $query->condition('id', $filters['id'], is_array($filters['id']) ? 'IN' : '=');
    }

    if (!empty($filters['pager'])) {
      $query->pager($filters['pager']);
    }

    $lead_source_ids = $query->execute();
    if ($lead_source_ids) {
      return $lead_sources = $this->entityTypeManager->getStorage('lead_source')->loadMultiple($lead_source_ids);
    }
    return [];
  }

  /**
   * Method to return leads.
   *
   * @param array|null $filters
   *   Filters.
   *
   * @return \Drupal\lead_gen\LeadInterface[]
   *   Array of leads.
   */
  public function getLeads(?array $filters = NULL): array {
    $result = [];
    $query = $this->entityTypeManager->getStorage('lead')->getQuery();
    $query->accessCheck(FALSE);

    if (isset($filters['id'])) {
      $query->condition('id', $filters['id'], is_array($filters['id']) ? 'IN' : '=');
    }

    if (isset($filters['lead_source'])) {
      $query->condition('lead_source', $filters['lead_source'], is_array($filters['lead_source']) ? 'IN' : '=');
    }

    if (!empty($filters['tier'])) {
      $query->condition('field_tier', $filters['tier']);
    }

    if (!empty($filters['country']['country'])) {
      $query->condition('field_countries.metric', $filters['country']['country']);
    }

    if (!empty($filters['country']['value'])) {
      $query->condition('field_countries.value', $filters['country']['value'], $filters['country']['op'] ?? '>=');
    }

    if (!empty($filters['device']['device'])) {
      $query->condition('field_devices.metric', $filters['device']['device']);
    }

    if (!empty($filters['device']['value'])) {
      $query->condition('field_devices.value', $filters['device']['value'], $filters['device']['op'] ?? '>=');
    }

    if (isset($filters['is_processed'])) {
      if ($filters['is_processed']) {
        $query->condition('field_is_processed', $filters['is_processed']);
      }
      else {
        $or = $query->orConditionGroup();
        $or->condition('field_is_processed', 0);
        $or->notExists('field_is_processed');
        $query->condition($or);
      }
    }

    if (!empty($filters['has_domain'])) {
      $query->exists('field_website');
    }

    if (isset($filters['order_by'])) {
      $query->sort($filters['order_by'], $filters['order_dir'] ?? 'DESC');
    }

    if (!empty($filters['pager'])) {
      $query->pager($filters['pager']);
    }

    if (!empty($filters['limit'])) {
      $query->range(0, $filters['limit']);
    }

    $lead_ids = $query->execute();
    if ($lead_ids) {
      return $this->entityTypeManager->getStorage('lead')->loadMultiple($lead_ids);
    }
    return [];
  }

}
