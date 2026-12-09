<?php
/**
 * Created by PhpStorm.
 * User: cyecize
 * Date: 9/13/2018
 * Time: 11:27 PM
 */

namespace AppBundle\Service;


use AppBundle\Constants\Config;
use AppBundle\Contracts\ILogDbManager;
use AppBundle\Contracts\IMailSenderManager;
use AppBundle\Util\YamlParser;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailSenderManager implements IMailSenderManager
{
    private const LOG_LOCATION = "MailSender";
    private const MAIL_FAIL_FORMAT = "Mail failed!, subject: %s  receiver: %s";

    /**
     * @var MailerInterface
     */
    private $mailer;

    /**
     * @var ILogDbManager
     */
    private $logger;

    /**
     * @var string
     */
    private $senderEmail;

    public function __construct(MailerInterface $mailer, ILogDbManager $logDb)
    {
        $this->mailer = $mailer;
        $this->logger = $logDb;
        $this->senderEmail = YamlParser::getMailerUsername() ?: 'noreply@jesterous.net';
    }

    /**
     * @param string $subject
     * @param string $message
     * @param string $receiver
     */
    public function sendText(string $subject, string $message, string $receiver): void
    {
        $email = (new Email())
            ->subject($subject)
            ->from(new Address($this->senderEmail, Config::MAILER_SENDER_NAME))
            ->to($receiver)
            ->text($message);
        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->log(self::LOG_LOCATION, sprintf(self::MAIL_FAIL_FORMAT, $subject, $receiver));
        }
    }

    /**
     * @param string $subject
     * @param $content
     * @param string $receiver
     */
    public function sendHtml(string $subject, $content, string $receiver): void
    {
        $email = (new Email())
            ->subject($subject)
            ->from(new Address($this->senderEmail, Config::MAILER_SENDER_NAME))
            ->to($receiver)
            ->html((string) $content);
        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->log(self::LOG_LOCATION, sprintf(self::MAIL_FAIL_FORMAT, $subject, $receiver));
        }
    }

}