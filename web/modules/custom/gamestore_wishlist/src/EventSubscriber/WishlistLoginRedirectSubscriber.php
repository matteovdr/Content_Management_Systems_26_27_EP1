<?php

namespace Drupal\gamestore_wishlist\EventSubscriber;

use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

class WishlistLoginRedirectSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  public function __construct(
    protected AccountInterface $currentUser,
    protected MessengerInterface $messenger,
  ) {}

  public static function getSubscribedEvents(): array {
    return [KernelEvents::EXCEPTION => ['onException', 75]];
  }

  public function onException(ExceptionEvent $event): void {
    if (!$event->getThrowable() instanceof AccessDeniedHttpException
      || $this->currentUser->isAuthenticated()
      || $event->getRequest()->attributes->get('_route') !== 'gamestore_wishlist.list') {
      return;
    }

    $this->messenger->addStatus($this->t('Log in om je wishlist te bekijken. Nog geen account? Dan kan je er gratis een aanmaken.'));
    $login = Url::fromRoute('user.login', [], ['query' => ['destination' => '/wishlist']]);
    $event->setResponse(new RedirectResponse($login->toString()));
  }

}
