<?php

namespace Drupal\lead_gen\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\TypedData\DataDefinition;

/**
 * Defines the 'lead_metric' field type.
 *
 * @FieldType(
 *   id = "lead_metric",
 *   label = @Translation("Lead Metric"),
 *   category = @Translation("Lead Gen"),
 *   default_widget = "lead_metric_widget",
 *   default_formatter = "lead_metric_formatter"
 * )
 */
class LeadMetric extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    if (!$this->metric && !$this->value) {
      return TRUE;
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['metric'] = DataDefinition::create('string')
      ->setLabel(t('Country'));
    $properties['value'] = DataDefinition::create('float')
      ->setLabel(t('Value'));

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    $columns = [
      'metric' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'value' => [
        'type' => 'float',
        'not null' => FALSE,
        'default' => 0,
      ],
    ];

    $schema = [
      'columns' => $columns,
    ];

    return $schema;
  }

}
