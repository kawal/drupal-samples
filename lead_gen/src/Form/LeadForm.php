<?php

namespace Drupal\lead_gen\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for the lead entity edit forms.
 */
class LeadForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    $route_match = $this->getRouteMatch();
    if ($route_match->getRouteName() == 'entity.lead.add_form' || $route_match->getRouteName() == 'entity.lead.edit_form') {
      // Get the lead source ID from the URL path.
      $lead_source_id = $route_match->getParameter('lead_source');
      $entity_helper = \Drupal::service('lead_gen.entity_helper');
      $lead_sources = $entity_helper->getLeadSources(['id' => $lead_source_id]);
      if ($lead_source = reset($lead_sources)) {
        $form['lead_source']['widget'][0]['target_id']['#default_value'] = $lead_source;
        $form['lead_source']['widget'][0]['target_id']['#disabled'] = TRUE;
      }
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    $result = parent::save($form, $form_state);

    $entity = $this->getEntity();

    $message_arguments = ['%label' => $entity->toLink()->toString()];
    $logger_arguments = [
      '%label' => $entity->label(),
      'link' => $entity->toLink($this->t('View'))->toString(),
    ];

    switch ($result) {
      case SAVED_NEW:
        $this->messenger()->addStatus($this->t('New lead %label has been created.', $message_arguments));
        $this->logger('lead_gen')->notice('Created new lead %label', $logger_arguments);
        break;

      case SAVED_UPDATED:
        $this->messenger()->addStatus($this->t('The lead %label has been updated.', $message_arguments));
        $this->logger('cineriddle_data')->notice('Updated lead %label.', $logger_arguments);
        break;
    }

    $form_state->setRedirect('entity.lead.collection', [
      'lead_source' => $entity->lead_source->target_id,
    ]);

    return $result;
  }

}
