<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Service;

use TechMate\Module\CurrencyRate\Exception\ApiException;
use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;

class NbpCurrencyRateApiClient implements CurrencyRateApiClientInterface
{
    private const BASE_URL = 'https://api.nbp.pl/api/exchangerates/rates/a/eur/last/%d/?format=json';

    public function fetchRatesForLastDays(int $days): array
    {
        $url = sprintf(self::BASE_URL, min(93, max(1, $days)));
        $response = $this->request($url);
        $data = json_decode($response, true);
        if (!is_array($data) || !isset($data['rates']) || !is_array($data['rates'])) {
            throw new ApiException('Invalid NBP API response');
        }
        $result = [];
        foreach ($data['rates'] as $item) {
            $date = $item['effectiveDate'] ?? '';
            $mid = (float) ($item['mid'] ?? 0);
            $result[] = new CurrencyRateDto('EUR', $date, $mid);
        }
        return $result;
    }

    private function request(string $url): string
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new ApiException('Failed to initialize cURL');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno) {
            throw new ApiException('cURL error: ' . $error);
        }
        if ($response === false) {
            throw new ApiException('Empty response from NBP API');
        }
        if ($httpCode >= 400) {
            throw new ApiException('NBP API HTTP error: ' . $httpCode);
        }

        return $response;
    }
}
