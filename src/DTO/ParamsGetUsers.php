<?php

namespace Src\DTO;

/**
 *
 */
class ParamsGetUsers extends DataTransferObject
{
    public string $q = "";
    public int $project_id = 0;
    public int $user_group_id = 0;
}