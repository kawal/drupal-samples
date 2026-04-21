<?php

namespace Drupal\acme_nfl\Entity;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\Core\Entity\EntityPublishedInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface for defining NFL Team entities.
 *
 * @ingroup acme_nfl
 */
interface NflTeamInterface extends ContentEntityInterface, EntityChangedInterface, EntityPublishedInterface, EntityOwnerInterface {

  /**
   * Add get/set methods for your configuration properties here.
   */

  /**
   * Gets the NFL Team name.
   *
   * @return string
   *   Name of the NFL Team.
   */
  public function getName();

  /**
   * Sets the NFL Team name.
   *
   * @param string $name
   *   The NFL Team name.
   *
   * @return \Drupal\acme_nfl\Entity\NflTeamInterface
   *   The called NFL Team entity.
   */
  public function setName($name);

  /**
   * Gets the NFL Team creation timestamp.
   *
   * @return int
   *   Creation timestamp of the NFL Team.
   */
  public function getCreatedTime();

  /**
   * Sets the NFL Team creation timestamp.
   *
   * @param int $timestamp
   *   The NFL Team creation timestamp.
   *
   * @return \Drupal\acme_nfl\Entity\NflTeamInterface
   *   The called NFL Team entity.
   */
  public function setCreatedTime($timestamp);

}
