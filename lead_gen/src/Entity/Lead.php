<?php

namespace Drupal\lead_gen\Entity;

use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\lead_gen\LeadInterface;
use Drupal\user\EntityOwnerTrait;

/**
 * Defines the lead entity class.
 *
 * @ContentEntityType(
 *   id = "lead",
 *   label = @Translation("Lead"),
 *   label_collection = @Translation("Leads"),
 *   label_singular = @Translation("Lead"),
 *   label_plural = @Translation("Leads"),
 *   label_count = @PluralTranslation(
 *     singular = "@count lead",
 *     plural = "@count leads",
 *   ),
 *   handlers = {
 *     "list_builder" = "Drupal\lead_gen\LeadListBuilder",
 *     "views_data" = "Drupal\views\EntityViewsData",
 *     "form" = {
 *       "add" = "Drupal\lead_gen\Form\LeadForm",
 *       "edit" = "Drupal\lead_gen\Form\LeadForm",
 *       "delete" = "Drupal\Core\Entity\ContentEntityDeleteForm",
 *     },
 *     "route_provider" = {
 *       "html" = "Drupal\Core\Entity\Routing\AdminHtmlRouteProvider",
 *     }
 *   },
 *   base_table = "lead",
 *   admin_permission = "administer leads",
 *   entity_keys = {
 *     "id" = "id",
 *     "uuid" = "uuid",
 *     "owner" = "uid",
 *     "lead_source" = "lead_source",
 *   },
 *   links = {
 *     "add-form" = "/admin/config/lead_generation/lead_source/{lead_source}/lead/add",
 *     "canonical" = "/admin/config/lead_generation/lead_source/{lead_source}/lead/{lead}",
 *     "edit-form" = "/admin/config/lead_generation/lead_source/{lead_source}/lead/{lead}/edit",
 *     "delete-form" = "/admin/config/lead_generation/lead_source/{lead_source}/lead/{lead}/delete",
 *   },
 *   field_ui_base_route = "entity.lead.settings",
 * )
 */
class Lead extends ContentEntityBase implements LeadInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['name'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Lead Name'))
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

    $fields['lead_source'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Lead Source'))
      ->setDescription(t('The parent lead source for this lead.'))
      ->setSetting('target_type', 'lead_source')
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'entity_reference_label',
        'weight' => -4,
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -4,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Author'))
      ->setDescription(t('The user ID of the author of the Lead entity.'))
      ->setSetting('target_type', 'user')
      ->setDefaultValueCallback(static::class . '::getCurrentUserId')
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'entity_reference_label',
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => 0,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ]);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Authored on'))
      ->setDescription(t('The time that the lead was created.'))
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
      ->setDescription(t('The time the lead was last edited.'));

    return $fields;
  }

  /**
   * {@inheritdoc}
   */
  protected function urlRouteParameters($rel) {
    $uri_route_parameters = [];

    $uri_route_parameters['lead'] = $this->id();
    $uri_route_parameters['lead_source'] = $this->getLeadSourceId();

    return $uri_route_parameters;
  }

  /**
   * {@inheritdoc}
   */
  public function label() {
    return $this->get('name')->value;
  }

  /**
   * Get lead name.
   */
  public function getName() {
    return $this->label();
  }

  /**
   * Gets the lead source ID.
   */
  public function getLeadSourceId() {
    return $this->get('lead_source')->target_id;
  }

  /**
   * Default value callback for the uid field.
   */
  public static function getCurrentUserId() {
    return [\Drupal::currentUser()->id()];
  }

}
