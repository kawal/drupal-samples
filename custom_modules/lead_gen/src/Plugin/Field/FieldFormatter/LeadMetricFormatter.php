<?php

namespace Drupal\lead_gen\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;

/**
 * Plugin implementation of the 'lead_metric_formatter' formatter.
 *
 * @FieldFormatter(
 *   id = "lead_metric_formatter",
 *   label = @Translation("Default"),
 *   field_types = {"lead_metric"}
 * )
 */
class LeadMetricFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $rows = [];
    foreach ($items as $delta => $item) {
      $rows[] = [
        $item->metric,
        $item->value . '%',
      ];
    }

    $element = [];
    if ($rows) {
      $element = [
        '#type' => 'table',
        '#header' => [
          $this->t('Name'),
          $this->t('Value'),
        ],
        '#rows' => $rows,
        '#prefix' => '<div class="table-responsive">',
        '#suffix' => '</div>',
      ];
    }

    return $element;
  }

}
