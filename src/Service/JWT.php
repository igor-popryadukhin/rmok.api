<?php


namespace App\Service;


use Exception;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\Core\JWK;
use Jose\Component\Signature\Algorithm\HS256;
use Jose\Component\Signature\Algorithm\HS512;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\JWSVerifier;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Jose\Component\Signature\Serializer\JWSSerializerManager;

class JWT
{

    private $payload = null;
    private $nbf = null;
    private $exp = null;
    private string $alg = "HS512";
    private int $jwt_exp = 7200;
    private AlgorithmManager $algorithmManager;
    private string $jwt_key = "MDRiNGY0MmU1NTkwNGUxYjgzM2UwNzdiZTQ0M2EwODA";
    private JWSVerifier $jwsVerifier;
    private JWSSerializerManager $serializerManager;

    /**
     * JWT constructor.
     * @param int $jwt_exp
     */
    public function __construct(int $jwt_exp = 3600)
    {
        $this->jwt_exp = $jwt_exp;
        $this->algorithmManager = new AlgorithmManager([new HS512(), new HS256()]);
        $this->jwsVerifier = new JWSVerifier($this->algorithmManager);
        $this->serializerManager = new JWSSerializerManager([new CompactSerializer()]);
    }

    /**
     * @param array $payload
     * @return string
     */
    public function makeAccessToken(array $payload)
    {
        $iat = time();
        $nbf = $iat;
        $exp = $iat + ($this->jwt_exp);

        $this->exp = $exp;

        $payload_custom = json_encode(array_merge([
            "iat" => $iat,
            "nbf" => $nbf,
            "exp" => $exp
        ], $payload));

        $jwk = $this->makeJWK($payload_custom);

        $jwsBuilder = new JWSBuilder($this->algorithmManager);
        $jws = $jwsBuilder
            ->create()
            ->withPayload($payload_custom)
            ->addSignature($jwk, ["alg" => $this->alg])
            ->build();

        $serializer = new CompactSerializer();
        return $serializer->serialize($jws, 0);
    }

    /**
     * @param string $token
     * @return bool
     */
    public function verification(string $token): bool
    {
        try {
            $jws = $this->serializerManager->unserialize($token);
            $payload = json_decode($jws->getPayload(), true);

            $jwk = new JWK([
                "kty" => "oct",
                "k" => base64_encode($this->jwt_key . $jws->getPayload()),
            ]);

            $verifierResult = $this->jwsVerifier->verifyWithKey($jws, $jwk, 0);

            if ($verifierResult) {
                if (time() < $payload["nbf"]) {
                    return false;
                }

                $this->exp = $payload["exp"];
                $this->payload = $payload;

                return true;
            } else {
                return false;
            }
        } catch (Exception $exception) {
            // todo: Write to log
            return false;
        }
    }

    /**
     * @param $payload
     * @return JWK
     */
    private function makeJWK($payload)
    {
        return new JWK([
            "kty" => "oct",
            "k" => base64_encode($this->jwt_key . $payload),
        ]);
    }

    /**
     * @return integer
     * @throws Exception
     */
    public function getExp()
    {
        if (is_null($this->exp)) {
            throw new Exception("First call the function verification() or makeAccessToken()");
        }
        return $this->exp;
    }

    /**
     * @return int
     */
    public function getJwtExp(): int
    {
        return $this->jwt_exp;
    }

    /**
     * @return bool
     * @throws Exception
     */
    public function isExpired(): bool
    {
        if (is_null($this->exp)) {
            throw new Exception("First call the function verification(access_token) or makeAccessToken()");
        }

        if (time() > $this->exp) {
            return true;
        }

        return false;
    }

    /**
     * @return null
     * @throws Exception
     */
    public function getPayload()
    {
        if (is_null($this->payload)) {
            throw new Exception("First call the function verification(access_token) or makeAccessToken()");
        }
        return $this->payload;
    }
}
