<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Tests;

use Mockery as m;
use Paysera\CheckoutSdk\CheckoutFacadeFactory;
use Paysera\CheckoutSdk\Entity\Request\PaymentCallbackValidationRequest;
use Paysera\CheckoutSdk\Exception\ProviderException;
use RuntimeException;
use WebToPay_Sign_SS4SignChecker;
use WebToPay_WebClient;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CallbackSignatureTest extends AbstractCase
{
    private const PROJECT_ID = 123;
    private const KEY_LIST_URL = 'https://www.paysera.com/download/callback-signing-keys.json';
    private const PUBLIC_KEY_URL = 'https://www.paysera.com/download/public.key';
    private const KEY_ID = 'test-2026-12';

    public function testSs4SignedCallbackIsAccepted(): void
    {
        $this->requireLibraryWithSs4();
        $key = $this->createKey(3072);
        $this->serveUrls([self::KEY_LIST_URL => $this->keyList($key)]);
        $data = $this->encodeCallbackData();

        $response = (new CheckoutFacadeFactory())->create()->getPaymentCallbackValidatedData(
            $this->createRequest($data)
                ->setSs4($this->sign($data, $key, OPENSSL_ALGO_SHA256))
                ->setSs4Kid(self::KEY_ID)
        );

        $this->assertSame(
            [self::PROJECT_ID, 77, 1],
            [$response->getProjectId(), $response->getOrder()->getOrderId(), $response->getStatus()]
        );
    }

    public function testCallbackWithoutSs4IsRefused(): void
    {
        $this->requireLibraryWithSs4();
        $key = $this->createKey(3072);
        $legacyKey = $this->createKey(2048);
        $this->serveUrls([
            self::KEY_LIST_URL => $this->keyList($key),
            self::PUBLIC_KEY_URL => $this->publicKey($legacyKey),
        ]);
        $data = $this->encodeCallbackData();

        try {
            (new CheckoutFacadeFactory())->create()->getPaymentCallbackValidatedData(
                $this->createRequest($data)->setSs3($this->sign($data, $legacyKey, OPENSSL_ALGO_SHA256))
            );
            $this->fail('A callback without ss4 was accepted');
        } catch (ProviderException $exception) {
            $this->assertStringContainsString('ss4', $exception->getPrevious()->getMessage());
        }
    }

    public function testLegacySs3StillVerifiesOnLibraryWithoutSs4(): void
    {
        if (class_exists(WebToPay_Sign_SS4SignChecker::class)) {
            $this->markTestSkipped('webtopay/libwebtopay 4.0.0 or newer accepts only ss4');
        }
        $legacyKey = $this->createKey(2048);
        $this->serveUrls([self::PUBLIC_KEY_URL => $this->publicKey($legacyKey)]);
        $data = $this->encodeCallbackData();

        $response = (new CheckoutFacadeFactory())->create()->getPaymentCallbackValidatedData(
            $this->createRequest($data)
                ->setSs3($this->sign($data, $legacyKey, OPENSSL_ALGO_SHA256))
                ->setSs4('ignored')
                ->setSs4Kid(self::KEY_ID)
        );

        $this->assertSame(77, $response->getOrder()->getOrderId());
    }

    private function requireLibraryWithSs4(): void
    {
        if (!class_exists(WebToPay_Sign_SS4SignChecker::class)) {
            $this->markTestSkipped('webtopay/libwebtopay 4.0.0 or newer is not installed');
        }
    }

    /**
     * @param array<string, string> $responsesByUrl
     */
    private function serveUrls(array $responsesByUrl): void
    {
        m::mock('overload:' . WebToPay_WebClient::class)
            ->shouldReceive('get', 'getKeyMaterial')
            ->andReturnUsing(static function (string $url) use ($responsesByUrl): string {
                if (!isset($responsesByUrl[$url])) {
                    throw new RuntimeException('Unexpected URL ' . $url);
                }

                return $responsesByUrl[$url];
            });
    }

    private function createRequest(string $data): PaymentCallbackValidationRequest
    {
        return new PaymentCallbackValidationRequest(self::PROJECT_ID, 'password', $data);
    }

    private function encodeCallbackData(): string
    {
        return $this->encodeBase64(http_build_query([
            'projectid' => self::PROJECT_ID,
            'orderid' => 77,
            'amount' => 1000,
            'currency' => 'EUR',
            'status' => 1,
        ]));
    }

    /**
     * @return resource|\OpenSSLAsymmetricKey
     */
    private function createKey(int $bits)
    {
        return openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => $bits]);
    }

    /**
     * @param resource|\OpenSSLAsymmetricKey $key
     */
    private function publicKey($key): string
    {
        return openssl_pkey_get_details($key)['key'];
    }

    /**
     * @param resource|\OpenSSLAsymmetricKey $key
     */
    private function keyList($key): string
    {
        return json_encode(['keys' => [['kid' => self::KEY_ID, 'alg' => 'RS256', 'public_key' => $this->publicKey($key)]]]);
    }

    /**
     * @param resource|\OpenSSLAsymmetricKey $key
     */
    private function sign(string $data, $key, int $algorithm): string
    {
        openssl_sign($data, $signature, $key, $algorithm);

        return $this->encodeBase64($signature);
    }

    private function encodeBase64(string $text): string
    {
        return strtr(base64_encode($text), ['+' => '-', '/' => '_']);
    }
}
