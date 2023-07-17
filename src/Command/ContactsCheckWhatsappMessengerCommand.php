<?php

namespace App\Command;

use App\DBAL\ContactDetailsType;
use App\Entity\Contact;
use App\Entity\ContactDetails;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsCheckWhatsappMessengerCommand extends Command
{
    /**
     * MakeUser constructor.
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private HttpClientInterface $httpClient
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this
            ->setName('app:contacts:detect-whatsapp')
            ->setDescription('')
            ->setHelp('')
            ->setHidden(false);
    }

    /**
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $iterator = $this->getContacts(50);

        $criteria = Criteria::create()
            ->andWhere(Criteria::expr()
                ->eq('type', ContactDetailsType::PHONE));

        while ($iterator->valid()) {
            /** @var Contact $contact */
            $contact = $iterator->current();

            /** @var ContactDetails $contactDetail */
            $contactDetail = $contact->getContactDetails()
                ->matching($criteria)->first();

            $output->writeln('');
            $output->write(sprintf('Проверяю номер %s ', $contactDetail->getValue()));

            $result = $this->detectWhatsapp($contactDetail->getValue());

            if ($result['numberExists']) {
                $output->write('true');
                $contactDetailWhatsApp = new ContactDetails(
                    $contact,
                    ContactDetailsType::WHATSAPP,
                    $result['id']['_serialized']
                );
                $contactDetailWhatsApp->setLabel('WhatsApp');

                $this->entityManager->persist($contactDetailWhatsApp);
                $contact->getContactDetails()->add($contactDetailWhatsApp);

                $this->entityManager->flush();
            } else {
                $output->write('false');
            }

            sleep(5);

            $iterator->next();
        }

        return 0;
    }

    private function getContacts(int $limit): iterable
    {
        $expb = $this->entityManager->createQueryBuilder();

        return $this->entityManager
            ->createQueryBuilder()
            ->select('c')
            ->distinct()
            ->from(Contact::class, 'c')
            ->andWhere($expb->expr()
                ->not($expb->expr()
                    ->exists($this->entityManager
                        ->createQueryBuilder()
                        ->select('cc.id')
                        ->from(Contact::class, 'cc')
                        ->leftJoin('cc.contact_details', 'ccd')
                        ->andWhere('cc.id = c.id')
                        ->andWhere($expb->expr()
                            ->in('ccd.type', ':ccd_types'))
                        ->getQuery()->getDQL())))
            ->setParameters([
                'ccd_types' => [
                    ContactDetailsType::convert(ContactDetailsType::WHATSAPP, 'db'),
                ],
            ])
            ->setMaxResults($limit)
            ->getQuery()
            ->toIterable();
    }

    /**
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     * @throws TransportExceptionInterface
     */
    private function detectWhatsapp(string $number): mixed
    {
        $number = str_replace('+', '', $number);

        $response = $this->httpClient
            ->request(
                'GET',
                "https://whatsapp.ms.rmok.tech/contacts/$number@c.us"
            );

        return $response->getContent();
    }
}
