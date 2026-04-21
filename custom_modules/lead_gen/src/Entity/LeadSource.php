<?php

namespace Drupal\lead_gen\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\lead_gen\LeadSourceInterface;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the lead source entity class.
 *
 * @ContentEntityType(
 *   id = "lead_source",
 *   label = @Translation("Lead Source"),
 *   label_collection = @Translation("Lead Sources"),
 *   label_singular = @Translation("Lead Source"),
 *   label_plural = @Translation("Lead Sources"),
 *   label_count = @PluralTranslation(
 *     singular = "@count lead source",
 *     plural = "@count lead sources",
 *   ),
 *   handlers = {
 *     "list_builder" = "Drupal\lead_gen\LeadSourceListBuilder",
 *     "views_data" = "Drupal\views\EntityViewsData",
 *     "form" = {
 *       "add" = "Drupal\lead_gen\Form\LeadSourceForm",
 *       "edit" = "Drupal\lead_gen\Form\LeadSourceForm",
 *       "delete" = "Drupal\Core\Entity\ContentEntityDeleteForm",
 *     },
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider",
 *     }
 *   },
 *   base_table = "lead_source",
 *   admin_permission = "administer lead sources",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *     "owner" = "uid",
 *   },
 *   links = {
 *     "collection" = "/admin/config/lead_generation/lead_sources",
 *     "add-form" = "/admin/config/lead_generation/lead_source/add",
 *     "canonical" = "/admin/config/lead_generation/lead_source/{lead_source}",
 *     "edit-form" = "/admin/config/lead_generation/lead_source/{lead_source}/edit",
 *     "delete-form" = "/admin/config/lead_generation/lead_source/{lead_source}/delete",
 *   },
 *   field_ui_base_route = "entity.lead_source.settings",
 * )
 */
class LeadSource extends ContentEntityBase implements LeadSourceInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['name'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Lead Source Name'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('view', [
        'label' => 'hidden',
        'type' => 'string',
        'weight' => -5,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', TRUE);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Author'))
      ->setDescription(t('The user ID of the author of the lead source entity.'))
      ->setSetting('target_type', 'user')
      ->setDefaultValueCallback(static::class . '::getCurrentUserId')
      ->setRequired(TRUE)
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'entity_reference_label',
        'weight' => 0,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 0,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ]);

    $fields['sellers_json'] = BaseFieldDefinition::create('file')
      ->setLabel(t('Upload sellers.json'))
      ->setDescription(t('Upload the sellers.json file.'))
      ->setSettings([
        'file_extensions' => 'json',
        'uri_scheme' => 'private',
        'file_directory' => 'lead_sources',
      ])
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'file',
        'weight' => 0,
      ])
      ->setDisplayOptions('form', [
        'label' => 'above',
        'type' => 'file_generic',
        'weight' => 0,
        'settings' => [
          'file_extensions' => 'json',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['limit'] = BaseFieldDefinition::create('integer')
      ->setLabel(t('Limit'))
      ->setDescription(t('Number of leads to extract'))
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'number',
        'weight' => -3,
      ])
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => -3,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Created'))
      ->setDescription(t('The time that the lead source was created.'))
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'timestamp',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('form', [
        'type' => 'datetime_timestamp',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('view', TRUE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Changed'))
      ->setDescription(t('The time that the entity was last updated.'));
    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  public function label() {
    return $this->get('name')->value;
  }

  /**
   * {@inheritdoc}
   */
  public function getName() {
    return $this->label();
  }

  /**
   * Default value callback for the uid field.
   */
  public static function getCurrentUserId() {
    return [\Drupal::currentUser()->id()];
  }

}
