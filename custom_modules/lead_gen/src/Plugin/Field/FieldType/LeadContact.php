<?php

namespace Drupal\lead_gen\Plugin\Field\FieldType;

use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\TypedData\DataDefinition;

/**
 * Defines the 'contact' field type.
 *
 * @FieldType(
 *   id = "lead_contact",
 *   label = @Translation("Lead Contact"),
 *   category = @Translation("Lead Gen"),
 *   default_widget = "lead_contact_widget",
 *   default_formatter = "lead_contact_formatter"
 * )
 */
class LeadContact extends FieldItemBase {

  /**
   * {@inheritdoc}
   */
  public function isEmpty() {
    if (!$this->email) {
      return TRUE;
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition) {
    $properties['role'] = DataDefinition::create('string')
      ->setLabel(t('Role'));
    $properties['first_name'] = DataDefinition::create('string')
      ->setLabel(t('First Name'));
    $properties['last_name'] = DataDefinition::create('string')
      ->setLabel(t('Last Name'));
    $properties['email'] = DataDefinition::create('string')
      ->setLabel(t('Email'));
    $properties['confidence_score'] = DataDefinition::create('integer')
      ->setLabel(t('Confidence score'));
    $properties['email_status'] = DataDefinition::create('string')
      ->setLabel(t('Status'));
    $properties['disabled'] = DataDefinition::create('integer')
      ->setLabel(t('Disabled'));

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition) {
    $columns = [
      'role' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'first_name' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'last_name' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'email' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'confidence_score' => [
        'type' => 'int',
        'not null' => FALSE,
        'unsigned' => TRUE,
      ],
      'email_status' => [
        'type' => 'varchar',
        'not null' => FALSE,
        'length' => 255,
      ],
      'disabled' => [
        'type' => 'int',
        'not null' => FALSE,
        'unsigned' => TRUE,
        'default' => 0,
      ],
    ];

    $schema = [
      'columns' => $columns,
    ];

    return $schema;
  }

}
