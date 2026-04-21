<?php

namespace Drupal\lead_gen\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for the lead source entity edit forms.
 */
class LeadSourceForm extends ContentEntityForm {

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
        $this->messenger()->addStatus($this->t('New lead source %label has been created.', $message_arguments));
        $this->logger('lead_gen')->notice('Created new lead source %label', $logger_arguments);
        break;

      case SAVED_UPDATED:
        $this->messenger()->addStatus($this->t('The lead source %label has been updated.', $message_arguments));
        $this->logger('cineriddle_data')->notice('Updated lead source %label.', $logger_arguments);
        break;
    }

    $form_state->setRedirect('entity.lead_source.collection');

    return $result;
  }

}
