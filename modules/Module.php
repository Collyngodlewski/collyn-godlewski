<?php

namespace modules;

use Craft;
use craft\contactform\events\SendEvent;
use craft\contactform\Mailer;
use yii\base\Event;
use yii\base\Module as BaseModule;

/**
 * Site module
 *
 * - Registers the `setup/*` console commands used to scaffold the content model.
 * - Adds a lightweight honeypot check to the Contact Form plugin.
 */
class Module extends BaseModule
{
    /** Name of the hidden form input bots tend to fill in. */
    public const HONEYPOT_FIELD = 'website_url';

    public function init(): void
    {
        Craft::setAlias('@modules', __DIR__);

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'modules\\console\\controllers';
        }

        parent::init();

        if (class_exists(Mailer::class)) {
            Event::on(Mailer::class, Mailer::EVENT_BEFORE_SEND, function (SendEvent $event) {
                $value = Craft::$app->getRequest()->getBodyParam(self::HONEYPOT_FIELD);
                if (!empty($value)) {
                    $event->isSpam = true;
                }
            });
        }
    }
}
