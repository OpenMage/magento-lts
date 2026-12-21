<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Helper;

use Mage_Core_Model_Email_Template;
use Override;

/**
 * An email template that renders the message body as the real one does, but records it instead of sending it.
 * It can replace the default template's text, to stand in for a custom template copied from an older default.
 */
final class PaymentFailedEmailTemplateFixture extends Mage_Core_Model_Email_Template
{
    public static ?string $templateText = null;

    /**
     * @var list<string>
     */
    public static array $bodies = [];

    #[Override]
    public function loadDefault($templateId, $locale = null)
    {
        parent::loadDefault($templateId, $locale);
        if (self::$templateText !== null) {
            $this->setTemplateText(self::$templateText);
        }

        return $this;
    }

    /**
     * @param array<mixed>|string      $email
     * @param null|array<mixed>|string $name
     * @param array<mixed>             $variables
     */
    #[Override]
    public function send($email, $name = null, array $variables = [])
    {
        $variables['email'] = $email;
        $variables['name'] = $name;
        $this->setUseAbsoluteLinks(true);
        self::$bodies[] = $this->getProcessedTemplate($variables);
        return true;
    }
}
