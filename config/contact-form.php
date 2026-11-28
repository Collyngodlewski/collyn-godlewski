<?php
/**
 * Contact Form plugin settings
 * @link https://github.com/craftcms/contact-form
 */

use craft\helpers\App;

return [
    // Where contact form submissions are delivered.
    'toEmail' => App::env('CONTACT_FORM_TO_EMAIL'),
    'prependSubject' => 'Portfolio enquiry: ',
    'prependSender' => '',
    'allowAttachments' => false,
    'successFlashMessage' => 'Your message has been sent.',
];
