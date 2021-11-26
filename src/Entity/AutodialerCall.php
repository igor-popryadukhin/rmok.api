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
     * @ORM\Column(type="integer", options={"default": "0"})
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

}