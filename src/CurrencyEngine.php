<?php
/**
 * src/CurrencyEngine.php
 * Automated Live Exchange Rate Fetcher & Synchronizer
 * Fetches real-time market rates for JPY, USD, EUR, GBP against LKR with bank selling spreads.
 */

date_default_timezone_set('Asia/Colombo');

class CurrencyEngine {
    private string $tariffsFile;

    public function __construct(?string $tariffsFile = null) {
        $this->tariffsFile = $tariffsFile ?? __DIR__ . '/../config/tariffs.json';
    }

    /**
     * Fetch live market rates from public financial API feeds with multiple fallbacks
     */
    public function fetchLiveRates(): array {
        $endpoints = [
            'https://open.er-api.com/v6/latest/USD',
            'https://api.exchangerate-api.com/v4/latest/USD'
        ];

        $data = null;
        foreach ($endpoints as $url) {
            $response = @file_get_contents($url, false, stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'user_agent' => 'VehicleTaxEngine/2.0'
                ]
            ]));

            if ($response !== false) {
                $decoded = json_decode($response, true);
                if (!empty($decoded['rates']['LKR'])) {
                    $data = $decoded;
                    break;
                }
            }
        }

        if (!$data || empty($data['rates']['LKR'])) {
            throw new Exception('Unable to fetch live currency rates from remote API.');
        }

        $rates = $data['rates'];
        $usdToLkr = (float)$rates['LKR'];
        $usdToJpy = !empty($rates['JPY']) ? (float)$rates['JPY'] : 143.50;
        $usdToEur = !empty($rates['EUR']) ? (float)$rates['EUR'] : 0.92;
        $usdToGbp = !empty($rates['GBP']) ? (float)$rates['GBP'] : 0.78;

        // Calculate cross rates against LKR
        $jpyToLkrCustoms = ($usdToJpy > 0) ? round($usdToLkr / $usdToJpy, 4) : 2.1204;
        $usdToLkrCustoms = round($usdToLkr, 2);
        $eurToLkrCustoms = ($usdToEur > 0) ? round($usdToLkr / $usdToEur, 2) : 332.80;
        $gbpToLkrCustoms = ($usdToGbp > 0) ? round($usdToLkr / $usdToGbp, 2) : 395.20;

        // Commercial Bank Selling Spread (typically ~1.2% higher than customs official mid-rate)
        $usdToLkrBank = round($usdToLkrCustoms * 1.012, 2);
        $jpyToLkrBank = round($jpyToLkrCustoms * 1.016, 4);

        return [
            'success' => true,
            'source' => 'Live Global FX Market Feed (USD base)',
            'synced_at' => date('Y-m-d H:i:s'),
            'rates' => [
                'JPY_TO_LKR_CUSTOMS' => $jpyToLkrCustoms,
                'USD_TO_LKR_CUSTOMS' => $usdToLkrCustoms,
                'EUR_TO_LKR_CUSTOMS' => $eurToLkrCustoms,
                'GBP_TO_LKR_CUSTOMS' => $gbpToLkrCustoms,
                'JPY_TO_LKR_BANK'    => $jpyToLkrBank,
                'USD_TO_LKR_BANK'    => $usdToLkrBank,
                'USD_TO_JPY_CROSS'   => round($usdToJpy, 2)
            ]
        ];
    }

    /**
     * Sync live rates directly into tariffs.json
     */
    public function syncAndSaveRates(): array {
        $liveData = $this->fetchLiveRates();

        if (file_exists($this->tariffsFile)) {
            $json = json_decode(file_get_contents($this->tariffsFile), true);
            if ($json) {
                if (!isset($json['settings'])) $json['settings'] = [];
                $json['settings']['exchange_rates'] = array_merge(
                    $json['settings']['exchange_rates'] ?? [],
                    $liveData['rates']
                );
                $json['settings']['exchange_rates']['last_synced_at'] = $liveData['synced_at'];
                $json['settings']['exchange_rates']['sync_source'] = $liveData['source'];

                file_put_contents($this->tariffsFile, json_encode($json, JSON_PRETTY_PRINT));
            }
        }

        return $liveData;
    }
}
