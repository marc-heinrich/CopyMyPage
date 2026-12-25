<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use RuntimeException;

final class TestMailer
{
    public function __construct(private readonly MailerFactoryInterface $factory)
    {
    }

    /** The caller passes only the approved mailbox, never an address from a booking. */
    public function prepare(string $address, array $message): Mail
    {
        if (!TestApproval::validAddress($address)) {
            throw new RuntimeException('Invalid test mailbox.');
        }
        $mail = $this->factory->createMailer();
        if (!$mail instanceof Mail || $mail->Mailer !== 'smtp' || !in_array($mail->SMTPSecure, ['tls', 'ssl'], true)
            || $mail->Host === '' || !TestApproval::validAddress($mail->From)
            || $mail->getToAddresses() || $mail->getCcAddresses() || $mail->getBccAddresses()
            || $mail->getAllRecipientAddresses() || $mail->getAttachments() || $mail->getCustomHeaders()
        ) {
            throw new RuntimeException('SMTP setup unavailable.');
        }

        // Joomla Mail::Send may retry without automatic TLS. A test handoff must be attempted only once.
        $mail->SMTPAutoTLS = false;
        $mail->SMTPDebug = 0;
        $mail->SMTPKeepAlive = false;
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isHtml(true);
        $mail->setSubject('[TEST] ' . $message['subject']);
        $mail->setBody($message['html']);
        $mail->AltBody = $message['text'];
        foreach ($message['parts'] as $cid => $image) {
            if (!$mail->addStringEmbeddedImage($image['bytes'], $cid, '', 'base64', 'image/' . $image['type'])) {
                throw new RuntimeException('Image attachment failed.');
            }
        }
        if (!$mail->addAddress($address)) {
            throw new RuntimeException('Test recipient rejected.');
        }

        return $mail;
    }

    public static function checkRecipient(Mail $mail, string $address): void
    {
        if ($mail->getToAddresses() !== [[$address, '']] || $mail->getCcAddresses() || $mail->getBccAddresses()
            || $mail->getAllRecipientAddresses() !== [strtolower($address) => true]
            || $mail->getCustomHeaders() || $mail->Mailer !== 'smtp' || $mail->SMTPAutoTLS || $mail->SMTPDebug !== 0
        ) {
            throw new RuntimeException('Unexpected mail envelope.');
        }
    }
}
