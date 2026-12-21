<?php

namespace Splicewire\Beam\Accounts\Tests\Fixtures;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * A software WebAuthn authenticator: one ES256 key pair that answers creation and request options the way a browser's
 * `navigator.credentials` does, so a test drives laravel/passkeys' REAL `StorePasskey` and `VerifyPasskey` (attestation
 * and assertion checked by web-auth/webauthn-lib) instead of mocking them. Attestation format "none"; user presence and
 * user verification are both asserted. Options arrive in `WebAuthn::toBrowserArray()` shape, as a client receives them.
 */
final class SoftwareAuthenticator
{
    private const FLAG_UP = 0x01;

    private const FLAG_UV = 0x04;

    private const FLAG_AT = 0x40;

    private function __construct(
        private readonly OpenSSLAsymmetricKey $key,
        public readonly string $credentialId,
        private ?string $userHandle,
        private int $signCount,
        private readonly string $origin,
    ) {}

    public static function create(string $origin = 'http://localhost'): self
    {
        // PHP 8.4 checks private_key_bits even for EC keys and reads 0 when no openssl.cnf supplies it; the curve
        // still decides the key, so the bits only have to clear the floor.
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1', 'private_key_bits' => 384])
            ?: throw new RuntimeException('openssl could not generate a P-256 key');

        return new self($key, random_bytes(32), null, 0, $origin);
    }

    /** @param  array{private_key_pem: string, credential_id: string, user_handle: ?string, sign_count: int}  $fixture */
    public static function fromFixture(array $fixture, string $origin = 'http://localhost'): self
    {
        $key = openssl_pkey_get_private($fixture['private_key_pem'])
            ?: throw new RuntimeException('fixture private key does not load');

        return new self(
            $key,
            self::decode($fixture['credential_id']),
            $fixture['user_handle'] === null ? null : self::decode($fixture['user_handle']),
            (int) $fixture['sign_count'],
            $origin,
        );
    }

    /** @return array{private_key_pem: string, credential_id: string, user_handle: ?string, sign_count: int} */
    public function toFixture(): array
    {
        openssl_pkey_export($this->key, $pem);

        return [
            'private_key_pem' => $pem,
            'credential_id' => self::encode($this->credentialId),
            'user_handle' => $this->userHandle === null ? null : self::encode($this->userHandle),
            'sign_count' => $this->signCount,
        ];
    }

    public function userHandle(): ?string
    {
        return $this->userHandle;
    }

    /**
     * Answer creation options with an attestation credential, as the browser posts it back.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function register(array $options): array
    {
        $this->userHandle = self::decode($options['user']['id']);
        $rpId = $options['rp']['id'] ?? parse_url($this->origin, PHP_URL_HOST);

        $attestedCredentialData = str_repeat("\x00", 16) // AAGUID: none
            .pack('n', strlen($this->credentialId)).$this->credentialId
            .$this->coseKey();
        $authenticatorData = $this->authenticatorData($rpId, self::FLAG_UP | self::FLAG_UV | self::FLAG_AT).$attestedCredentialData;

        $attestationObject = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authenticatorData));

        return $this->credential([
            'clientDataJSON' => self::encode($this->clientData('webauthn.create', $options['challenge'])),
            'attestationObject' => self::encode((string) $attestationObject),
            'transports' => ['internal'],
        ]);
    }

    /**
     * Answer request options with an assertion credential, as the browser posts it back.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function assert(array $options): array
    {
        $rpId = $options['rpId'] ?? parse_url($this->origin, PHP_URL_HOST);
        $this->signCount++;

        $authenticatorData = $this->authenticatorData($rpId, self::FLAG_UP | self::FLAG_UV);
        $clientData = $this->clientData('webauthn.get', $options['challenge']);
        openssl_sign($authenticatorData.hash('sha256', $clientData, true), $signature, $this->key, OPENSSL_ALGO_SHA256)
            || throw new RuntimeException('openssl could not sign the assertion');

        return $this->credential([
            'clientDataJSON' => self::encode($clientData),
            'authenticatorData' => self::encode($authenticatorData),
            'signature' => self::encode($signature),
            'userHandle' => $this->userHandle === null ? null : self::encode($this->userHandle),
        ]);
    }

    /** @param  array<string, mixed>  $response */
    private function credential(array $response): array
    {
        $id = self::encode($this->credentialId);

        return ['id' => $id, 'rawId' => $id, 'type' => 'public-key', 'response' => $response, 'clientExtensionResults' => []];
    }

    private function authenticatorData(string $rpId, int $flags): string
    {
        return hash('sha256', $rpId, true).chr($flags).pack('N', $this->signCount);
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode([
            'type' => $type,
            'challenge' => self::encode(self::decode($challenge)),
            'origin' => $this->origin,
            'crossOrigin' => false,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** The credential public key as a COSE_Key: EC2, ES256, P-256. */
    private function coseKey(): string
    {
        $ec = openssl_pkey_get_details($this->key)['ec'];

        return (string) MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create(str_pad($ec['x'], 32, "\x00", STR_PAD_LEFT)))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create(str_pad($ec['y'], 32, "\x00", STR_PAD_LEFT)));
    }

    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function decode(string $value): string
    {
        $value = strtr($value, '-_', '+/');

        return base64_decode($value.str_repeat('=', (4 - strlen($value) % 4) % 4), true)
            ?: throw new RuntimeException('not base64');
    }
}
