<?php


namespace Src\Message;


use Doctrine\Common\Collections\ArrayCollection;

class ExportContact
{
    private int $originator;
    private string $uploadDir;
    private string $fileExt;
    private array $params;

    /**
     * @param ArrayCollection $data
     * @param array           $params
     * @param string          $uploadDir
     * @param string          $fileExt
     * @param int             $originator
     */
    public function __construct(array $params, string $uploadDir, string $fileExt, int $originator)
    {
        $this->uploadDir = $uploadDir;
        $this->originator = $originator;
        $this->fileExt = $fileExt;
        $this->params = $params;
    }

    /**
     * @return int
     */
    public function getOriginator(): int
    {
        return $this->originator;
    }

    /**
     * @return string
     */
    public function getFileExt(): string
    {
        return $this->fileExt;
    }

    /**
     * @return string
     */
    public function getUploadDir(): string
    {
        return $this->uploadDir;
    }

    /**
     * @return array
     */
    public function getParams(): array
    {
        return $this->params;
    }
}
