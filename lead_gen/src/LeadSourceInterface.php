<?php

namespace Drupal\lead_gen;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;

/**
 * Provides an interface defining a experience entity type.
 */
interface LeadSourceInterface extends ContentEntityInterface, EntityChangedInterface {

}
