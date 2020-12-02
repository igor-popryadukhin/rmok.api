<?php
namespace Src\Validator\ConstrainsScheme;

use Symfony\Component\Validator\Constraints as Assert;

class GetUsersScheme
{

    /**
     * @var string
     *
     * @Assert\Type("string")
     * @Assert\NotBlank

     */
    public $projectId;

    /**
     * @var string
     *
     * @Assert\Type("string")
     * @Assert\NotBlank
     */
    public $organizationId;


}