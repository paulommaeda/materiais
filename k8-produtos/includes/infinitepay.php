<?php
namespace K8Produtos;
defined('ABSPATH') || exit;

final class InfinitePay
{
    public static function is_order(object $order): bool
    {
        return ($order->origem ?? '') === 'infinitepay';
    }

    public static function settings(array $input, bool $enable): array
    {
        $saved = (array) get_option('k8prod_infinitepay', []);
        $handle = $input['infinitepay_handle'] ?? ($saved['handle'] ?? '');
        $key = $input['infinitepay_key'] ?? '';
        if (!is_string($handle) || !is_string($key)) throw new \InvalidArgumentException('Confira as credenciais da InfinitePay.');
        $handle = preg_replace('/^\$/', '', trim($handle));
        $key = trim($key) ?: ($saved['key'] ?? '');
        if (($handle !== '' && (strlen($handle) > 120 || preg_match('/[\s\x00-\x1f\x7f$]/u', $handle))) ||
            ($key !== '' && (!preg_match('/^inchk_[!-~]+$/D', $key) || strlen($key) > 4096))) {
            throw new \InvalidArgumentException('Confira a InfiniteTag e a chave de API da InfinitePay.');
        }
        if ($enable && ($handle === '' || $key === '')) {
            throw new \InvalidArgumentException('Informe a InfiniteTag e a chave da InfinitePay para gerar links de uso único com vencimento.');
        }
        return ['handle' => $handle, 'key' => $key];
    }

    public static function customer(array $person, array $contact): array
    {
        $email = $contact['email_responsavel'] ?? '';
        if (!is_string($email) || ($email !== '' && (!is_email(trim($email)) || strlen($email) > 254))) {
            throw new \InvalidArgumentException('Confira o e-mail do responsável.');
        }
        $typed = Support::text($contact, 'infinitepay_telefone');
        $phone = $typed !== '' ? StudentImport::phone($typed) : Students::checkout_phone($person);
        if ($typed !== '' && $phone === '') throw new \InvalidArgumentException('Informe um telefone válido com DDD.');
        return array_filter(['name' => $person['nome_resp'], 'email' => trim($email), 'phone_number' => $phone], 'strlen');
    }

    private static function token(object $order, string $purpose): string
    {
        return hash_hmac('sha256', 'infinitepay|' . $purpose . '|' . $order->id . '|' . $order->pagamento_referencia, wp_salt('auth'));
    }

    public static function return_url(object $order): string
    {
        return add_query_arg(['bmt_produto' => (int) $order->produto_id, 'infinitepay_return' => (int) $order->id,
            'ip_token' => self::token($order, 'return')], home_url('/', 'https'));
    }

    public static function payload(object $order, object $product, array $customer, array $methods, string $handle, ?string $coupon_end): array
    {
        $now = current_datetime();
        $due = min($now->modify('+' . (int) $product->vencimento_dias . ' days')->setTime(23, 59, 59), $now->modify('+1 year')->modify('-1 minute'));
        foreach ([$order->promocao_fim, $coupon_end] as $end) {
            if ($end) $due = min($due, new \DateTimeImmutable($end . ' 23:59:59', wp_timezone()));
        }
        if ($due <= $now) throw new \InvalidArgumentException('A condição de preço venceu. Atualize a compra.');
        $options = ['single_payment' => true, 'valid_until' => $due->format(DATE_ATOM),
            'payment_methods_enabled' => in_array('Pix', $methods, true) ? ['credit_card', 'pix'] : ['credit_card']];
        $data = ['handle' => $handle, 'order_nsu' => $order->pagamento_referencia,
            'items' => [['quantity' => 1, 'price' => (int) round((float) $order->valor * 100), 'description' => $product->nome]],
            'options' => $options, 'redirect_url' => self::return_url($order),
            'webhook_url' => add_query_arg('ip_token', self::token($order, 'webhook'), get_rest_url(null, 'k8-produtos/v1/infinitepay/' . $order->id, 'https'))];
        if ($customer) $data['customer'] = $customer;
        return $data;
    }

    private static function request(string $path, array $payload, string $key = ''): array
    {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
        if ($key !== '') $headers['X-Api-Key'] = $key;
        $response = wp_remote_post('https://api.checkout.infinitepay.io/' . $path, ['headers' => $headers,
            'body' => wp_json_encode($payload), 'timeout' => 15, 'redirection' => 0]);
        if (is_wp_error($response)) throw new \RuntimeException('Falha de conexão com a InfinitePay.');
        $status = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status > 299 || !is_array($data)) {
            throw new \RuntimeException('A InfinitePay não concluiu a solicitação (HTTP ' . $status . '). Confira as credenciais e a habilitação do checkout.');
        }
        return $data;
    }

    public static function expired(object $order): bool
    {
        $data = json_decode((string) $order->infinitepay_payload, true);
        $end = strtotime($data['options']['valid_until'] ?? '');
        return !$end || $end <= time();
    }

    /** Chamado sob o lock do pedido. Uma retomada envia exatamente o mesmo corpo. */
    public static function create_link(object $order): void
    {
        global $wpdb;
        $payload = json_decode((string) $order->infinitepay_payload, true);
        $config = self::settings([], true);
        if (!$payload || $payload['handle'] !== $config['handle']) throw new \RuntimeException('Confira a conta InfinitePay vinculada a este pedido.');
        $result = self::request('links', $payload, $config['key']);
        $url = $result['url'] ?? null;
        $parts = is_string($url) ? wp_parse_url($url) : false;
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) ||
            !preg_match('/(?:^|\.)infinitepay\.(?:io|com\.br)$/iD', $parts['host']) ||
            isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || (empty($parts['path']) && empty($parts['query']))) {
            throw new \RuntimeException('A InfinitePay retornou um endereço de checkout inválido.');
        }
        Support::must($wpdb->update(Support::table('pedidos'), ['checkout_url' => esc_url_raw($url), 'status' => 'gerado',
            'status_pagamento' => 'Pendente', 'erro_mensagem' => null, 'verificado_em' => current_time('mysql')], ['id' => $order->id]));
    }

    public static function authorized(int $id, $token, string $purpose): ?object
    {
        global $wpdb;
        if ($id <= 0 || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return null;
        $order = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . Support::table('pedidos') . " WHERE id=%d AND origem='infinitepay'", $id));
        return $order && hash_equals(self::token($order, $purpose), $token) ? $order : null;
    }

    /** O aviso fornece os IDs. O estado, valor e instrumento são conferidos na API. */
    public static function confirm(object $order, array $notice): object
    {
        $reference = $notice['order_nsu'] ?? null;
        $transaction = $notice['transaction_nsu'] ?? null;
        $slug = $notice['invoice_slug'] ?? $notice['slug'] ?? null;
        if (!self::is_order($order) || $reference !== $order->pagamento_referencia || !is_string($transaction) || !is_string($slug) ||
            !preg_match('/^[a-zA-Z0-9_-]{1,100}$/D', $transaction) || !preg_match('/^[a-zA-Z0-9_-]{1,190}$/D', $slug)) {
            throw new \InvalidArgumentException('Os identificadores do pagamento não correspondem ao pedido.');
        }
        return Support::lock('order:' . $order->id, static function () use ($order, $transaction, $slug) {
            global $wpdb;
            $order = Service::order((int) $order->produto_id, (int) $order->id);
            if ($order->infinitepay_transaction) {
                if ($transaction === $order->infinitepay_transaction && $slug === $order->infinitepay_slug) return $order;
                throw new \InvalidArgumentException('Este pedido já possui outra transação confirmada.');
            }
            $original = json_decode((string) $order->infinitepay_payload, true);
            if (empty($original['handle'])) throw new \RuntimeException('Pedido sem conta InfinitePay registrada.');
            $config = (array) get_option('k8prod_infinitepay', []);
            $key = ($config['handle'] ?? null) === $original['handle'] ? ($config['key'] ?? '') : '';
            $result = self::request('payment_check', ['handle' => $original['handle'], 'order_nsu' => $order->pagamento_referencia,
                'transaction_nsu' => $transaction, 'slug' => $slug], $key);
            $method = $result['capture_method'] ?? null;
            $amount = $result['amount'] ?? null;
            if (($result['success'] ?? null) !== true || ($result['paid'] ?? null) !== true ||
                !(is_int($amount) || (is_string($amount) && ctype_digit($amount))) || (int) $amount !== (int) round((float) $order->valor * 100) ||
                !in_array($method, $original['options']['payment_methods_enabled'], true)) {
                $message = 'A InfinitePay ainda não confirmou esta referência, valor e forma de pagamento.';
                Support::must($wpdb->update(Support::table('pedidos'), ['erro_mensagem' => $message, 'verificado_em' => current_time('mysql')], ['id' => $order->id]));
                throw new \RuntimeException($message);
            }
            $late = $order->status_pagamento === 'Cancelada';
            $installments = filter_var($result['installments'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
            $update = ['metodo' => $method === 'pix' ? 'Pix' : 'Cartao', 'infinitepay_transaction' => $transaction, 'infinitepay_slug' => $slug,
                'infinitepay_parcelas' => $method === 'pix' ? 1 : ($installments ?: null), 'verificado_em' => current_time('mysql'), 'erro_mensagem' => null];
            if ($late) {
                $update['erro_mensagem'] = 'Pagamento confirmado na InfinitePay após cancelamento local. Confira a transação ' . $transaction . ' para conciliação ou estorno.';
            } else {
                $update += ['status' => 'gerado', 'status_pagamento' => 'Paga'];
            }
            Support::must($wpdb->update(Support::table('pedidos'), $update, ['id' => $order->id]));
            $saved = Service::order((int) $order->produto_id, (int) $order->id);
            if ($saved->status_pagamento !== ($late ? 'Cancelada' : 'Paga') || $saved->infinitepay_transaction !== $transaction) {
                throw new \RuntimeException('A confirmação InfinitePay aguarda gravação no pedido.');
            }
            return $saved;
        });
    }

    public static function register(): void
    {
        add_action('rest_api_init', static function () {
            register_rest_route('k8-produtos/v1', '/infinitepay/(?P<id>\d+)', ['methods' => 'POST',
                'permission_callback' => static function (\WP_REST_Request $request) {
                    return (bool) self::authorized((int) $request->get_url_params()['id'], $request->get_query_params()['ip_token'] ?? '', 'webhook');
                }, 'callback' => static function (\WP_REST_Request $request) {
                    $order = self::authorized((int) $request->get_url_params()['id'], $request->get_query_params()['ip_token'] ?? '', 'webhook');
                    if (!$order) return new \WP_Error('infinitepay_forbidden', 'Pedido inválido.', ['status' => 403]);
                    try {
                        self::confirm($order, (array) $request->get_json_params());
                        return rest_ensure_response(['ok' => true]);
                    } catch (\InvalidArgumentException $e) {
                        return new \WP_Error('infinitepay_invalid', 'Notificação inválida.', ['status' => 400]);
                    } catch (\Throwable $e) {
                        return new \WP_Error('infinitepay_retry', 'A confirmação aguarda conferência.', ['status' => 503]);
                    }
                }]);
        });
    }
}
