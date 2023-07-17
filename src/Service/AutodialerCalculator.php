<?php

namespace App\Service;

use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Entity;
use Doctrine\Common\Collections\Criteria;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCalculator
{
    /**
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    public function calculate(Entity\Autodialer $autodialer)
    {
        $this->recalculationCalls($autodialer);
        $this->recalculationOfThePercentageOfCompleted($autodialer);
    }

    /**
     * Перерасчёт процента завершённых.
     *
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function recalculationOfThePercentageOfCompleted(Entity\Autodialer $autodialer)
    {
        // Перерасчёт процента завершённых
        $numberOfComplete = $autodialer->getCalls()
            ->matching(
                Criteria::create()
                ->andWhere(Criteria::expr()->eq('progress', CallStateProgressType::COMPLETE))
            )->count();
        $autodialer->setCompletedCasesPercentage(($numberOfComplete / $autodialer->getCalls()->count()) * 100);
    }

    /**
     * Перерасчёт количества контактов в автодозвоне.
     *
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return void
     */
    private function recalculationCalls(Entity\Autodialer $autodialer)
    {
        $autodialer->setContactsCount($autodialer->getCalls()->count());
    }
}
