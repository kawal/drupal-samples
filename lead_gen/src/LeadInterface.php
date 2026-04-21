<?php

namespace Drupal\lead_gen;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;

/**
 * Provides an interface defining a lead entity type.
 */
interface LeadInterface extends ContentEntityInterface, EntityChangedInterface {

}
