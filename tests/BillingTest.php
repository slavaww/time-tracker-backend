<?php

declare(strict_types=1);

namespace App\Tests;

final class BillingTest extends ApiTestCase
{
    public function testPaymentProfileAndClientBillingFields(): void
    {
        $this->createUser('dev@example.com', 'password1');
        $token = $this->login('dev@example.com', 'password1');

        $profile = $this->api('POST', '/api/payment_profiles', $token, [
            'label' => 'Sole proprietor',
            'legalName' => 'Dev Person',
            'iban' => 'UA123',
            'isDefault' => true,
        ]);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        $profileId = $this->resourceId($profile);

        $client = $this->api('POST', '/api/clients', $token, [
            'name' => 'Acme',
            'hourlyRateAmount' => '80.00',
            'currency' => 'EUR',
            'freeHoursPerMonth' => '2.00',
            'billingLegalName' => 'Acme LLC',
            'billingEmail' => 'billing@acme.test',
            'paymentProfile' => '/api/payment_profiles/'.$profileId,
        ]);
        self::assertSame(201, $this->client->getResponse()->getStatusCode(), (string) $this->client->getResponse()->getContent());
        self::assertSame('80.00', $client['hourlyRateAmount']);
        self::assertSame('EUR', $client['currency']);
        self::assertSame('Acme LLC', $client['billingLegalName']);
    }
}
