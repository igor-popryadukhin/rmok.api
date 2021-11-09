<?php

namespace Src\Component\Autodialer;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Autodialer implements AutodialerInterface
{
    private AutodialerInterface $mode;

    /**
     * @param \Src\Component\Autodialer\AutodialerInterface $mode
     */
    public function __construct(AutodialerInterface $mode)
    {
        $this->mode = $mode;
    }

    /**
     * @param \Src\Component\Autodialer\AutodialerInterface $mode
     *
     * @return void
     */
    public function setMode(AutodialerInterface $mode): void
    {
        $this->mode = $mode;
    }

    /**
     * @param mixed $data
     *
     * @return void
     */
    public function execute(mixed $data): void
    {
        $this->mode->execute($data);
    }

    /**
     * @return \Src\Component\Autodialer\AutodialerInterface
     */
    public function getMode(): AutodialerInterface
    {
        return $this->mode;
    }
}