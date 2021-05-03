<?php


namespace Src\Service;


use DateTime;
use InvalidArgumentException;

class FileCache
{
    private string $root;
    private string $domain;
    private string $prefix;
    private $time_life;

    /**
     * FileCache constructor.
     *
     * @param null $options
     */
    public function __construct($options = null)
    {
        if (!isset($options['root'])) {
            throw new InvalidArgumentException("Аргумент root не задан!");
        }

        if (!isset($options['domain'])) {
            throw new InvalidArgumentException("Аргумент domain не задан!");
        }

        $this->root = $options['root'];
        $this->domain = $options['domain'];
        $this->prefix = isset($options['prefix']) ? $options['prefix'] : 'cache';
        $this->time_life = isset($options['time_life']) ? $options['time_life'] : 86400;

        if (!is_dir($this->root)) {
            mkdir($this->root);
        }

        // Удаляю тухлый кеш
        $this->deleteExpiredFiles();
    }

    /**
     * Автоматически удаляет старые файлы кеша
     */
    private function deleteExpiredFiles()
    {
        $currentDateTime = new DateTime();
        foreach (scandir($this->root, SCANDIR_SORT_NONE) as $item) {
            if (in_array($item, ['.', '..'])) {
                continue;
            }

            $filename = realpath(sprintf("%s/%s", $this->root, $item));

            if (!file_exists($filename)) {
                return;
            }

            // Время последнего доступа + время жизни файла кеша.
            $fileLifeDateTime = new DateTime();
            $fileLifeDateTime->setTimestamp(filemtime($filename) + $this->time_life);

            if ($currentDateTime->getTimestamp() > $fileLifeDateTime->getTimestamp()) {
                unlink($filename);
            }
        }
    }

    /**
     * Вернёт true если файл в кеше присутствует
     *
     * @param string $name
     *
     * @return bool
     */
    public function isStored(string $name): bool
    {
        return is_file(realpath(sprintf("%s/%s", $this->root, $name)));
    }

    /**
     * Строит URL к файлу с учётом параметра prefix
     *
     * @param string $name
     *
     * @return string
     */
    public function resolve(string $name): string
    {
        return sprintf("%s/%s/%s", $this->domain, $this->prefix, $name);
    }

    public function getFile(string $name): string
    {
        return realpath(sprintf("%s/%s", $this->root, $name));
    }

    /**
     * @param string $name
     * @param        $content
     */
    public function store(string $name, $content)
    {
        file_put_contents(sprintf("%s/%s", $this->root, $name), $content);
    }
}