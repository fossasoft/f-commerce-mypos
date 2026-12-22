<?php
namespace Fcommerce\Admin\Controller\Extension\Mypos\Payment;

use Fcommerce\System\Library\SettingForm;

/**
 * Class Mypos
 *
 * Settings, and the myPOS tab on the order page with refunds
 */
class Mypos extends \Fcommerce\System\Engine\Controller {
	private const ROUTE = 'extension/mypos/payment/mypos';

	/**
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function tabs(): array {
		$this->load->model('localisation/order_status');
		$this->load->model('localisation/geo_zone');
		$this->load->model('localisation/language');

		$statuses = array_column($this->model_localisation_order_status->getOrderStatuses(), 'name', 'order_status_id');

		$names = [];

		foreach ($this->model_localisation_language->getLanguages() as $language) {
			$names['payment_mypos_name_' . $language['language_id']] = ['type' => 'text', 'label' => sprintf($this->language->get('entry_name'), $language['name']), 'help' => $this->language->get('help_name')];
		}

		return [
			'general' => [
				'payment_mypos_status' => ['type' => 'switch'],
				'payment_mypos_mode'   => ['type' => 'select', 'options' => ['test' => $this->language->get('text_test'), 'live' => $this->language->get('text_live')]],
				'payment_mypos_pack'   => ['type' => 'secret'],
				'payment_mypos_method' => ['type' => 'select', 'options' => [
					'1'   => $this->language->get('text_card'),
					'1,6' => $this->language->get('text_card_iris'),
					'6'   => $this->language->get('text_iris'),
					'3'   => $this->language->get('text_all')
				]]
			],
			'checkout' => $names + [
				'payment_mypos_currency'    => ['type' => 'text', 'default' => 'EUR'],
				'payment_mypos_geo_zone_id' => ['type' => 'select', 'options' => [0 => $this->language->get('text_all_zones')] + array_column($this->model_localisation_geo_zone->getGeoZones(), 'name', 'geo_zone_id')],
				'payment_mypos_sort_order'  => ['type' => 'number', 'default' => 1]
			],
			'order' => [
				'payment_mypos_order_status_id'  => ['type' => 'select', 'options' => $statuses, 'default' => 2],
				'payment_mypos_failed_status_id' => ['type' => 'select', 'options' => $statuses, 'default' => 10],
				'payment_mypos_refund_status_id' => ['type' => 'select', 'options' => [0 => $this->language->get('text_no_change')] + $statuses, 'default' => 11]
			]
		];
	}

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language(self::ROUTE);

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('text_extension'), 'href' => $this->url->link('plugin/extension', $token . '&type=payment')],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link(self::ROUTE, $token)]
		];

		$this->load->model('setting/setting');

		$data['setting_tabs'] = SettingForm::build($this->language, $this->tabs(), $this->model_setting_setting->getSetting('payment_mypos'), 'payment_mypos_');

		$data['save'] = $this->url->link(self::ROUTE . '.save', $token);
		$data['back'] = $this->url->link('plugin/extension', $token . '&type=payment');

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language(self::ROUTE);
		$this->load->model('setting/setting');

		$json = [];

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$values = SettingForm::values($this->tabs(), $this->request->post, $this->model_setting_setting->getSetting('payment_mypos'));

		$values['payment_mypos_currency'] = strtoupper($values['payment_mypos_currency']) ?: 'EUR';

		if (!$json && $values['payment_mypos_status'] && $values['payment_mypos_mode'] == 'live' && !str_starts_with(HTTP_CATALOG, 'https://')) {
			$json['error'] = ['payment_mypos_mode' => $this->language->get('error_https')];
		}

		// A pack that cannot be used is refused, also when it is only saved for later
		if (!$json && ($values['payment_mypos_mode'] == 'live' || $values['payment_mypos_pack'] !== '')) {
			$this->load->model(self::ROUTE);

			try {
				$this->model_extension_mypos_payment_mypos->getClient('live', (string)$values['payment_mypos_pack']);
			} catch (\InvalidArgumentException $e) {
				$json['error'] = ['payment_mypos_pack' => $this->language->get('error_pack')];
			}
		}

		if (!$json) {
			$this->model_setting_setting->editSetting('payment_mypos', $values);

			$json['success'] = $this->language->get('text_success');
		} elseif (!isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Install
	 *
	 * @return void
	 */
	public function install(): void {
		if ($this->user->hasPermission('modify', 'extension/payment')) {
			$this->load->model(self::ROUTE);

			$this->model_extension_mypos_payment_mypos->install();
		}
	}

	/**
	 * The tab on the order page
	 *
	 * @return string
	 */
	public function order(): string {
		$this->load->language(self::ROUTE);
		$this->load->model(self::ROUTE);

		$order_id = (int)($this->request->get['order_id'] ?? 0);

		$data['payments'] = [];

		foreach ($this->model_extension_mypos_payment_mypos->getPayments($order_id) as $payment) {
			$left = (float)$payment['amount'] - (float)$payment['refunded'];

			$data['payments'][] = [
				'text'       => $this->language->get('text_status_' . $payment['status']),
				'amount'     => $payment['amount'] . ' ' . $payment['currency'],
				'refunded'   => (float)$payment['refunded'] ? $payment['refunded'] . ' ' . $payment['currency'] : '',
				'left'       => $payment['status'] == 'paid' && $left > 0 ? number_format($left, 2, '.', '') : '',
				'date_added' => date($this->language->get('datetime_format'), strtotime($payment['date_added']))
			] + $payment;
		}

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['order_id'] = $order_id;
		$data['modify'] = $this->user->hasPermission('modify', self::ROUTE);
		$data['refund_status_id'] = $this->user->hasPermission('modify', 'sale/order') ? (int)$this->config->get('payment_mypos_refund_status_id') : 0;
		$data['refund'] = $this->url->link(self::ROUTE . '.refund', $token, true);
		$data['check'] = $this->url->link(self::ROUTE . '.check', $token, true);
		$data['status'] = $this->url->link('sale/order.status', $token, true);

		return $this->load->view('extension/mypos/payment/mypos_order', $data);
	}

	/**
	 * Give money back
	 *
	 * @return void
	 */
	public function refund(): void {
		$this->load->language(self::ROUTE);
		$this->load->model(self::ROUTE);

		$json = [];

		$model = $this->model_extension_mypos_payment_mypos;
		$payment = $model->getPayment((int)($this->request->post['mypos_payment_id'] ?? 0));
		$amount = str_replace(',', '.', trim((string)($this->request->post['amount'] ?? '')));

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (!$payment || $payment['status'] != 'paid' || $payment['trnref'] === '') {
			$json['error'] = $this->language->get('error_payment');
		} elseif (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $amount) || (float)$amount <= 0) {
			$json['error'] = $this->language->get('error_amount');
		}

		if (!$json) {
			$amount = number_format((float)$amount, 2, '.', '');

			if (!$model->reserve((int)$payment['mypos_payment_id'], $amount)) {
				$json['error'] = $this->language->get('error_amount');
			}
		}

		if (!$json) {
			try {
				$model->getClient($payment['mode'], (string)$this->config->get('payment_mypos_pack'))->refund('R' . $payment['order_id'] . '-' . bin2hex(random_bytes(4)), $payment['trnref'], $amount, $payment['currency']);

				$model->close((int)$payment['mypos_payment_id']);

				$json['success'] = sprintf($this->language->get('text_refunded'), $amount . ' ' . $payment['currency']);
				$json['full'] = (float)$model->getPayment((int)$payment['mypos_payment_id'])['refunded'] >= (float)$payment['amount'];
			} catch (\Throwable $e) {
				$this->log->write('myPOS: refund of order ' . $payment['order_id'] . ': ' . $e->getMessage());

				if ($e->getCode() === 1) {
					// No clear answer: the money may be on its way, so the amount stays kept
					$json['error'] = $this->language->get('error_unclear');
				} else {
					$model->release((int)$payment['mypos_payment_id'], $amount);

					$json['error'] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Ask myPOS about a payment
	 *
	 * @return void
	 */
	public function check(): void {
		$this->load->language(self::ROUTE);
		$this->load->model(self::ROUTE);

		$json = [];

		$payment = $this->model_extension_mypos_payment_mypos->getPayment((int)($this->request->post['mypos_payment_id'] ?? 0));

		if (!$this->user->hasPermission('access', self::ROUTE)) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (!$payment) {
			$json['error'] = $this->language->get('error_payment');
		} else {
			try {
				$json['success'] = sprintf($this->language->get('text_answer'), htmlspecialchars($this->model_extension_mypos_payment_mypos->getClient($payment['mode'], (string)$this->config->get('payment_mypos_pack'))->status($payment['reference']), ENT_QUOTES, 'UTF-8'));
			} catch (\Throwable $e) {
				$json['error'] = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
