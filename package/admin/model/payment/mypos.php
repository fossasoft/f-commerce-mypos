<?php
namespace Fcommerce\Admin\Model\Extension\Mypos\Payment;

use Fcommerce\System\Library\Extension\Mypos\MyposClient;

/**
 * Class Mypos
 *
 * Can be loaded using $this->load->model('extension/mypos/payment/mypos');
 */
class Mypos extends \Fcommerce\System\Engine\Model {
	/**
	 * Install
	 *
	 * @return void
	 */
	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "mypos_payment` (
			`mypos_payment_id` int(11) NOT NULL AUTO_INCREMENT,
			`order_id` int(11) NOT NULL,
			`reference` varchar(32) NOT NULL,
			`trnref` varchar(64) NOT NULL DEFAULT '',
			`mode` varchar(4) NOT NULL,
			`amount` decimal(15,2) NOT NULL,
			`refunded` decimal(15,2) NOT NULL DEFAULT '0.00',
			`currency` varchar(3) NOT NULL,
			`status` varchar(16) NOT NULL,
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`mypos_payment_id`),
			UNIQUE KEY `reference` (`reference`),
			KEY `order_id` (`order_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
	}

	/**
	 * @param int $order_id
	 *
	 * @return array<int, array<string, mixed>> newest first
	 */
	public function getPayments(int $order_id): array {
		return $this->db->query("SELECT * FROM `" . DB_PREFIX . "mypos_payment` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `mypos_payment_id` DESC")->rows;
	}

	/**
	 * @param int $mypos_payment_id
	 *
	 * @return array<string, mixed>
	 */
	public function getPayment(int $mypos_payment_id): array {
		return $this->db->query("SELECT * FROM `" . DB_PREFIX . "mypos_payment` WHERE `mypos_payment_id` = '" . (int)$mypos_payment_id . "'")->row;
	}

	/**
	 * Keep an amount for a refund before myPOS is asked, so two people cannot give the same money back twice
	 *
	 * @param int    $mypos_payment_id
	 * @param string $amount
	 *
	 * @return bool false when less than the amount is left
	 */
	public function reserve(int $mypos_payment_id, string $amount): bool {
		$this->db->query("UPDATE `" . DB_PREFIX . "mypos_payment` SET `refunded` = `refunded` + '" . $this->db->escape($amount) . "', `date_modified` = NOW() WHERE `mypos_payment_id` = '" . (int)$mypos_payment_id . "' AND `status` = 'paid' AND `refunded` + '" . $this->db->escape($amount) . "' <= `amount`");

		return $this->db->countAffected() > 0;
	}

	/**
	 * myPOS refused the refund
	 *
	 * @param int    $mypos_payment_id
	 * @param string $amount
	 *
	 * @return void
	 */
	public function release(int $mypos_payment_id, string $amount): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "mypos_payment` SET `refunded` = GREATEST(0, `refunded` - '" . $this->db->escape($amount) . "'), `date_modified` = NOW() WHERE `mypos_payment_id` = '" . (int)$mypos_payment_id . "'");
	}

	/**
	 * @param int $mypos_payment_id
	 *
	 * @return void
	 */
	public function close(int $mypos_payment_id): void {
		$this->db->query("UPDATE `" . DB_PREFIX . "mypos_payment` SET `status` = 'refunded' WHERE `mypos_payment_id` = '" . (int)$mypos_payment_id . "' AND `refunded` >= `amount`");
	}

	/**
	 * @param string $mode test or live
	 * @param string $pack
	 *
	 * @throws \InvalidArgumentException when the pack cannot be used
	 *
	 * @return MyposClient
	 */
	public function getClient(string $mode, #[\SensitiveParameter] string $pack): MyposClient {
		return new MyposClient($mode == 'live' ? html_entity_decode($pack, ENT_QUOTES, 'UTF-8') : MyposClient::TEST_PACK, $mode != 'live');
	}
}
