<?php
declare(strict_types=1);

class PaymentGateway
{
    public function __construct(private array $cfg) {}

    public function mode(): string
    {
        return (string)$this->cfg['mode'];
    }

    public function createTransaction(string $orderId, int $amount, array $p): array
    {
        if ($this->cfg['mode'] !== 'midtrans') {
            return [
                'token'        => 'SIM-' . bin2hex(random_bytes(6)),
                'redirect_url' => url('api/simulate-pay.php?order_id=' . urlencode($orderId)),
            ];
        }

        global $config;
        $endpoint = $this->cfg['is_production']
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $body = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $p['nama'],
                'email'      => $p['email'],
                'phone'      => $p['no_hp'],
            ],
            'item_details' => [[
                'id'       => 'PPDB-CAKRAWALA',
                'price'    => $amount,
                'quantity' => 1,
                'name'     => 'Biaya Pendaftaran PPDB SMK Cakrawala',
            ]],
            'callbacks' => [
                'finish' => rtrim((string)$config['app_url'], '/') . '/selesai.php',
            ],
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($this->cfg['server_key'] . ':'),
            ],
            CURLOPT_POSTFIELDS     => json_encode($body),
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode((string)$res, true);
        if ($code >= 300 || empty($json['token'])) {
            error_log('[PPDB Cakrawala] Midtrans error: ' . (string)$res);
            throw new RuntimeException('Gagal membuat transaksi pembayaran.');
        }

        return [
            'token'        => $json['token'],
            'redirect_url' => $json['redirect_url'],
        ];
    }

    public function signature(string $orderId, string $statusCode, string $gross): string
    {
        return hash('sha512', $orderId . $statusCode . $gross . $this->cfg['server_key']);
    }

    public function verifySignature(array $n): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
            if (!isset($n[$k])) {
                return false;
            }
        }
        return hash_equals(
            $this->signature((string)$n['order_id'], (string)$n['status_code'], (string)$n['gross_amount']),
            (string)$n['signature_key']
        );
    }
}
