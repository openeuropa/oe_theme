<?php

declare(strict_types=1);

namespace Drupal\oe_theme_content_entity_venue\Plugin\ExtraField\Display;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\extra_field\Plugin\ExtraFieldDisplayFormattedBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Extra field displaying the venue information.
 *
 * @ExtraFieldDisplay(
 *   id = "oe_theme_content_entity_venue_info",
 *   label = @Translation("Venue information"),
 *   bundles = {
 *     "oe_venue.oe_default",
 *   },
 *   visible = true
 * )
 */
class VenueInfoExtraField extends ExtraFieldDisplayFormattedBase implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * VenueInfoExtraField constructor.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getLabel() {
    return $this->t('Venue information');
  }

  /**
   * {@inheritdoc}
   */
  public function viewElements(ContentEntityInterface $entity) {
    // Each element is rendered on its own line, as a field item, so they need
    // to be numerically indexed.
    $build = [];
    if (!$entity->get('oe_address')->isEmpty()) {
      $build[] = $this->buildAddress($entity);
    }
    elseif (!$entity->get('oe_room')->isEmpty()) {
      $build[] = ['#plain_text' => $entity->get('oe_room')->value];
    }
    if (!$entity->get('oe_capacity')->isEmpty()) {
      $build[] = [
        '#type' => 'inline_template',
        '#template' => "{{ 'Venue capacity'|t }}: {{ capacity }}",
        '#context' => [
          'capacity' => $entity->get('oe_capacity')->value,
        ],
      ];
    }
    $this->isEmpty = empty($build);

    return $build;
  }

  /**
   * Get the venue inline address, including the room.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   Venue entity.
   *
   * @return array
   *   Renderable array.
   */
  protected function buildAddress(ContentEntityInterface $entity): array {
    // Render the room as the last street line of a cloned venue, so that the
    // address format places it before the postal code and locality.
    $venue = clone $entity;
    if (!$venue->get('oe_room')->isEmpty()) {
      $address = $venue->get('oe_address')->first();
      $address->set('address_line3', implode(', ', array_filter([$address->address_line3, $venue->get('oe_room')->value])));
    }

    return $this->entityTypeManager->getViewBuilder($venue->getEntityTypeId())->viewField($venue->get('oe_address'), [
      'type' => 'oe_theme_helper_address_inline',
      'settings' => [
        'delimiter' => ', ',
      ],
    ])[0];
  }

}
