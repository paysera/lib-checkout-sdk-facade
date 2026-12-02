<?php

declare(strict_types=1);

namespace Paysera\CheckoutSdk\Tests\Provider\WebToPay\Adapter;

use Paysera\CheckoutSdk\Entity\Request\PaymentCallbackValidationRequest;
use Paysera\CheckoutSdk\Provider\WebToPay\Adapter\PaymentCallbackValidationRequestNormalizer;
use Paysera\CheckoutSdk\Tests\AbstractCase;

class PaymentCallbackValidationRequestNormalizerTest extends AbstractCase
{
    protected ?PaymentCallbackValidationRequestNormalizer $normalizer = null;

    public function mockeryTestSetUp(): void
    {
        parent::mockeryTestSetUp();

        $this->normalizer = $this->container->get(PaymentCallbackValidationRequestNormalizer::class);
    }

    public function testNormalize(): void
    {
        $data = $this->normalizer->normalize($this->getRequest());

        $this->assertEquals(
            [
                'data' => 'data',
                'ss1' => 'ss1',
                'ss2' => 'ss2',
                'ss3' => 'ss3',
                'ss4' => 'ss4',
                'ss4_kid' => 'kid',
            ],
            $data
        );
    }

    public function testNormalizeWithEmptyFields(): void
    {
        $request = $this->getRequest()
            ->setSs2(null)
            ->setSs3(null)
            ->setSs4(null)
            ->setSs4Kid(null);

        $data = $this->normalizer->normalize($request);

        $this->assertEquals(
            [
                'data' => 'data',
                'ss1' => 'ss1',
            ],
            $data
        );
    }

    protected function getRequest(): PaymentCallbackValidationRequest
    {
        $request = new PaymentCallbackValidationRequest(1, 'password', 'data');

        return $request->setSs1('ss1')
            ->setSs2('ss2')
            ->setSs3('ss3')
            ->setSs4('ss4')
            ->setSs4Kid('kid');
    }
}
