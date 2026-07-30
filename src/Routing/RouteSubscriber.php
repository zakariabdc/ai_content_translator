<?php

namespace Drupal\ai_content_translator\Routing;

use Drupal\Core\Routing\RouteSubscriberBase;
use Drupal\Core\Routing\RoutingEvents;
use Symfony\Component\Routing\RouteCollection;

/**
 * Points the node translations overview at our extended controller.
 */
class RouteSubscriber extends RouteSubscriberBase {

  /**
   * {@inheritdoc}
   */
  protected function alterRoutes(RouteCollection $collection) {
    if ($route = $collection->get('entity.node.content_translation_overview')) {
      $route->setDefault('_controller', '\Drupal\ai_content_translator\Controller\TranslationOverviewController::overview');
    }
  }

  /**
   * {@inheritdoc}
   *
   * Run after content_translation (priority -210), which is what actually adds
   * the overview route to the collection.
   */
  public static function getSubscribedEvents(): array {
    $events[RoutingEvents::ALTER] = ['onAlterRoutes', -220];
    return $events;
  }

}
