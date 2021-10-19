<?php

namespace Src\Component\Daemonizable;

use InvalidArgumentException;
use LogicException;
use Src\Component\Daemonizable\Exception\DaemonCommandException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
abstract class DaemonCommand extends Command
{
    public const DEFAULT_TIMEOUT = 5;

    private $code;
    private $timeout;
    private $returnCode;
    private $shutdownRequested;
    private $lastUsage;
    private $lastPeakUsage;

    /**
     * @param string|null $name
     */
    public function __construct(string $name = null)
    {
        // Construct our context
        $this->shutdownRequested = false;
        $this->setTimeout(static::DEFAULT_TIMEOUT);
        $this->returnCode = 0;
        $this->lastUsage = 0;
        $this->lastPeakUsage = 0;

        // Construct parent context (also calls configure)
        parent::__construct($name);

        // Merge our options
        $this->addOption('run-once',
            null,
            InputOption::VALUE_NONE,
            'Выполнить один раз.'
        );
        $this->addOption('detect-leaks',
            null,
            InputOption::VALUE_NONE,
            'Показать информацию о потреблении памяти'
        );

        // Установите наш цикл как исполняемый код
        parent::setCode([$this, 'loop']);
    }

    /**
     * @param \Symfony\Component\Console\Input\InputInterface   $input
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     *
     * @return int
     * @throws \Exception
     */
    public function run(InputInterface $input, OutputInterface $output): int
    {
        // Add the signal handler
        if (function_exists('pcntl_signal')) {
            // Enable async signals for fast signal processing
            try {
                pcntl_async_signals(true);
            } catch (Throwable $e) {
                declare(ticks=1);
            }

            pcntl_signal(SIGTERM, [$this, 'handleSignal']);
            pcntl_signal(SIGINT, [$this, 'handleSignal']);
        }

        // And now run the command
        return parent::run($input, $output);
    }

    /**
     * Handle process signals.
     *
     * @param int $signal The signal code to handle
     */
    public function handleSignal(int $signal): void
    {
        switch ($signal) {
            // Shutdown signals
            case SIGTERM:
            case SIGINT:
                $this->shutdown();
                break;
        }
    }

    /**
     * The big endless loop and management of signals/shutdown etc.
     *
     * @param InputInterface $input An InputInterface instance
     * @param OutputInterface $output An OutputInterface instance
     *
     * @return integer The command exit code
     *
     * @throws \Exception
     */
    protected function loop(InputInterface $input, OutputInterface $output)
    {
        try {
            $this->starting($input, $output);

            do {
                // Старт итерации.
                $this->startIteration($input, $output);

                // Выполнить команду
                $this->execute($input, $output);

                // Завершить текущую итерацию
                $this->finishIteration($input, $output);

                // Запросить выключение, если нужно запустить только один раз
                if ((bool)$input->getOption('run-once')) {
                    $this->shutdown();
                }

                // Print memory report if requested
                if ((bool)$input->getOption('detect-leaks')) {
                    // Получить информацию о памяти
                    $peak = $this->getMemoryInfo(true);
                    $curr = $this->getMemoryInfo(false);

                    // Распечатать отчет
                    $output->writeln('== ИСПОЛЬЗОВАНИЕ ПАМЯТИ ==');
                    $output->writeln(sprintf('Пик: %.02f KByte <%s>%s (%.03f %%)</%s>', $peak['amount'] / 1024,
                        $peak['statusType'], $peak['statusDescription'], $peak['diffPercentage'], $peak['statusType']));
                    $output->writeln(sprintf('Текущий.: %.02f KByte <%s>%s (%.03f %%)</%s>', $curr['amount'] / 1024,
                        $curr['statusType'], $curr['statusDescription'], $curr['diffPercentage'], $curr['statusType']));
                    $output->writeln('');

                    // Удалить переменные, чтобы предотвратить использование памяти
                    unset($peak, $curr);
                }

                // Спать некоторое время, обратите внимание, что сон будет прерван сигналом
                if (!$this->shutdownRequested) {
                    usleep($this->timeout);
                }
            } while (! $this->shutdownRequested);
        } catch (DaemonCommandException $ignore) {
        }

        // Вызов финального метода
        $this->finalize($input, $output);

        return $this->returnCode;
    }

    /**
     * Called before first execute
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function starting(InputInterface $input, OutputInterface $output): void
    {
    }

    /**
     * Called before each iteration
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function startIteration(InputInterface $input, OutputInterface $output): void
    {
    }

    /**
     * Called after each iteration
     * @param InputInterface $input
     * @param OutputInterface $output
     */
    protected function finishIteration(InputInterface $input, OutputInterface $output): void
    {
    }

    /**
     * Get information about the current memory usage
     *
     * @param bool True for peak usage, false for current usage
     *
     * @return array
     */
    private function getMemoryInfo(bool $peak = false): array
    {
        $lastUsage = ($peak) ? $this->lastPeakUsage : $this->lastUsage;
        $info['amount'] = ($peak) ? memory_get_peak_usage() : memory_get_usage();
        $info['diff'] = $info['amount'] - $lastUsage;
        $info['diffPercentage'] = ($lastUsage == 0) ? 0 : $info['diff'] / ($lastUsage / 100);
        $info['statusDescription'] = 'stable';
        $info['statusType'] = 'info';

        if ($info['diff'] > 0) {
            $info['statusDescription'] = 'increasing';
            $info['statusType'] = 'error';
        } else {
            if ($info['diff'] < 0) {
                $info['statusDescription'] = 'decreasing';
                $info['statusType'] = 'comment';
            }
        }

        // Update last usage variables
        if ($peak) {
            $this->lastPeakUsage = $info['amount'];
        } else {
            $this->lastUsage = $info['amount'];
        }

        return $info;
    }

    /**
     * @param callable $code
     *
     * @return $this|\Src\Component\Daemonizable\DaemonCommand
     */
    public function setCode(callable $code)
    {
        // Exact copy of our parent
        // Makes sure we can access to call it every iteration
        if (! is_callable($code)) {
            throw new InvalidArgumentException('Invalid callable provided to Command::setCode.');
        }

        $this->code = $code;

        return $this;
    }

    /**
     * Execution logic.
     *
     * This method will be called on every iteration. Try to keep it fast, process
     * only one unit every iteration. If one unit is to inefficient (due networking for
     * example), process small batches and call the throwExceptionOnShutdown whenever you can.
     * This prevents unexpected kills of the process and makes shutdown fast.
     *
     * @param InputInterface $input An InputInterface instance
     * @param OutputInterface $output An OutputInterface instance
     *
     * @return int 0 if everything went fine, or an exit code
     *
     * @throws LogicException When this abstract method is not implemented
     * @see    setCode()
     */
    protected function  execute(InputInterface $input, OutputInterface $output)
    {
        return parent::execute($input, $output);
    }

    /**
     * Set the timeout of this command.
     *
     * @param int|float $timeout Timeout between two iterations in seconds
     *
     * @return Command The current instance
     *
     * @throws \InvalidArgumentException
     */
    public function setTimeout(float $timeout)
    {
        if ($timeout < 0) {
            throw new InvalidArgumentException('Invalid timeout provided to Command::setTimeout.');
        }

        $this->timeout = (int) (1000000 * $timeout);

        return $this;
    }

    /**
     * Get the timeout of this command.
     *
     * @return float Timeout between two iterations in seconds
     */
    public function getTimeout(): float
    {
        return ($this->timeout / 1000000);
    }

    /**
     * Set the return code of this command.
     *
     * @param int 0 if everything went fine, or an error code
     *
     * @return Command The current instance
     *
     * @throws \InvalidArgumentException
     */
    public function setReturnCode(int $returnCode)
    {
        if ($returnCode < 0) {
            throw new InvalidArgumentException('Invalid returnCode provided to Command::setReturnCode.');
        }

        $this->returnCode = $returnCode;

        return $this;
    }

    /**
     * Get the return code of this command.
     *
     * @return int 0 if everything went fine, or an error code
     */
    public function getReturnCode(): int
    {
        return $this->returnCode;
    }

    /**
     * Instruct the command to end the endless loop gracefully.
     *
     * This will finish the current iteration and give the command a chance
     * to cleanup.
     *
     * @return Command The current instance
     */
    public function shutdown()
    {
        $this->shutdownRequested = true;

        return $this;
    }

    /**
     * Проверяет, запрошено ли завершение работы, и выдает исключение, если да.
     *
     * Может использоваться для (добровольного) выхода из цикла выполнения во время выполнения,
     * используйте это, если выполнение кода выполнения занимает довольно много времени в точке,
     * где вы все еще можете выйти, не повредив какие-либо данные.
     *
     * @return Command The current instance
     *
     * @throws \Src\Component\Daemonizable\Exception\DaemonCommandException
     */
    protected function throwExceptionOnShutdown(): Command
    {
        // Убедитесь, что все сигналы обрабатываются
        if (function_exists('pcntl_signal_dispatch')) {
            pcntl_signal_dispatch();
        }

        if ($this->shutdownRequested) {
            throw new DaemonCommandException('Volunteered to break out of the EndlessCommand runloop because a shutdown is requested.');
        }

        return $this;
    }

    /**
     * Вызывается при завершении работы после завершения последней итерации.
     *
     * Используйте это, чтобы произвести некоторую очистку, но делайте это быстро.
     * Если вы потратите слишком много времени, и мы должны выйти из-за изменения сигнала,
     * процесс будет остановлен! Это аналог initialize().
     *
     * @param InputInterface $input An InputInterface instance
     * @param OutputInterface $output An OutputInterface instance, will be a NullOutput if the verbose is not set
     */
    protected function finalize(InputInterface $input, OutputInterface $output): void
    {
    }
}