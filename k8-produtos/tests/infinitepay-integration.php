<?php
/** Executado pela suíte PAY após a validação dos pedidos legados. Todo o HTTP de pagamento é simulado. */
if (PHP_SAPI !== 'cli' || getenv('K8PROD_TESTING') !== '1' || !function_exists('pay_check')) exit;

use K8Produtos\Discounts;
use K8Produtos\Emails;
use K8Produtos\PayPayments;
use K8Produtos\PayReturn;
use K8Produtos\Service;
use K8Produtos\Support;

$ip_requests = [];
$ip_mode = 'normal';
$ip_payment = ['success' => true, 'paid' => true, 'amount' => 4995, 'paid_amount' => 5210, 'capture_method' => 'credit_card', 'installments' => 2];
add_filter('pre_http_request', static function ($pre, $args, $url) use (&$ip_requests, &$ip_mode, &$ip_payment) {
    if (strpos($url, 'https://api.checkout.infinitepay.io/') !== 0) return $pre;
    $path = wp_parse_url($url, PHP_URL_PATH);
    $body = json_decode($args['body'], true);
    $ip_requests[] = ['path' => $path, 'body' => $body, 'key' => $args['headers']['X-Api-Key'] ?? null];
    if ($path === '/links') {
        if ($ip_mode === 'timeout') return new WP_Error('timeout', 'Tempo esgotado na fixture.');
        $host = $ip_mode === 'invalid_url' ? 'example.invalid' : 'checkout.infinitepay.com.br';
        $result = ['url' => 'https://' . $host . '/fixture/' . $body['order_nsu']];
    } elseif ($path === '/payment_check') {
        $result = $ip_payment;
    } else throw new RuntimeException('Caminho InfinitePay inesperado.');
    return ['headers' => [], 'body' => wp_json_encode($result), 'response' => ['code' => 200, 'message' => 'OK']];
}, 9, 3);

function infinitepay_callback($order, $token, $notice) {
    $req = new WP_REST_Request('POST', '/k8-produtos/v1/infinitepay/' . $order->id);
    $req->set_query_params(['ip_token' => $token]);
    $req->set_header('Content-Type', 'application/json');
    $req->set_body(wp_json_encode($notice));
    return rest_get_server()->dispatch($req)->get_status();
}
function infinitepay_params($url) {
    parse_str(wp_parse_url($url, PHP_URL_QUERY), $params);
    return $params;
}

wp_set_current_user(get_user_by('login', 'k8admin')->ID);
pay_mutate('settings', 0, pay_settings());
pay_reject(fn() => pay_mutate('settings', 0, pay_settings(['gateway' => 'infinitepay'])), 'ativação da InfinitePay exige credenciais');
pay_check(PayPayments::gateway() === 'pay', 'ativação incompleta preserva K8 PAY');
pay_mutate('settings', 0, pay_settings(['infinitepay_handle' => '$fixture', 'infinitepay_key' => 'inchk_fixture']));
pay_check(PayPayments::gateway() === 'pay' && get_option('k8prod_infinitepay')['handle'] === 'fixture', 'credenciais podem ser salvas enquanto a K8 processa novas compras');
pay_mutate('settings', 0, pay_settings(['gateway' => 'infinitepay', 'infinitepay_key' => '']));
pay_check(PayPayments::gateway() === 'infinitepay' && get_option('k8prod_infinitepay')['key'] === 'inchk_fixture', 'troca para InfinitePay preserva a chave cadastrada');
$ip_fields = ['nome' => 'Material de teste InfinitePay', 'turmas' => ['5 A'], 'valor_padrao' => '99.90', 'ativo' => 1, 'publicado' => 1,
    'etapas' => 1, 'vencimento_dias' => 5, 'formas_pagamento' => ['Pix', 'Cartao', 'Boleto'], 'cartao_parcelas' => 4];
$ip_id = pay_mutate('save_product', 0, $ip_fields)['produto_id'];
$ip_product = Support::product($ip_id);
$tomorrow = current_datetime()->modify('+1 day')->format('Y-m-d');
Discounts::save($ip_id, ['titulo' => 'Promoção da turma', 'tipo' => 'percentual', 'valor' => '50', 'turma_restrita' => '5 A', 'fim' => $tomorrow]);
$ip_person = pay_person('RA-IP');
foreach (['11144477735' => '+5541991112233', '52998224725' => '+5511998887766'] as $cpf => $phone) {
    Support::must($wpdb->insert($wpdb->prefix . 'sba_guardians', ['link_hash' => hash('sha256', 'RA-IP|' . $cpf), 'ra' => 'RA-IP',
        'cpf' => $cpf, 'nome' => 'Responsável', 'telefone' => $phone, 'telefone_status' => 'valid', 'source_details' => '[]']));
}
$ip_quote = Service::quote($ip_product, $ip_person);
pay_check($ip_quote['gateway'] === 'infinitepay' && $ip_quote['telefone_cadastrado'] && $ip_quote['formas_pagamento'] === ['Pix', 'Cartao'], 'cotação da turma usa InfinitePay com Pix e cartão e reconhece telefone');
pay_reject(fn() => pay_start($ip_product, 'RA-IP', 'Boleto'), 'boleto indisponível no checkout InfinitePay');
pay_reject(fn() => pay_start($ip_product, 'RA-IP', 'InfinitePay', ['email_responsavel' => 'inválido']), 'e-mail inválido é recusado antes de reservar');
pay_reject(fn() => pay_start($ip_product, 'RA-IP', 'InfinitePay', ['infinitepay_telefone' => '99']), 'telefone inválido é recusado antes de reservar');
pay_reject(fn() => pay_start($small_product, 'IP-MINIMO', 'InfinitePay'), 'pagamento abaixo de um real é recusado antes de reservar');
pay_check(!$ip_requests, 'validações locais não abrem links remotos');
$ip_checkout = pay_start($ip_product, 'RA-IP', 'InfinitePay', ['email_responsavel' => 'familia@example.invalid', 'valor' => '0.01']);
$ip_order = Service::order($ip_id, $ip_checkout['id']);
$ip_request = end($ip_requests);
$ip_payload = $ip_request['body'];
pay_check($ip_request['path'] === '/links' && $ip_request['key'] === 'inchk_fixture' && $ip_payload['handle'] === 'fixture', 'criação do link usa a conta e autenticação do servidor');
pay_check($ip_order->origem === 'infinitepay' && $ip_order->status_pagamento === 'Pendente' && $ip_checkout['redirect'] === $ip_order->checkout_url, 'pedido associado ao link hospedado da InfinitePay');
pay_check($ip_payload['items'] === [['quantity' => 1, 'price' => 4995, 'description' => $ip_product->nome]] && $ip_payload['order_nsu'] === $ip_order->pagamento_referencia, 'servidor calcula R$ 49,95 e identifica o pedido');
pay_check($ip_payload['customer'] === ['name' => $ip_person['nome_resp'], 'email' => 'familia@example.invalid', 'phone_number' => '+5511998887766'], 'checkout preenche o contato do responsável correto');
pay_check(!$ip_order->email_notificar && !$ip_order->email_carrinho_id, 'pré-preencher contato não ativa e-mails da escola');
pay_check($ip_payload['options']['single_payment'] && $ip_payload['options']['payment_methods_enabled'] === ['credit_card', 'pix']
    && $ip_payload['options']['valid_until'] === $tomorrow . 'T23:59:59-03:00' && !isset($ip_payload['options']['assured_installments']), 'um pagamento até o fim da promoção, com as formas permitidas e sem alterar as taxas da conta');
pay_check(json_decode($ip_order->infinitepay_payload, true) === $ip_payload, 'pedido congela a requisição enviada');
pay_check(pay_start($ip_product, 'RA-IP', 'InfinitePay')['id'] === $ip_checkout['id'] && count($ip_requests) === 1, 'duplo clique reutiliza o pedido e seu link');
$other = $ip_person;
$other['cpf_resp'] = '11144477735';
$other_view = Service::checkout($ip_product, $other, 'InfinitePay', '');
pay_check($other_view['outro_comprador'] && $other_view['redirect'] === null, 'outro responsável do mesmo aluno não recebe o link com dados do comprador');
$webhook_token = infinitepay_params($ip_payload['webhook_url'])['ip_token'];
$return_args = infinitepay_params($ip_payload['redirect_url']);
pay_check(strpos($ip_payload['webhook_url'], 'https://') === 0 && $webhook_token !== $return_args['ip_token'], 'a volta do comprador e o aviso ao servidor têm autorizações distintas');

pay_mutate('settings', 0, pay_settings());
pay_reject(fn() => Service::checkout($ip_product, pay_person('RA-IP-STALE'), 'InfinitePay', '', $ip_quote['chave_preco']), 'trocar provedor exige nova cotação nas compras ainda não iniciadas');
pay_check(Service::sync_order($ip_id, $ip_order->id)->checkout_url === $ip_checkout['redirect'] && count($ip_requests) === 1, 'voltar para K8 preserva o link InfinitePay emitido');
$notice = ['order_nsu' => $ip_order->pagamento_referencia, 'invoice_slug' => 'fatura-1', 'transaction_nsu' => 'transacao-1', 'amount' => 1, 'paid' => true];
pay_check(infinitepay_callback($ip_order, $return_args['ip_token'], $notice) >= 400 && count($ip_requests) === 1, 'token de retorno não autoriza webhook');
pay_check(infinitepay_callback($ip_order, $webhook_token, array_merge($notice, ['order_nsu' => 'outro'])) === 400, 'referência divergente não confirma');
$ip_payment['paid'] = false;
pay_check(infinitepay_callback($ip_order, $webhook_token, $notice) === 503 && Service::order($ip_id, $ip_order->id)->status_pagamento === 'Pendente', 'aviso não confirma compra sem aprovação verificada na API');
$ip_payment['paid'] = true;
$ip_payment['amount'] = 1;
pay_check(infinitepay_callback($ip_order, $webhook_token, $notice) === 503, 'valor divergente mantém pedido pendente');
$ip_payment['amount'] = 4995;
pay_check(infinitepay_callback($ip_order, $webhook_token, $notice) === 200, 'webhook confirma independentemente da visita do comprador');
$ip_verify = end($ip_requests);
pay_check($ip_verify['path'] === '/payment_check' && $ip_verify['key'] === 'inchk_fixture' && $ip_verify['body'] === ['handle' => 'fixture',
    'order_nsu' => $ip_order->pagamento_referencia, 'transaction_nsu' => 'transacao-1', 'slug' => 'fatura-1'], 'conferência usa os quatro identificadores do pagamento original');
$ip_order = Service::order($ip_id, $ip_order->id);
pay_check($ip_order->status_pagamento === 'Paga' && $ip_order->metodo === 'Cartao' && (int) $ip_order->infinitepay_parcelas === 2
    && Service::public_order($ip_order)['redirect'] === null, 'cartão pago com juros registra parcelas reais uma vez e encerra o checkout');
$before_duplicate = count($ip_requests);
pay_check(infinitepay_callback($ip_order, $webhook_token, $notice) === 200 && count($ip_requests) === $before_duplicate, 'aviso repetido é reconhecido sem nova consulta');
pay_check(infinitepay_callback($ip_order, $webhook_token, array_merge($notice, ['transaction_nsu' => 'outra'])) === 400, 'outra transação não substitui a já confirmada');
pay_reject(fn() => Service::cancel_order($ip_id, $ip_order->id, 'Teste de cancelamento', true), 'pedido pago fica disponível para tratar estorno na conta');
$_GET = $return_args + ['order_nsu' => $notice['order_nsu'], 'transaction_nsu' => 'transacao-1', 'slug' => 'fatura-1'];
PayReturn::prepare_return();
pay_check(strpos(PayReturn::render(), 'Pagamento confirmado') !== false && count($ip_requests) === $before_duplicate, 'retorno posterior reconhece pagamento confirmado pelo webhook');
$_GET = [];

pay_mutate('settings', 0, pay_settings(['gateway' => 'infinitepay']));
$ip_mode = 'timeout';
pay_reject(fn() => pay_start($ip_product, 'RA-IP-RETRY', 'InfinitePay', ['infinitepay_telefone' => '(11) 99988-2233']), 'falha de rede preserva pedido para retomada');
$pending = Service::active($ip_id, 'RA-IP-RETRY');
$snapshot = end($ip_requests)['body'];
pay_check($pending && $pending->status === 'verificacao' && empty($pending->checkout_url) && $snapshot['customer']['phone_number'] === '+5511999882233', 'pedido pendente conserva telefone digitado normalizado');
$ip_mode = 'invalid_url';
pay_reject(fn() => Service::sync_order($ip_id, $pending->id), 'endereço de checkout de domínio inesperado é recusado');
$ip_mode = 'normal';
$pending = Service::sync_order($ip_id, $pending->id);
pay_check($pending->checkout_url && end($ip_requests)['body'] === $snapshot, 'retomada usa o mesmo pedido, preço, contato, validade e URLs');
pay_reject(fn() => Service::cancel_order($ip_id, $pending->id, 'Teste de cancelamento', true), 'link válido impede liberação de nova compra');
$ip_payment['capture_method'] = 'pix';
$_GET = infinitepay_params($snapshot['redirect_url']) + ['order_nsu' => $pending->pagamento_referencia, 'transaction_nsu' => 'transacao-pix', 'slug' => 'fatura-pix'];
PayReturn::prepare_return();
$_GET = [];
$pending = Service::order($ip_id, $pending->id);
pay_check(strpos(PayReturn::render(), 'Pagamento confirmado') !== false && $pending->metodo === 'Pix' && (int) $pending->infinitepay_parcelas === 1, 'retorno antes do webhook também confirma Pix via API');

$card_fields = array_merge($ip_fields, ['formas_pagamento' => ['Cartao'], 'valor_padrao' => '49.95']);
$card_id = pay_mutate('save_product', 0, $card_fields)['produto_id'];
$card_order = pay_start(Support::product($card_id), 'RA-IP-CARD', 'InfinitePay');
$card_order = Service::order($card_id, $card_order['id']);
$card_payload = json_decode($card_order->infinitepay_payload, true);
pay_check($card_payload['options']['payment_methods_enabled'] === ['credit_card'] && !isset($card_payload['customer']['email'], $card_payload['customer']['phone_number']), 'produto só cartão omite Pix e dados de contato desconhecidos');
$manual = ['pedido_id' => $card_order->id, 'transaction_nsu' => 'transacao-card', 'slug' => 'fatura-card'];
pay_reject(fn() => pay_mutate('reconcile', $card_id, $manual), 'consulta manual respeita as formas habilitadas no pedido');
$expired = $card_payload;
$expired['options']['valid_until'] = '2000-01-01T00:00:00-03:00';
Support::must($wpdb->update(Support::table('pedidos'), ['infinitepay_payload' => wp_json_encode($expired)], ['id' => $card_order->id]));
$expired_view = Service::public_order(Service::order($card_id, $card_order->id));
pay_check($expired_view['checkout_expirado'] && $expired_view['redirect'] === null, 'link expirado deixa de ser oferecido');
pay_reject(fn() => Service::cancel_order($card_id, $card_order->id, 'Verificação manual'), 'vencimento requer conferência administrativa antes da liberação');
Service::cancel_order($card_id, $card_order->id, 'Sem pagamento na data da conferência', true);
$ip_payment['capture_method'] = 'credit_card';
pay_mutate('reconcile', $card_id, $manual);
$late = Service::order($card_id, $card_order->id);
pay_check($late->status_pagamento === 'Cancelada' && $late->infinitepay_transaction === $manual['transaction_nsu'] && strpos($late->erro_mensagem, 'após cancelamento') !== false, 'pagamento tardio fica registrado para estorno ou conciliação');
$pix_id = pay_mutate('save_product', 0, array_merge($ip_fields, ['formas_pagamento' => ['Pix']]))['produto_id'];
pay_reject(fn() => pay_start(Support::product($pix_id), 'RA-IP-PIX', 'InfinitePay'), 'produto que veda cartão não abre checkout que sempre o oferece');

Emails::save($ip_id, ['mail_confirmacao' => 1, 'mail_espera' => 15]);
$mail_public = pay_start($ip_product, 'IP-EMAIL', 'InfinitePay', ['email_responsavel' => 'ip-pago@example.invalid']);
$mail_order = Service::order($ip_id, $mail_public['id']);
$mail_args = ['pedido_id' => $mail_order->id, 'transaction_nsu' => 'transacao-email', 'slug' => 'fatura-email'];
pay_mutate('reconcile', $ip_id, $mail_args);
pay_mutate('reconcile', $ip_id, $mail_args);
Emails::run(); Emails::run();
$sent = array_filter($GLOBALS['pay_messages'], static function ($mail) { return in_array('ip-pago@example.invalid', (array) $mail['to'], true); });
pay_check(count($sent) === 1, 'confirmação do pagamento envia um único e-mail quando o produto habilita o envio');
Emails::save($ip_id, ['mail_espera' => 15]);
Discounts::save($ip_id, ['titulo' => 'Cortesia', 'tipo' => 'percentual', 'valor' => '100', 'fim' => $tomorrow]);
$calls_before_free = count($ip_requests);
$free = pay_start($ip_product, 'RA-IP-FREE', 'Cortesia');
pay_check($free['pagamento'] === 'Paga' && $free['valor'] === 0.0 && !$free['redirect'] && count($ip_requests) === $calls_before_free, 'cortesia segue local mesmo com InfinitePay selecionada');
pay_check($wpdb->last_error === '', 'integração InfinitePay termina sem erro SQL');
echo "$checks verificações de integração de pagamentos aprovadas.\n";
