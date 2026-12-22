<?php
namespace Fcommerce\System\Library\Extension\Mypos;
/**
 * Class MyposClient
 *
 * Talks to myPOS Checkout (IPC 1.4). It knows nothing about the shop.
 *
 * Every request and answer is signed: the values, in the order they are sent, joined with "-", in base64.
 */
class MyposClient {
	public const URL_LIVE = 'https://www.mypos.com/vmp/checkout';
	public const URL_TEST = 'https://www.mypos.com/vmp/checkout-test';

	// The test store that myPOS publishes for everyone. No money moves with it.
	public const TEST_PACK = 'eyJzaWQiOiIwMDAwMDAwMDAwMDAwMTAiLCJjbiI6IjYxOTM4MTY2NjEwIiwicGsiOiItLS0tLUJFR0lOIFJTQSBQUklWQVRFIEtFWS0tLS0tXHJcbk1JSUNYQUlCQUFLQmdRQ2YwVGRjVHVwaGI3WCtad2VrdDFYS0VXWkRjelNHZWNmbzZ2UWZxdnJhZjVWUHpjbkpcclxuMk1jNUo3MkhCbTB1OThFSkhhbitubGUyV09aTVZHSXRUYVwvMmsxRlJXd2J0N2lRNWR6RGg1UEVlWkFTZzJVV2VcclxuaG9SOEw4TXBOQnFINmg3WklUd1ZUZlJTNExzQnZsRWZUN1B6aG01WUpLZk0rQ2R6RE0rTDlXVkVHd0lEQVFBQlxyXG5Bb0dBWWZLeHdVdEVicTh1bFZyRDNubldoRitoazFrNktlamRVcTBkTFlOMjl3OFdqYkNNS2I5SWFva21xV2lRXHJcbjVpWkdFcll4aDdHNEJEUDhBV1wvK005SFhNNG9xbTVTRWtheGhiVGxna3MrRTFzOWRUcGRGUXZMNzZUdm9kcVN5XHJcbmwyRTJCZ2hWZ0xMZ2tkaFJuOWJ1YUZ6WXRhOTVKS2ZneUtHb25OeHNRQTM5UHdFQ1FRREtiRzBLcDZLRWtOZ0Jcclxuc3JDcTNDeDJvZDVPZmlQREc4ZzNSWVpLeFwvTzlkTXk1Q00xNjBEd3VzVkpwdXl3YnBSaGNXcjNna3owUWdSTWRcclxuSVJWd3l4TmJBa0VBeWgzc2lwbWNnTjdTRDh4QkdcL010QllQcVdQMXZ4aFNWWVBmSnp1UFUzZ1M1TVJKelFIQnpcclxuc1ZDTGhUQlk3aEhTb3FpcWxxV1lhc2k4MUp6QkV3RXVRUUpCQUt3OXFHY1pqeU1IOEpVNVREU0dsbHIzanlieFxyXG5GRk1QajhUZ0pzMzQ2QUI4b3pxTExcL1RodldQcHhIdHRKYkg4UUFkTnV5V2RnNmRJZlZBYTk1aDdZK01DUUVaZ1xyXG5qUkRsMUJ6N2VXR08yYzBGcTlPVHozSVZMV3BubUd3ZlcrSHlheGl6eEZoVitGT2oxR1VWaXI5aHlsVjdWMERVXHJcblFqSWFqeXZcL29lRFdoRlE5d1FFQ1FDeWRoSjZOYU5RT0NaaCs2UVRySDNUQzVNZUJBMVllaXBvZTcrQmhzTE5yXHJcbmNGRzhzOXNUeFJubHRjWmwxZFhhQlNlbXZwTnZCaXpuMEt6aThHM1pBZ2M9XHJcbi0tLS0tRU5EIFJTQSBQUklWQVRFIEtFWS0tLS0tIiwicGMiOiItLS0tLUJFR0lOIENFUlRJRklDQVRFLS0tLS1cclxuTUlJQnNUQ0NBUm9DQ1FDQ1BqTnR0R05RV0RBTkJna3Foa2lHOXcwQkFRc0ZBREFkTVFzd0NRWURWUVFHRXdKQ1xyXG5SekVPTUF3R0ExVUVDZ3dGYlhsUVQxTXdIaGNOTVRneE1ERXlNRGN3T1RFeldoY05Namd4TURBNU1EY3dPVEV6XHJcbldqQWRNUXN3Q1FZRFZRUUdFd0pDUnpFT01Bd0dBMVVFQ2d3RmJYbFFUMU13Z1o4d0RRWUpLb1pJaHZjTkFRRUJcclxuQlFBRGdZMEFNSUdKQW9HQkFNTCtWVG1pWTR5Q2hvT1RNWlRYQUlHXC9tayt4ZlwvOW1qd0h4V3p4dEJKYk5uY05LXHJcbjBPTEkwVlhZS1cyR2dWa2xHSEhRanZldzFoVEZrRUdqbkNKN2Y1Q0RuYmd4ZXZ0eUFTREdzdDkyYTZ4Y0FlZEVcclxuYWRQMG5GWGhVeitjWVlJZ0ljZ2ZEY1gzWldlTkVGNWtzY3F5NTJrcEQyTzduRk5DVis4NXZTNGR1SkJOQWdNQlxyXG5BQUV3RFFZSktvWklodmNOQVFFTEJRQURnWUVBQ2oweGIrdE5ZRVJKa0wrcCt6RGNCc0JLNFJ2a25QbHBrK1lQXHJcbmVwaHVuRzJkQkdPbWdcL1dLZ29EMVBMV0QyYkVmR2dKeFlCSWc5cjF3TFlwREMxdHhoeFYrMk9CUVM4NktVTGgwXHJcbk5FY3IwcUVZMDVtSTRGbEUrRFwvQnBUXC8rV0Z5S2tadWc5MnJLMEZsejcxWHlcLzltQlhiUWZtK1lLNmw5cm9SWWRcclxuSjRzSGVRYz1cclxuLS0tLS1FTkQgQ0VSVElGSUNBVEUtLS0tLSIsImlkeCI6MX0=';

	/**
	 * @var array<string, string>
	 */
	private array $pack;

	/**
	 * @param string $pack configuration pack from the myPOS account: base64 of JSON with sid, cn, pk, pc and idx
	 * @param bool   $test
	 *
	 * @throws \InvalidArgumentException when the pack cannot be used
	 */
	public function __construct(#[\SensitiveParameter] string $pack, private bool $test = false) {
		$data = json_decode((string)base64_decode((string)preg_replace('/\s+/', '', $pack), true), true);

		if (!is_array($data)) {
			throw new \InvalidArgumentException('The configuration pack cannot be read.');
		}

		foreach (['sid', 'cn', 'pk', 'pc', 'idx'] as $key) {
			if (!isset($data[$key]) || !is_scalar($data[$key]) || (string)$data[$key] === '') {
				throw new \InvalidArgumentException('The configuration pack has no "' . $key . '".');
			}

			$this->pack[$key] = (string)$data[$key];
		}

		if (!openssl_pkey_get_private($this->pack['pk']) || !openssl_pkey_get_public($this->pack['pc'])) {
			throw new \InvalidArgumentException('The keys in the configuration pack cannot be read.');
		}
	}

	/**
	 * @return string
	 */
	public function getStore(): string {
		return $this->pack['sid'];
	}

	/**
	 * @return string
	 */
	public function getUrl(): string {
		return $this->test ? self::URL_TEST : self::URL_LIVE;
	}

	/**
	 * The fields of a request, signed
	 *
	 * @param string                    $method
	 * @param array<string, int|string> $fields
	 * @param string                    $language
	 *
	 * @throws \RuntimeException
	 *
	 * @return array<string, string>
	 */
	public function sign(string $method, array $fields, string $language = 'EN'): array {
		$data = array_map('strval', [
			'IPCmethod'    => $method,
			'IPCVersion'   => '1.4',
			'IPCLanguage'  => $language,
			'SID'          => $this->pack['sid'],
			'WalletNumber' => $this->pack['cn'],
			'KeyIndex'     => $this->pack['idx'],
			'Source'       => 'f-commerce'
		] + $fields);

		if (!openssl_sign(base64_encode(implode('-', $data)), $signature, $this->pack['pk'], OPENSSL_ALGO_SHA256)) {
			throw new \RuntimeException('The request could not be signed.');
		}

		$data['Signature'] = base64_encode($signature);

		return $data;
	}

	/**
	 * Does the message come from myPOS, for this store?
	 *
	 * @param array<string, mixed> $data as it arrived, in the same order
	 *
	 * @return bool
	 */
	public function verify(array $data): bool {
		$signature = '';

		foreach ($data as $key => $value) {
			if (strtolower((string)$key) == 'signature') {
				$signature = is_string($value) ? $value : '';

				unset($data[$key]);
			}
		}

		$values = [];

		array_walk_recursive($data, function ($value) use (&$values): void {
			$values[] = (string)$value;
		});

		return $signature !== '' && openssl_verify(base64_encode(implode('-', $values)), (string)base64_decode($signature), $this->pack['pc'], OPENSSL_ALGO_SHA256) === 1;
	}

	/**
	 * Give money back
	 *
	 * @param string $reference a new number for this refund
	 * @param string $trnref    the payment at myPOS
	 * @param string $amount
	 * @param string $currency
	 *
	 * @throws \RuntimeException
	 *
	 * @return array<string, mixed>
	 */
	public function refund(string $reference, string $trnref, string $amount, string $currency): array {
		return $this->call('IPCRefund', ['Currency' => $currency, 'Amount' => $amount, 'OrderID' => $reference, 'IPC_Trnref' => $trnref]);
	}

	/**
	 * What myPOS says about a payment, in words
	 *
	 * @param string $reference
	 *
	 * @throws \RuntimeException
	 *
	 * @return string
	 */
	public function status(string $reference): string {
		return (string)($this->call('IPCGetTxnStatus', ['OrderID' => $reference])['orderstatus'] ?? '');
	}

	/**
	 * @param string                $method
	 * @param array<string, string> $fields
	 *
	 * @throws \RuntimeException with code 1 when myPOS gave no clear answer
	 *
	 * @return array<string, mixed> with keys in small letters
	 */
	private function call(string $method, array $fields): array {
		$curl = curl_init($this->getUrl());

		curl_setopt_array($curl, [
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => http_build_query($this->sign($method, $fields + ['OutputFormat' => 'json'])),
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => 40,
			CURLOPT_PROTOCOLS_STR  => 'https'
		]);

		$body = curl_exec($curl);

		if ($body === false) {
			throw new \RuntimeException('myPOS did not answer: ' . curl_error($curl), 1);
		}

		// Large numbers stay as they were written, or the signature does not match
		$data = json_decode((string)$body, true, 16, JSON_BIGINT_AS_STRING);

		if (!is_array($data) || !$this->verify($data)) {
			throw new \RuntimeException('The answer of myPOS cannot be read.', 1);
		}

		$data = array_change_key_case($data);

		if ((string)($data['status'] ?? '') !== '0') {
			throw new \RuntimeException('myPOS: ' . trim((string)($data['statusmsg'] ?? '') . ' (' . ($data['status'] ?? '?') . ')'));
		}

		return $data;
	}
}
