<?php
namespace Fcommerce\Catalog\Model\Extension\Mypos\Payment;

use Fcommerce\System\Library\Extension\Mypos\MyposClient;

/**
 * Class Mypos
 *
 * Can be loaded using $this->load->model('extension/mypos/payment/mypos');
 */
class Mypos extends \Fcommerce\System\Engine\Model {
	/**
	 * Get Methods
	 *
	 * @param array<string, mixed> $address
	 *
	 * @return array<string, mixed>
	 */
	public function getMethods(array $address = []): array {
		$currencies = array_filter((array)preg_split('/[\s,;]+/', strtoupper((string)$this->config->get('payment_mypos_currency') ?: 'EUR')));

		if ($this->cart->hasSubscription() || !in_array($this->session->data['currency'] ?? '', $currencies) || !$this->getClient()) {
			return [];
		}

		if ($this->config->get('payment_mypos_geo_zone_id') && $this->config->get('config_checkout_payment_address')) {
			$this->load->model('localisation/geo_zone');

			if (!$this->model_localisation_geo_zone->getGeoZone((int)$this->config->get('payment_mypos_geo_zone_id'), (int)($address['country_id'] ?? 0), (int)($address['zone_id'] ?? 0), (string)($address['postcode'] ?? ''))) {
				return [];
			}
		}

		$this->load->language('extension/mypos/payment/mypos');

		$name = (string)$this->config->get('payment_mypos_name_' . $this->config->get('config_language_id'));

		if ($name === '') {
			$name = $this->language->get(match ((string)$this->config->get('payment_mypos_method')) {
				'1,6'   => 'text_card_iris',
				'6'     => 'text_iris',
				'3'     => 'text_all',
				default => 'text_card'
			});
		}

		return [
			'code'       => 'mypos',
			'name'       => $name,
			'option'     => ['mypos' => ['code' => 'mypos.mypos', 'name' => $name]],
			'sort_order' => $this->config->get('payment_mypos_sort_order')
		];
	}

	/**
	 * @return MyposClient|null null when the settings are not complete
	 */
	public function getClient(): ?MyposClient {
		$test = $this->config->get('payment_mypos_mode') != 'live';

		try {
			return new MyposClient($test ? MyposClient::TEST_PACK : html_entity_decode((string)$this->config->get('payment_mypos_pack'), ENT_QUOTES, 'UTF-8'), $test);
		} catch (\InvalidArgumentException $e) {
			return null;
		}
	}

	/**
	 * Write a payment before the customer goes to myPOS. Each try has its own number: myPOS wants a new one each time.
	 *
	 * @param int    $order_id
	 * @param string $amount
	 * @param string $currency
	 *
	 * @return string the number
	 */
	public function addPayment(int $order_id, string $amount, string $currency): string {
		$reference = $order_id . '-' . bin2hex(random_bytes(4));

		$this->db->query("INSERT INTO `" . DB_PREFIX . "mypos_payment` SET `order_id` = '" . (int)$order_id . "', `reference` = '" . $this->db->escape($reference) . "', `mode` = '" . ($this->config->get('payment_mypos_mode') == 'live' ? 'live' : 'test') . "', `amount` = '" . $this->db->escape($amount) . "', `currency` = '" . $this->db->escape($currency) . "', `status` = 'new', `date_added` = NOW(), `date_modified` = NOW()");

		return $reference;
	}

	/**
	 * @param string $reference
	 *
	 * @return array<string, mixed>
	 */
	public function getPayment(string $reference): array {
		return $this->db->query("SELECT * FROM `" . DB_PREFIX . "mypos_payment` WHERE `reference` = '" . $this->db->escape($reference) . "'")->row;
	}

	/**
	 * Has another try of the same order been paid?
	 *
	 * @param int    $order_id
	 * @param string $reference
	 *
	 * @return bool
	 */
	public function isPaid(int $order_id, string $reference): bool {
		return (bool)$this->db->query("SELECT 1 FROM `" . DB_PREFIX . "mypos_payment` WHERE `order_id` = '" . (int)$order_id . "' AND `reference` != '" . $this->db->escape($reference) . "' AND `status` = 'paid' LIMIT 1")->num_rows;
	}

	/**
	 * @param string $reference
	 * @param string $status
	 * @param string $trnref
	 *
	 * @return void
	 */
	public function editStatus(string $reference, string $status, string $trnref = ''): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "mypos_payment` SET `status` = '" . $this->db->escape($status) . "'" . ($trnref !== '' ? ", `trnref` = '" . $this->db->escape($trnref) . "'" : "") . ", `date_modified` = NOW() WHERE `reference` = '" . $this->db->escape($reference) . "'");
	}

	/**
	 * One message about an order at a time
	 *
	 * @param int $order_id
	 *
	 * @return bool
	 */
	public function lock(int $order_id): bool {
		return (bool)$this->db->query("SELECT GET_LOCK('" . $this->db->escape(substr(DB_DATABASE . '.' . DB_PREFIX, 0, 40) . 'mypos.' . $order_id) . "', 15) AS `locked`")->row['locked'];
	}

	/**
	 * @param int $order_id
	 *
	 * @return void
	 */
	public function unlock(int $order_id): void {
		$this->db->query("SELECT RELEASE_LOCK('" . $this->db->escape(substr(DB_DATABASE . '.' . DB_PREFIX, 0, 40) . 'mypos.' . $order_id) . "')");
	}
}
