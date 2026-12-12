<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;

final class PasskeyAuthenticator
{
    private OpenSSLAsymmetricKey $key;

    private string $id;

    public function __construct(private string $userId)
    {
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $this->id = random_bytes(32);
    }

    public function registration(array $options, bool $verified = true, string $origin = 'https://shop.example.test'): array
    {
        $rsa = openssl_pkey_get_details($this->key)['rsa'];
        $key = MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(3))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-257))
            ->add(NegativeIntegerObject::create(-1), ByteStringObject::create($rsa['n']))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create($rsa['e']));
        $flags = $verified ? 0x45 : 0x41;
        $authData = hash('sha256', 'example.test', true).chr($flags).pack('N', 0)
            .str_repeat("\0", 16).pack('n', strlen($this->id)).$this->id.(string) $key;
        $attestation = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authData));

        return $this->credential([
            'clientDataJSON' => $this->encode($this->clientData('webauthn.create', $options['challenge'], $origin)),
            'attestationObject' => $this->encode((string) $attestation),
        ]);
    }

    public function assertion(array $options, int $counter, bool $verified = true, string $origin = 'https://shop.example.test'): array
    {
        $client = $this->clientData('webauthn.get', $options['challenge'], $origin);
        $authData = hash('sha256', 'example.test', true).chr($verified ? 0x05 : 0x01).pack('N', $counter);
        openssl_sign($authData.hash('sha256', $client, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => $this->encode($client),
            'authenticatorData' => $this->encode($authData),
            'signature' => $this->encode($signature),
            'userHandle' => $this->encode($this->userId),
        ]);
    }

    private function credential(array $response): array
    {
        return ['id' => $this->encode($this->id), 'rawId' => $this->encode($this->id), 'type' => 'public-key', 'response' => $response];
    }

    private function clientData(string $type, string $challenge, string $origin): string
    {
        return json_encode(compact('type', 'challenge', 'origin'), JSON_THROW_ON_ERROR);
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
