<?php

namespace Drupal\lead_gen;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\Core\Routing\CurrentRouteMatch;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a list controller for the lead entity type.
 */
class LeadListBuilder extends EntityListBuilder {

  /**
   * The access manager service.
   *
   * @var \Drupal\Core\Routing\CurrentRouteMatch
   */
  protected CurrentRouteMatch $routeMatch;

  /**
   * {@inheritdoc}
   */
  public function __construct(EntityTypeInterface $entity_type, EntityStorageInterface $storage, CurrentRouteMatch $route_match) {
    parent::__construct($entity_type, $storage);
    $this->routeMatch = $route_match;
  }

  /**
   * {@inheritdoc}
   */
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type) {
    return new static(
      $entity_type,
      $container->get('entity_type.manager')->getStorage($entity_type->id()),
      $container->get('current_route_match')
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

    $build['summary']['#markup'] = $this->t('Total leads: @total', ['@total' => $total]);
    $build['table'] = parent::render();

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  protected function getEntityListQuery() : QueryInterface {
    $lead_source = $this->routeMatch->getParameter('lead_source');
    $query = $this
      ->getStorage()
      ->getQuery()
      ->accessCheck(TRUE)
      ->condition('lead_source', $lead_source)
      ->sort('id', 'ASC');

    // Only add the pager if a limit is specified.
    if ($this->limit) {
      $query
        ->pager($this->limit);
    }
    return $query;
  }

  /**
   * {@inheritdoc}
   */
  public function buildHeader() {
    $header['name'] = $this->t('Name');
    $header['website'] = $this->t('Website');
    $header['pageviews'] = $this->t('Pageviews');
    $header['countries'] = $this->t('Countries');
    $header['devices'] = $this->t('Devices');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity) {
    $row['name'] = $entity->toLink($entity->name->value)->toString();
    $row['website'] = [
      'data' => [
        '#type' => 'html_tag',
        '#tag' => 'a',
        '#value' => $entity->field_website->value,
        '#attributes' => [
          'href' => 'https://' . $entity->field_website->value,
          'target' => '_blank',
        ],
      ],
    ];
    $row['pageviews'] = $entity->field_total_pageviews->value ? number_format($entity->field_total_pageviews->value) : '';

    $row['countries'] = [
      'data' => isset($entity->field_countries) ? $entity->field_countries->view([
        'type' => 'lead_metric_formatter',
      ]) : '',
    ];

    $row['devices'] = [
      'data' => isset($entity->field_devices) ? $entity->field_devices->view([
        'type' => 'lead_metric_formatter',
      ]) : '',
    ];

    return $row + parent::buildRow($entity);
  }

}
