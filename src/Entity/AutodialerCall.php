<?php

namespace Src\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Src\Repository\AutodialerCallRepository;

/**
 * Журнал автообзвона.
 *
 * @ORM\Entity(repositoryClass=AutodialerCallRepository::class)
 * @ORM\Table(name="autodialer_calls")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCall
{
    /**
     *
     * @var int|null
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="bigint")
     */
    private ?int $id;

    /**
     * Параметр автообзвона
     *
     * @var \Src\Entity\AutodialerParams|null
     * @ORM\ManyToOne(targetEntity="AutodialerParams")
     */
    private ?AutodialerParams $params;

    /**
     * Контакт
     *
     * @var \Src\Entity\Contact|null
     * @ORM\ManyToOne(targetEntity="Contact")
     */
    private ?Contact $contact;

    /**
     * Номер телефона на который будет совершён вызов
     *
     * @ORM\Column(type="string")
     */
    private ?string $number;

    /**
     * Приоритет
     *
     * @ORM\Column(type="integer", options={"default": "1"})
     */
    private ?int $priority = 0;

    /**
     * Время совершения вызова.
     *
     * @ORM\Column(type="datetime", nullable=true)
     */
    private ?DateTime $called_at = null;

    /**
     * Дата и время создания записи
     *
     * @var \DateTime
     * @ORM\Column(type="datetime")
     */
    private ?DateTime $created_at;

    /**
     * Название канала для вызова
     * Например: @to-mts, @to-beeline и т.п. Можно вычислять на основе
     * номера тел.
     *
     * @ORM\Column(type="string")
     */
    private ?string $channel;

    /**
     * Расширение для использования (требуется Context и Priority)
     *
     * @ORM\Column(type="string")
     */
    private ?string $exten;

    /**
     * Контекст для использования (требуется Exten и Priority)
     *
     * @ORM\Column(type="string", options={"default": "to-operator"})
     */
    private ?string $context;

    /**
     * Позволяет запускать произвольное приложение, даже если оно не задано жестко в диалплане
     * Список приложений: https://gist.github.com/mmarqueti/3660258
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $application;

    /**
     * Данные для использования (требуется Application)
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $data;

    /**
     * Caller ID позволяет получить номер вызывающего абонента
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $callerID;

    /**
     * Переменные в плане набора Asterisk
     *
     * @ORM\Column(type="string", nullable=true)
     */
    private ?string $variable;

    /**
     * Код счета, применяется в CDR Asterisk
     *
     * @ORM\Column(type="integer", nullable=true)
     */
    private ?int $account;

    /**
     * @param \Src\Entity\AutodialerParams $params
     * @param \Src\Entity\Contact          $contact
     * @param string                       $number
     */
    public function __construct(AutodialerParams $params, Contact $contact, string $number)
    {
        $this->params = $params;
        $this->contact = $contact;
        $this->number = $number;
        $this->created_at = new DateTime();
    }

    /**
     * @return int|null
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return \Src\Entity\Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param \Src\Entity\Contact|null $contact
     *
     * @return AutodialerCall
     */
    public function setContact(?Contact $contact): AutodialerCall
    {
        $this->contact = $contact;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getNumber(): ?string
    {
        return $this->number;
    }

    /**
     * @param string|null $number
     *
     * @return AutodialerCall
     */
    public function setNumber(?string $number): AutodialerCall
    {
        $this->number = $number;
        return $this;
    }

    /**
     * @return int|null
     */
    public function getPriority(): ?int
    {
        return $this->priority;
    }

    /**
     * @param int|null $priority
     *
     * @return AutodialerCall
     */
    public function setPriority(?int $priority): AutodialerCall
    {
        $this->priority = $priority;
        return $this;
    }

    /**
     * @return \DateTime|null
     */
    public function getCalledAt(): ?DateTime
    {
        return $this->called_at;
    }

    /**
     * @param \DateTime|null $called_at
     *
     * @return AutodialerCall
     */
    public function setCalledAt(?DateTime $called_at): AutodialerCall
    {
        $this->called_at = $called_at;
        return $this;
    }

    /**
     * @return \DateTime|null
     */
    public function getCreatedAt(): ?DateTime
    {
        return $this->created_at;
    }

    /**
     * @return \Src\Entity\AutodialerParams|null
     */
    public function getParams(): ?AutodialerParams
    {
        return $this->params;
    }

    /**
     * @return string|null
     */
    public function getChannel(): ?string
    {
        return $this->channel;
    }

    /**
     * @param string|null $channel
     */
    public function setChannel(?string $channel): void
    {
        $this->channel = $channel;
    }

    /**
     * @return string|null
     */
    public function getExten(): ?string
    {
        return $this->exten;
    }

    /**
     * @param string|null $exten
     */
    public function setExten(?string $exten): void
    {
        $this->exten = $exten;
    }

    /**
     * @return string|null
     */
    public function getContext(): ?string
    {
        return $this->context;
    }

    /**
     * @param string|null $context
     */
    public function setContext(?string $context): void
    {
        $this->context = $context;
    }

    /**
     * @return string|null
     */
    public function getApplication(): ?string
    {
        return $this->application;
    }

    /**
     * @param string|null $application
     */
    public function setApplication(?string $application): void
    {
        $this->application = $application;
    }

    /**
     * @return string|null
     */
    public function getData(): ?string
    {
        return $this->data;
    }

    /**
     * @param string|null $data
     */
    public function setData(?string $data): void
    {
        $this->data = $data;
    }

    /**
     * @return int|null
     */
    public function getCallerID(): ?int
    {
        return $this->callerID;
    }

    /**
     * @param int|null $callerID
     */
    public function setCallerID(?int $callerID): void
    {
        $this->callerID = $callerID;
    }

    /**
     * @return string|null
     */
    public function getVariable(): ?string
    {
        return $this->variable;
    }

    /**
     * @param string|null $variable
     */
    public function setVariable(?string $variable): void
    {
        $this->variable = $variable;
    }

    /**
     * @return int|null
     */
    public function getAccount(): ?int
    {
        return $this->account;
    }

    /**
     * @param int|null $account
     */
    public function setAccount(?int $account): void
    {
        $this->account = $account;
    }
}
