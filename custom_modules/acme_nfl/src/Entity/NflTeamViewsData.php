<?php

namespace Drupal\acme_nfl\Entity;

use Drupal\views\EntityViewsData;

/**
 * Provides Views data for NFL Team entities.
 */
class NflTeamViewsData extends EntityViewsData {

  /**
   * {@inheritdoc}
   */
  public function getViewsData() {
    $data = parent::getViewsData();

    // Additional information for Views integration, such as table joins, can be
    // put here.
    return $data;
  }

}
