<?php

namespace Elcreator\aIMage\Services;

use Elcreator\aIMage\Gateway\Client;
use Elcreator\aIMage\Gateway\Connect;
use Elcreator\aIMage\Gateway\GatewayException;
use Elcreator\aIMage\Support\Config;

/**
 * What the gateway says about the money behind the key: the balance, whether it is
 * low, this key's own cap, and where the person tops up.
 *
 * `GET /account` is cheap and free, and the page only asks on load, so nothing is
 * cached. A failure is never an error for the page: the balance is a courtesy, and a
 * gateway that is down must not hide the workbench - the answer is simply null.
 *
 * One failure is told apart: the gateway refusing the key itself (deleted, rotated or
 * restricted there). Nothing here can work until the site is connected again.
 */
final class Account
{
    public function __construct(private readonly Actor $actor, private readonly ?Client $client = null)
    {
    }

    /**
     * `account` is null when it cannot be read; `key_rejected` is the gateway's own
     * explanation when the reason is the key, null otherwise.
     *
     * @return array{account: array{balance_eur:?float, low_balance:bool, threshold_eur:?float, cap_eur:?float,
     *               spent_eur:?float, period:?string, resets_at:?string, models_limited:bool, top_up_url:string}|null, key_rejected: ?string}
     */
    public function state(): array
    {
        $client = $this->client ?? $this->actor->client();
        if ($client === null) {
            return ['account' => null, 'key_rejected' => null];
        }

        try {
            return ['account' => self::normalise($client->account()), 'key_rejected' => null];
        } catch (GatewayException $e) {
            return ['account' => null, 'key_rejected' => $e->isAuthFailure() ? $e->getMessage() : null];
        }
    }

    /** The gateway's camelCase answer in the page's shape; a missing top-up link falls back to the profile. */
    public static function normalise(array $raw): array
    {
        $key = is_array($raw['key'] ?? null) ? $raw['key'] : [];
        $number = static fn ($v): ?float => is_numeric($v) ? (float) $v : null;
        $text = static fn ($v): ?string => is_string($v) && $v !== '' ? $v : null;

        return [
            'balance_eur' => $number($raw['balanceEur'] ?? null),
            'low_balance' => (bool) ($raw['lowBalance'] ?? false),
            'threshold_eur' => $number($raw['lowBalanceThresholdEur'] ?? null),
            'cap_eur' => $number($key['capEur'] ?? null),
            'spent_eur' => $number($key['spentEur'] ?? null),
            'period' => $text($key['period'] ?? null),
            'resets_at' => $text($key['resetsAt'] ?? null),
            // Some vendors allow their models in our plugins but not over a general API, so the
            // gateway offers a key made by hand fewer of them than one from Connect.
            'models_limited' => array_key_exists('app', $key) && $key['app'] !== Connect::APP,
            'top_up_url' => $text($raw['topUpUrl'] ?? null) ?? self::fallbackTopUpUrl(),
        ];
    }

    /** Where to pay when the gateway did not say: the profile of the gateway's own site. */
    public static function fallbackTopUpUrl(): string
    {
        return Config::gatewaySiteUrl() . '/profile';
    }
}
