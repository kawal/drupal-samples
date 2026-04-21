<?php

namespace Drupal\lead_gen\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Defines the 'lead_metric_widget' field widget.
 *
 * @FieldWidget(
 *   id = "lead_metric_widget",
 *   label = @Translation("Default"),
 *   field_types = {"lead_metric"},
 * )
 */
class LeadMetricWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $element['metric'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Name'),
      '#default_value' => $items[$delta]->metric ?? '',
      '#prefix' => '<div class="lead-metric-row-wrapper">',
      '#size' => 15,
    ];

    $element['value'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Value'),
      '#default_value' => $items[$delta]->value ?? '',
      '#size' => 15,
      '#field_suffix' => '%',
      '#suffix' => '</div>',
    ];

    $element['#attached']['library'][] = 'lead_gen/lead_metric_default_widget';
    return $element;
  }

}
