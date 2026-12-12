<?php

declare(strict_types=1);

namespace App\Services\Authentication\Utils;

use App\Models\User;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

final class PasskeyWebAuthn
{
    private SerializerInterface $serializer;

    private CeremonyStepManagerFactory $ceremonies;

    private string $rpId;

    public function __construct()
    {
        $rpId = config('passkeys.rp_id');
        $origins = config('passkeys.origins');
        abort_unless(is_string($rpId) && $rpId !== '' && is_array($origins) && count($origins) > 0, 503);
        $this->rpId = $rpId;
        $attestations = new AttestationStatementSupportManager();
        $attestations->add(new NoneAttestationStatementSupport());
        $this->serializer = (new WebauthnSerializerFactory($attestations))->create();
        $this->ceremonies = new CeremonyStepManagerFactory();
        $this->ceremonies->setAttestationStatementSupportManager($attestations);
        $this->ceremonies->setAllowedOrigins($origins);
    }

    public function registrationOptions(User $user): string
    {
        $options = PublicKeyCredentialCreationOptions::create(
            PublicKeyCredentialRpEntity::create(config('passkeys.rp_name'), $this->rpId),
            PublicKeyCredentialUserEntity::create($user->email, $user->id, $user->name),
            random_bytes(32),
            [PublicKeyCredentialParameters::create('public-key', -7), PublicKeyCredentialParameters::create('public-key', -257)],
            AuthenticatorSelectionCriteria::create(null, 'required', 'required'),
            'none',
        );
        $options->timeout = 300000;

        return $this->serializer->serialize($options, 'json');
    }

    public function authenticationOptions(): string
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32), $this->rpId, [], 'required', 300000);

        return $this->serializer->serialize($options, 'json');
    }

    public function credential(array $input): PublicKeyCredential
    {
        return $this->serializer->deserialize(json_encode($input, JSON_THROW_ON_ERROR), PublicKeyCredential::class, 'json');
    }

    public function register(PublicKeyCredential $credential, string $options): CredentialRecord
    {
        if (! $credential->response instanceof AuthenticatorAttestationResponse) {
            throw new \InvalidArgumentException('Invalid attestation.');
        }
        $creation = $this->serializer->deserialize($options, PublicKeyCredentialCreationOptions::class, 'json');

        return AuthenticatorAttestationResponseValidator::create($this->ceremonies->creationCeremony())
            ->check($credential->response, $creation, $this->rpId);
    }

    public function authenticate(PublicKeyCredential $credential, string $options, string $stored): CredentialRecord
    {
        if (! $credential->response instanceof AuthenticatorAssertionResponse) {
            throw new \InvalidArgumentException('Invalid assertion.');
        }
        $record = $this->serializer->deserialize($stored, CredentialRecord::class, 'json');
        $request = $this->serializer->deserialize($options, PublicKeyCredentialRequestOptions::class, 'json');

        return AuthenticatorAssertionResponseValidator::create($this->ceremonies->requestCeremony())
            ->check($record, $credential->response, $request, $this->rpId, null);
    }

    public function serialize(CredentialRecord $record): string
    {
        return $this->serializer->serialize($record, 'json');
    }
}
