<?php

namespace App\Support;

use DomainException;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class CurrencyFormatter
{
    public function preferredCurrency(): string
    {
        $currency = strtoupper(data_get(Auth::user()?->preferences, 'currency', 'LOCAL'));

        return array_key_exists($currency, config('currencies.usd_rates')) ? $currency : 'LOCAL';
    }

    public function displayCurrency(string $propertyCurrency): string
    {
        $preferredCurrency = $this->preferredCurrency();

        return $preferredCurrency === 'LOCAL' ? strtoupper($propertyCurrency) : $preferredCurrency;
    }

    public function convert(float|int|string $amount, string $sourceCurrency, ?string $targetCurrency = null): float
    {
        $rates = config('currencies.usd_rates');
        $sourceCurrency = strtoupper($sourceCurrency);
        $targetCurrency = strtoupper($targetCurrency ?? $this->displayCurrency($sourceCurrency));

        if (! isset($rates[$sourceCurrency], $rates[$targetCurrency])) {
            throw new DomainException("Currency conversion is not configured for {$sourceCurrency} to {$targetCurrency}.");
        }

        return round((float) $amount / $rates[$sourceCurrency] * $rates[$targetCurrency], 2);
    }

    public function format(float|int|string $amount, string $sourceCurrency): string
    {
        $targetCurrency = $this->displayCurrency($sourceCurrency);

        return $targetCurrency.' '.number_format($this->convert($amount, $sourceCurrency, $targetCurrency));
    }

    /**
     * @return array{0: string, 1: array<int, float|string>}
     */
    public function sqlPriceExpression(string $column, string $targetCurrency): array
    {
        if (! preg_match('/^[a-z_]+\.[a-z_]+$/i', $column)) {
            throw new InvalidArgumentException('The price column must be a qualified database column.');
        }

        $rates = config('currencies.usd_rates');
        $targetCurrency = strtoupper($targetCurrency);

        if (! isset($rates[$targetCurrency])) {
            throw new DomainException("Currency conversion is not configured for {$targetCurrency}.");
        }

        $bindings = [];
        $case = 'CASE properties.currency ';

        foreach ($rates as $currency => $rate) {
            $case .= 'WHEN ? THEN ? ';
            $bindings[] = $currency;
            $bindings[] = $rate;
        }

        $case .= 'ELSE NULL END';
        $bindings[] = $rates[$targetCurrency];

        return ["({$column} / ({$case}) * ?)", $bindings];
    }
}
