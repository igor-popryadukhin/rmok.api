<?php

namespace Src\Component\CommandBus\Command\User;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Удаляет параметры конфигурации подключения к АТС.
 *
 * UserPBXConfigGet
 */
class UserPBXConfigDelete extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input): JsonResponse
    {
        $targetUser = $this->getRepository(Entity\User::class)->find($input->getParameter("user_id"));

        $pbxConfig = $targetUser->getPbxConfig();

        if (!$pbxConfig instanceof Entity\UserPBXConfig) {
            throw new NotFoundException("There are no parameters for connecting to the PBX.");
        }

        $this->getEntityManager()->remove($pbxConfig);
        $this->getEntityManager()->flush();

        return $this->json([
            "message" => "Successfully"
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "user_id" => [
                        new Assert\Required(),
                        new Assert\Positive()
                    ]]
            ));
    }
}