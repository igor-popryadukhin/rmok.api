<?php


namespace Src\Controller\Open;


use Doctrine\ORM\EntityManagerInterface;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Signature\Algorithm\HS256;
use Jose\Component\Signature\Algorithm\HS512;
use Src\Entity\OrganizationApp;
use Src\Entity\User;
use Src\Exception\Http\UnauthorizedException;
use Src\Repository\OrganizationAppRepository;
use Src\Repository\UserRepository;
use Src\Service\JWT;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class AccountController
 * @package Src\Controller\App
 * @Route("/auth")
 */
class AuthController extends AbstractController
{
    private EntityManagerInterface $em;
    private NormalizerInterface $normalizer;
    private AlgorithmManager $algorithmManager;

    /**
     * AuthorizationController constructor.
     * @param EntityManagerInterface $em
     * @param NormalizerInterface $normalizer
     */
    public function __construct(EntityManagerInterface $em, NormalizerInterface $normalizer)
    {
        $this->em = $em;
        $this->normalizer = $normalizer;
        $this->algorithmManager = new AlgorithmManager([new HS512(), new HS256()]);
    }

	/**
	 * @Route()
	 * @param Request $request
	 * @param JWT $JWT
	 * @param OrganizationAppRepository $organizationAppRepository
	 * @return JsonResponse
	 * @throws UnauthorizedException
	 */
    public function authorization(Request $request, JWT $JWT, OrganizationAppRepository $organizationAppRepository)
    {
        $organizationApp = $organizationAppRepository->findOneBy(["client_id" => $request->get("client_id")]);

        if (!$organizationApp instanceof OrganizationApp) {
            throw new UnauthorizedException("User is not found", "user_not_found");
        }

        $password_hash = $organizationApp->getId();
        $password = $request->get("password");

        if (password_verify($password, $password_hash)) {

            $access_token = $JWT->makeAccessToken([
                "organization_id" => $organizationApp->getId()
            ]);

            // make refresh token
            $refresh_token = $this->makeRefreshToken($access_token);
            $organizationApp->setRefreshToken($refresh_token);

            $this->em->flush();

            return $this->json([
                "access_token" => $access_token,
                "expires_in" => $JWT->getJwtExp(),
                "token_type" => "Bearer",
                "refresh_token" => $refresh_token
            ]);
        } else {
            throw new UnauthorizedException("Incorrect login or password", "invalid_client");
        }

    }


    /**
     * @Route(
     *     path="/authorization/refresh-token",
     *     methods={"POST"}
     * )
     * @param Request $request
     * @param JWT $JWT
     * @param UserRepository $userRepository
     * @return JsonResponse
     * @throws UnauthorizedException
     */
    public function refreshToken(Request $request, JWT $JWT, UserRepository $userRepository)
    {
        $user = $userRepository->findOneBy(["refresh_token" => $request->get("refresh_token")]);

        if (!$user instanceof User) {
            throw new UnauthorizedException("User is not found", "user_not_found");
        }

        $access_token = $JWT->makeAccessToken([
            "user_id" => $user->getId(),
            "login" => $user->getLogin()
        ]);

        // make refresh token
        $refresh_token = $this->makeRefreshToken($access_token);
        $user->setRefreshToken($refresh_token);

        $this->em->flush();

        return $this->json([
            "access_token" => $access_token,
            "expires_in" => $JWT->getJwtExp(),
            "token_type" => "Bearer",
            "refresh_token" => $refresh_token
        ]);
    }


    /**
     * @param $token
     * @return string
     */
    private function makeRefreshToken(string $token)
    {
        return sha1(uniqid("", true) . $token);
    }
}
