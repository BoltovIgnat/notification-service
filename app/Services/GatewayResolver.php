<?php

namespace App\Services;

use App\Contracts\NotificationGatewayInterface;
use App\Enums\NotificationChannel;
use App\Gateways\EmailGateway;
use App\Gateways\SmsGateway;
use InvalidArgumentException;

class GatewayResolver
{
    /** @var NotificationGatewayInterface[] */
    private array $gateways;

    public function __construct()
    {
        $this->gateways = [
            new SmsGateway,
            new EmailGateway,
        ];
    }

    public function resolve(NotificationChannel $channel): NotificationGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->supports($channel)) {
                return $gateway;
            }
        }

        throw new InvalidArgumentException("No gateway for channel: {$channel->value}");
    }
}
