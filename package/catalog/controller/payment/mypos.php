<?php
namespace Fcommerce\Catalog\Controller\Extension\Mypos\Payment;
/**
 * Class Mypos
 *
 * The customer goes from the checkout to myPOS and comes back. myPOS tells the shop by itself (notify) that an order was
 * paid: only that message, with a good signature, marks an order as paid.
 */
class Mypos extends \Fcommerce\System\Engine\Controller {
	private const ROUTE = 'extension/mypos/payment/mypos';

	/**
	 * The box in the checkout
	 *
	 * @return string
	 */
	public function index(): string {
		$this->load->language(self::ROUTE);

		$data['language'] = $this->config->get('config_language');
		$data['test'] = $this->config->get('payment_mypos_mode') != 'live';
		$data['message'] = '';

		if (!empty($this->session->data['mypos_message'])) {
			$data['message'] = $this->language->get($this->session->data['mypos_message']);

			unset($this->session->data['mypos_message']);
		}

		return $this->load->view(self::ROUTE, $data);
	}

	/**
	 * The form that takes the customer to myPOS
	 *
	 * @return void
	 */
	public function confirm(): void {
		$this->load->language(self::ROUTE);

		$json = [];

		$this->load->model('checkout/order');
		$this->load->model(self::ROUTE);

		$model = $this->model_extension_mypos_payment_mypos;
		$client = $model->getClient();
		$order_info = isset($this->session->data['order_id']) ? $this->model_checkout_order->getOrder((int)$this->session->data['order_id']) : [];

		$notify = $this->url->link(self::ROUTE . '.notify', '', true);
		$parts = parse_url($notify);

		if (!$order_info || !$client) {
			$json['error'] = $this->language->get('error_order');
		} elseif (($this->session->data['payment_method']['code'] ?? '') != 'mypos.mypos') {
			$json['error'] = $this->language->get('error_payment_method');
		} elseif ($model->isPaid((int)$order_info['order_id'], '')) {
			$json['redirect'] = $this->url->link('checkout/success', 'language=' . $this->config->get('config_language'), true);
		} elseif (isset($this->model_checkout_order->canPlace) && !$this->model_checkout_order->canPlace((int)$order_info['order_id'])) {
			// Sold out since the checkout was opened: say so before any money moves (f-commerce 2.15)
			$this->load->language('checkout/order');

			$this->session->data['error'] = $this->language->get('error_place');

			$json['redirect'] = $this->url->link('checkout/cart', 'language=' . $this->config->get('config_language'), true);
		} elseif (($parts['scheme'] ?? '') != 'https' || isset($parts['port'])) {
			// myPOS refuses other addresses
			$json['error'] = $this->language->get('error_https');
		}

		if (!$json) {
			$amount = $this->amount((float)$order_info['total'], $order_info);
			$reference = $model->addPayment((int)$order_info['order_id'], $amount, $order_info['currency_code']);

			$back = 'language=' . $this->config->get('config_language') . '&reference=' . $reference;

			$json['action'] = $client->getUrl();
			$json['fields'] = $client->sign('IPCPurchase', [
				'Currency'                  => $order_info['currency_code'],
				'Amount'                    => $amount,
				'OrderID'                   => $reference,
				'URL_OK'                    => $this->url->link(self::ROUTE . '.back', $back . '&result=ok', true),
				'URL_Cancel'                => $this->url->link(self::ROUTE . '.back', $back . '&result=cancel', true),
				'URL_Notify'                => $notify,
				'CardTokenRequest'          => 0,
				'PaymentParametersRequired' => 1,
				'PaymentMethod'             => (string)$this->config->get('payment_mypos_method') ?: '1'
			] + $this->customer($order_info) + $this->lines($order_info, $amount), str_starts_with((string)$this->config->get('config_language'), 'el') ? 'EL' : 'EN');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * The customer comes back from myPOS
	 *
	 * This request comes from another site, so the browser leaves out the shop's session cookie. The shop must not start a new
	 * session here, or the customer would lose the cart: a small page opens the next one from the shop's own address.
	 *
	 * @return void
	 */
	public function back(): void {
		header_remove('Set-Cookie');

		$result = ($this->request->get['result'] ?? '') == 'ok' ? 'ok' : 'cancel';
		$reference = (string)preg_replace('/[^a-f0-9\-]/', '', (string)($this->request->get['reference'] ?? ''));

		$url = $this->url->link(self::ROUTE . '.finish', 'language=' . $this->config->get('config_language') . '&reference=' . $reference . '&result=' . $result, true);

		$this->response->addHeader('Cache-Control: no-store');
		$this->response->setOutput('<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"><title>…</title></head><body><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">…</a></body></html>');
	}

	/**
	 * The page after the payment, now with the customer's session
	 *
	 * @return void
	 */
	public function finish(): void {
		$this->load->model(self::ROUTE);

		$payment = $this->model_extension_mypos_payment_mypos->getPayment((string)($this->request->get['reference'] ?? ''));

		$mine = $payment && (int)$payment['order_id'] == (int)($this->session->data['order_id'] ?? 0);

		if ($mine && $payment['status'] == 'paid') {
			$this->response->redirect($this->url->link('checkout/success', 'language=' . $this->config->get('config_language'), true));

			return;
		}

		if ($mine) {
			// "ok" without a paid order: the message of myPOS did not arrive
			$this->session->data['mypos_message'] = ($this->request->get['result'] ?? '') == 'ok' ? 'text_waiting' : 'text_cancelled';
		}

		$this->response->redirect($this->url->link('checkout/checkout', 'language=' . $this->config->get('config_language'), true));
	}

	/**
	 * Messages from myPOS. With any answer other than "OK", myPOS cancels the payment and the customer is not charged.
	 *
	 * @return void
	 */
	public function notify(): void {
		header_remove('Set-Cookie');

		$this->response->addHeader('Content-Type: text/plain; charset=utf-8');

		$this->load->model(self::ROUTE);

		$client = $this->model_extension_mypos_payment_mypos->getClient();

		// The signature covers the values as they were sent
		$post = $_POST;

		if (!$client || !$post || !$client->verify($post)) {
			$this->answer('Invalid signature', 400);

			return;
		}

		$data = array_change_key_case(array_map(static fn ($value): string => is_scalar($value) ? (string)$value : '', $post));

		$payment = $this->model_extension_mypos_payment_mypos->getPayment($data['orderid'] ?? '');

		if (($data['sid'] ?? '') !== $client->getStore() || !$payment) {
			$this->answer('Unknown payment', 404);

			return;
		}

		$order_id = (int)$payment['order_id'];

		if (!$this->model_extension_mypos_payment_mypos->lock($order_id)) {
			$this->answer('Busy', 503);

			return;
		}

		try {
			$error = match (strtolower($data['ipcmethod'] ?? '')) {
				'ipcpurchasenotify'   => $this->paid($payment['reference'], $data),
				'ipcpurchaserollback' => $this->rollback($payment['reference']),
				default               => ''
			};
		} catch (\Throwable $e) {
			$this->log->write('myPOS: order ' . $order_id . ': ' . $e->getMessage());

			$error = 'Error';
		} finally {
			$this->model_extension_mypos_payment_mypos->unlock($order_id);
		}

		if ($error !== '') {
			$this->log->write('myPOS: payment ' . $payment['reference'] . ' refused: ' . $error);

			$this->answer($error, 409);

			return;
		}

		$this->answer('OK', 200);
	}

	/**
	 * @param string                $reference
	 * @param array<string, string> $data
	 *
	 * @return string why the payment is refused, or an empty string
	 */
	private function paid(string $reference, array $data): string {
		$model = $this->model_extension_mypos_payment_mypos;

		$payment = $model->getPayment($reference);
		$trnref = (string)($data['ipc_trnref'] ?? '');

		if ($payment['status'] == 'paid') {
			// The same message again
			return $payment['trnref'] === $trnref ? '' : 'Already paid';
		}

		if ($payment['status'] == 'reversed' || $payment['status'] == 'refunded') {
			return 'Already reversed';
		}

		if ($trnref === '' || round((float)($data['amount'] ?? 0), 2) != round((float)$payment['amount'], 2) || ($data['currency'] ?? '') !== $payment['currency']) {
			return 'Wrong amount';
		}

		if ($model->isPaid((int)$payment['order_id'], $reference)) {
			return 'The order is already paid';
		}

		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder((int)$payment['order_id']);

		// The customer can change the cart in another tab while paying
		if (!$order_info || $order_info['currency_code'] !== $payment['currency'] || $this->amount((float)$order_info['total'], $order_info) != $payment['amount']) {
			return 'The order has changed';
		}

		$this->load->language(self::ROUTE);

		$model->editStatus($reference, 'paid', $trnref);

		try {
			$this->model_checkout_order->addHistory((int)$order_info['order_id'], (int)$this->config->get('payment_mypos_order_status_id') ?: (int)$this->config->get('config_order_status_id'), sprintf($this->language->get('text_paid'), $trnref), true);
		} catch (\Throwable $e) {
			// Something after the order, such as an email, went wrong: the order is still paid
			$order_status_id = (int)($this->model_checkout_order->getOrder((int)$order_info['order_id'])['order_status_id'] ?? 0);

			if (!$order_status_id || $order_status_id == (int)$order_info['order_status_id']) {
				$model->editStatus($reference, 'new');

				throw $e;
			}

			$this->log->write('myPOS: order ' . $order_info['order_id'] . ' is paid, but: ' . $e->getMessage());
		}

		return '';
	}

	/**
	 * myPOS cancelled a payment, for example because the shop's answer was lost
	 *
	 * @param string $reference
	 *
	 * @return string
	 */
	private function rollback(string $reference): string {
		$payment = $this->model_extension_mypos_payment_mypos->getPayment($reference);

		if ($payment['status'] == 'reversed') {
			return '';
		}

		$this->model_extension_mypos_payment_mypos->editStatus($reference, 'reversed');

		if ($payment['status'] == 'paid') {
			$this->load->language(self::ROUTE);
			$this->load->model('checkout/order');

			$this->model_checkout_order->addHistory((int)$payment['order_id'], (int)$this->config->get('payment_mypos_failed_status_id'), $this->language->get('text_reversed'), true);
		}

		return '';
	}

	/**
	 * @param string $text
	 * @param int    $status
	 *
	 * @return void
	 */
	private function answer(string $text, int $status): void {
		http_response_code($status);

		$this->response->setOutput($text);
	}

	/**
	 * An amount in the order's currency, as myPOS wants it
	 *
	 * @param float                $value
	 * @param array<string, mixed> $order_info
	 *
	 * @return string
	 */
	private function amount(float $value, array $order_info): string {
		return number_format(round($value * (float)$order_info['currency_value'], 2), 2, '.', '');
	}

	/**
	 * @param array<string, mixed> $order_info
	 *
	 * @return array<string, string> without the empty ones
	 */
	private function customer(array $order_info): array {
		$type = $order_info['payment_city'] ? 'payment' : 'shipping';

		$text = static fn (mixed $value, int $length = 100): string => mb_substr(trim(html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8')), 0, $length);

		return array_filter([
			'CustomerEmail'      => $text($order_info['email']),
			'CustomerPhone'      => $text($order_info['telephone'], 20),
			'CustomerFirstNames' => $text($order_info['firstname'], 50),
			'CustomerFamilyName' => $text($order_info['lastname'], 50),
			'CustomerCountry'    => $text($order_info[$type . '_iso_code_3']),
			'CustomerCity'       => $text($order_info[$type . '_city']),
			'CustomerZIPCode'    => $text($order_info[$type . '_postcode'], 20),
			'CustomerAddress'    => $text($order_info[$type . '_address_1'])
		], static fn (string $value): bool => $value !== '');
	}

	/**
	 * The lines on the page of myPOS. Their sum must be the amount to the cent, so what is not a product is one last line.
	 *
	 * @param array<string, mixed> $order_info
	 * @param string               $amount
	 *
	 * @return array<string, int|string>
	 */
	private function lines(array $order_info, string $amount): array {
		$lines = [];
		$sum = 0;

		foreach ($order_info['products'] as $product) {
			$price = $this->amount((float)$product['price'] + (float)$product['tax'], $order_info);
			$total = number_format((float)$price * (int)$product['quantity'], 2, '.', '');

			$sum += (int)round((float)$total * 100);

			$lines[] = [mb_substr(html_entity_decode($product['name'], ENT_QUOTES, 'UTF-8'), 0, 200), (int)$product['quantity'], $price, $total];
		}

		$rest = (int)round((float)$amount * 100) - $sum;

		if ($rest || !$lines) {
			$rest = number_format($rest / 100, 2, '.', '');

			$lines[] = [$this->language->get((float)$rest > 0 ? 'text_delivery' : 'text_discount'), 1, $rest, $rest];
		}

		$fields = ['CartItems' => count($lines)];

		foreach ($lines as $key => [$name, $quantity, $price, $total]) {
			$fields += [
				'Article_' . ($key + 1)  => $name,
				'Quantity_' . ($key + 1) => $quantity,
				'Price_' . ($key + 1)    => $price,
				'Currency_' . ($key + 1) => $order_info['currency_code'],
				'Amount_' . ($key + 1)   => $total
			];
		}

		return $fields;
	}
}
