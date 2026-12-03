'use strict';

// Node.js 18+: node k8-produtos/tests/payment-window.js
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

async function runPaymentWindowTests(source, executeScript) {
  let checks = 0;
  function check(value, message) { if (!value) throw new Error(message); checks++; }
  class Element {
    constructor(tag = 'div') {
      this.tagName = tag.toUpperCase(); this.children = []; this.dataset = {}; this.listeners = {};
      this.attributes = {}; this.selectors = {}; this.buttons = []; this.hidden = false;
      this.isConnected = true; this.textContent = ''; this.classList = {toggle() {}};
    }
    get childElementCount() { return this.children.length; }
    append(...items) { this.children.push(...items); }
    replaceChildren(...items) { this.children = items; }
    remove() { this.isConnected = false; }
    setAttribute(name, value) { this.attributes[name] = value; }
    getAttribute(name) { return this.attributes[name] ?? null; }
    addEventListener(type, handler) { (this.listeners[type] ||= []).push(handler); }
    querySelector(selector) { return this.selectors[selector] || null; }
    querySelectorAll(selector) {
      return selector === 'button' ? this.buttons.length ? this.buttons : this.children.filter(item => item.tagName === 'BUTTON') : [];
    }
    async dispatch(type) { await Promise.all((this.listeners[type] || []).map(handler => handler({preventDefault() {}, currentTarget: this}))); }
  }
  class Fields {
    constructor(form) { this.values = new Map(Object.entries(form?.fields || {})); }
    set(key, value) { this.values.set(key, value); }
    get(key) { return this.values.get(key) ?? null; }
  }
  const pendingOrder = (method = 'Pix') => ({
    id: 9, valor: 90, valor_original: 100, metodo: method, status: 'pendente', pagamento: 'Pendente',
    parcelas_cartao_max: method === 'Cartao' ? 6 : null, entregas: [],
    redirect: 'https://pagamentos.meuk8.com.br/checkout/pedido-9'
  });
  const settle = async () => { for (let i = 0; i < 40; i++) await Promise.resolve(); };
  async function fixture(options = {}) {
    const root = new Element('section');
    root.dataset = {k8Product: '1', stages: '1', ajax: '/wp-admin/admin-ajax.php'};
    const elements = {};
    for (const key of ['checkout', 'status', 'students', 'summary', 'price', 'payment-terms', 'lookup', 'coupon']) {
      elements[key] = new Element(key === 'lookup' || key === 'coupon' ? 'form' : 'div');
      root.selectors['[data-k8-' + key + ']'] = elements[key];
    }
    const notice = new Element(), coupon = new Element('input'), methods = new Element();
    root.selectors['.k8-notice'] = notice;
    root.selectors['[name=cupom]'] = coupon;
    root.selectors['.k8-methods'] = methods;
    const buttons = ['Pix', 'Boleto', 'Cartao', 'Cortesia', 'InfinitePay'].map(method => {
      const button = new Element('button'); button.dataset.method = method; return button;
    });
    root.selectors['[data-method=Cortesia]'] = buttons[3];
    root.querySelectorAll = selector => selector === '[data-method]' ? buttons : selector === '.k8-methods [data-method]' ? buttons.filter(button => button.dataset.method !== 'Cortesia') : [];
    elements.checkout.buttons = buttons;
    elements.checkout.hidden = true;
    const doc = new Element('document');
    doc.createElement = tag => new Element(tag);
    doc.querySelectorAll = selector => selector === '[data-k8-product]' ? [root] : [];
    const win = new Element('window');
    const env = {root, elements, notice, buttons, doc, win, windows: [], trace: [], currentOrder: null, available: true};
    env.phoneBox = new Element('label');
    env.phone = new Element('input');
    env.phone.value = '';
    env.phoneBox.selectors.input = env.phone;
    root.selectors['[data-k8-infinite-phone]'] = env.phoneBox;
    if (options.payBoleto) {
      env.addressBox = new Element('fieldset'); env.addressBox.hidden = true; env.addressBox.disabled = true;
      env.addressInputs = ['cep','endereco','numero','bairro','cidade','uf','complemento'].map(name => {
        const field = new Element('input'); field.name = 'pay_' + name; field.value = ''; field.required = name !== 'complemento';
        field.checkValidity = () => !field.required || Boolean(field.value.trim());
        field.reportValidity = () => { env.addressValidityReported = true; return field.checkValidity(); };
        return field;
      });
      env.addressBox.querySelectorAll = selector => selector === '[data-k8-address-field]' ? env.addressInputs : [];
      root.selectors['[data-k8-pay-address]'] = env.addressBox;
    }
    if (options.email) {
      env.emailBox = new Element('fieldset'); env.emailInput = new Element('input'); env.reminder = new Element('input');
      env.emailInput.value = ''; env.emailInput.required = false; env.reminder.checked = false;
      env.emailInput.checkValidity = () => !env.emailInput.value ? !env.emailInput.required : /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(env.emailInput.value);
      env.emailInput.reportValidity = () => { env.validityReported = true; return env.emailInput.checkValidity(); };
      for (const [selector, element] of Object.entries({
        '[data-k8-email]': env.emailBox, '[data-k8-email-input]': env.emailInput, '[data-k8-reminder]': env.reminder,
        '[data-k8-reminder-label]': new Element('label'), '[data-k8-email-state]': new Element('p'), '[data-k8-email-info]': new Element('p')
      })) root.selectors[selector] = element;
    }
    win.location = {href: 'https://loja.example/produto', assign() { throw new Error('A loja não deve navegar para a K8.'); }, reload() {}};
    const location = {pathname: '/produto', origin: 'https://loja.example', search: ''};
    let release;
    const gate = options.gate ? new Promise(resolve => { release = resolve; }) : Promise.resolve();
    env.release = () => release?.();
    win.open = (url, target, features) => {
      env.trace.push('open');
      env.openArgs = {url, target, features};
      if (options.block === 'throw') throw new Error('Popup indisponível');
      if (options.block) return null;
      const popup = {
        closed: false, opener: win, document: {title: '', body: {textContent: ''}},
        location: {replace(next) { if (options.navigateError) throw new Error('Janela indisponível'); env.trace.push('navigate'); popup.url = next; }},
        close() { popup.closed = true; popup.closeCount = (popup.closeCount || 0) + 1; },
        focus() { if (options.focusError) throw new Error('Foco recusado'); popup.focused = true; }
      };
      if (options.openerError) Object.defineProperty(popup, 'opener', {set() { throw new Error('Sem acesso a opener'); }});
      env.windows.push(popup);
      return popup;
    };
    const session = new Map([['k8prod:/produto:1', JSON.stringify({
      token: 'contexto-teste', student: {nome_aluno: 'Aluno', turma: '5 A', responsavel: 'Responsável'}
    })]]);
    const fetch = async (_url, request) => {
      const op = request.body.get('op'); env.trace.push(op);
      let data;
      if (op === 'bootstrap') data = {nonce: 'nonce-teste'};
      else if (op === 'availability') data = {available: env.available};
      else if (op === 'status') data = {order: env.currentOrder};
      else if (op === 'save_cart') {
        env.savedContact = {email: request.body.get('email_responsavel'), reminder: request.body.get('lembrete_email'), token: request.body.get('token')};
        data = {saved: true};
      }
      else if (op === 'quote') data = {
        chave_preco: 'cotacao-teste', original: 100, valor: options.free ? 0 : 90, cupom: '',
        endereco_boleto: Boolean(options.payBoleto),
        gateway: options.infinite ? 'infinitepay' : 'pay', telefone_cadastrado: Boolean(options.savedPhone),
        formas_pagamento: options.methods || ['Pix', 'Boleto', 'Cartao'], parcelas_cartao_max: 6, refresh_after: 300,
        email_checkout: options.email ? {ativo: options.emailActive !== false, obrigatorio: options.emailRequired !== false,
          lembrete_disponivel: options.emailActive !== false, email: options.prefill || '', lembrete: Boolean(options.reminder)} : undefined
      };
      else if (op === 'checkout') {
        env.checkoutMethod = request.body.get('metodo');
        env.checkoutPhone = request.body.get('infinitepay_telefone');
        env.checkoutAddress = Object.fromEntries(['cep','endereco','numero','bairro','cidade','uf','complemento'].map(name => [name, request.body.get('pay_' + name)]));
        env.checkoutContact = {email: request.body.get('email_responsavel'), reminder: request.body.get('lembrete_email')};
        await gate;
        if (options.closedByUser) env.windows[0].closed = true;
        if (options.checkoutError) return {ok: false, json: async () => ({success: false, data: {message: 'Confira as condições atuais.'}})};
        data = options.order || pendingOrder(env.checkoutMethod);
        env.currentOrder = data;
      } else throw new Error('RPC inesperado: ' + op);
      return {ok: true, json: async () => ({success: true, data})};
    };
    executeScript(source, {
      window: win, document: doc, fetch, FormData: Fields, location, history: {replaceState() {}},
      sessionStorage: {getItem: key => session.get(key) ?? null, setItem: (key, value) => session.set(key, value), removeItem: key => session.delete(key)},
      setTimeout: () => 1, clearTimeout() {}
    });
    await settle();
    check(!elements.checkout.hidden, 'A sessão restaurada deve apresentar as opções de compra.');
    env.pay = method => buttons.find(button => button.dataset.method === method).dispatch('click');
    env.link = () => elements.status.children.flatMap(card => card.children).find(item => item.tagName === 'A');
    return env;
  }

  for (const method of ['Pix', 'Boleto', 'Cartao']) {
    const env = await fixture();
    await env.pay(method);
    check(env.checkoutMethod === method, 'O método deve ser preservado: ' + method);
    check(env.trace.includes('open') && env.trace.indexOf('open') < env.trace.indexOf('checkout'), 'A janela deve abrir no clique antes da RPC.');
    check(env.openArgs.url === 'about:blank' && env.openArgs.target === '_blank', 'A preparação deve criar outra janela.');
    check(env.windows[0].url === env.currentOrder.redirect, 'A nova janela deve receber o checkout.');
    check(env.windows[0].opener === null, 'A K8 não deve ter acesso à janela da loja.');
    check(!env.windows[0].closed && env.windows[0].focused, 'O checkout deve continuar aberto.');
    check(env.link()?.target === '_blank' && env.link()?.rel === 'noopener noreferrer', 'Continuar deve abrir separado e sem opener.');
    check(env.link()?.attributes['aria-label'].includes('nova janela'), 'O link deve informar a abertura à tecnologia assistiva.');
    check(env.elements.checkout.hidden && env.elements.status.childElementCount === 1, 'A loja deve manter o pedido e acompanhamento.');
    env.currentOrder = {...env.currentOrder, pagamento: 'Paga', redirect: null};
    await env.win.dispatch('focus');
    check(!env.link() && env.elements.status.children[0].children[0].textContent === 'Pagamento confirmado', 'Voltar à loja deve consultar e exibir confirmação.');
    check(env.windows.length === 1, 'A atualização da situação não deve abrir outra janela.');
  }
  for (const options of [{block: true}, {block: 'throw'}, {closedByUser: true}, {navigateError: true}, {openerError: true}]) {
    const env = await fixture(options); await env.pay('Pix');
    check(env.link()?.href === env.currentOrder.redirect, 'Deve haver link para continuar quando a abertura falhar.');
    check(env.notice.textContent.includes('clique em'), 'Deve orientar a continuação manual.');
    if (options.navigateError || options.openerError) check(env.windows[0].closed, 'A janela vazia deve ser fechada em falha.');
  }
  {
    const env = await fixture({focusError: true}); await env.pay('Pix');
    check(env.windows[0].url === env.currentOrder.redirect && !env.windows[0].closed, 'Uma falha de foco não deve fechar o pagamento aberto.');
  }
  {
    const env = await fixture({checkoutError: true}); await env.pay('Pix');
    check(env.windows[0].closed && !env.windows[0].url, 'A rejeição da cobrança deve fechar a janela vazia.');
    check(env.notice.textContent === 'Confira as condições atuais.', 'O erro original deve permanecer visível.');
    check(!env.elements.checkout.hidden, 'A compra deve continuar disponível para conferir a cotação.');
  }
  for (const status of ['verificacao', 'iniciado', 'pendente']) {
    const env = await fixture({order: {...pendingOrder(), status, redirect: null}});
    await env.pay('Pix');
    check(env.windows[0].closed, 'Pedido sem URL não deve deixar janela vazia: ' + status);
    check(!env.link(), 'Pedido sem URL não deve gerar link vazio.');
  }
  {
    const env = await fixture({order: {...pendingOrder(), pagamento: 'Paga', redirect: null}});
    await env.pay('Cartao');
    check(env.windows[0].closed && !env.link(), 'Recuperar pedido pago deve fechar a preparação, sem checkout.');
  }
  {
    const env = await fixture({free: true, order: {...pendingOrder('Cortesia'), valor: 0, pagamento: 'Paga', redirect: null}});
    await env.pay('Cortesia');
    check(!env.windows.length && !env.trace.includes('open'), 'Cortesia não deve abrir janela da K8.');
    check(env.elements.status.children[0].children[0].textContent === 'Pagamento confirmado', 'Cortesia deve manter a confirmação na loja.');
  }
  {
    const env = await fixture({gate: true});
    const first = env.pay('Pix'); const second = env.pay('Cartao');
    check(env.windows.length === 1 && env.trace.filter(item => item === 'checkout').length === 1, 'Clique repetido durante envio não deve abrir nem criar outro pagamento.');
    env.release(); await Promise.all([first, second]);
    env.currentOrder = {...env.currentOrder, pagamento: 'Paga', redirect: null};
    const count = env.trace.filter(item => item === 'status').length;
    await Promise.all([env.win.dispatch('focus'), env.doc.dispatch('visibilitychange')]);
    check(env.trace.filter(item => item === 'status').length === count + 1, 'Foco e visibilidade simultâneos devem compartilhar a consulta do pedido.');
    env.root.remove();
    const after = env.trace.filter(item => item === 'status').length;
    await env.win.dispatch('focus');
    check(env.trace.filter(item => item === 'status').length === after, 'Produto removido não deve consultar pedido ao receber foco.');
  }

  {
    const env = await fixture({email: true});
    check(!env.emailBox.hidden && env.emailInput.required, 'Confirmação habilitada deve mostrar e exigir e-mail.');
    await env.pay('Pix');
    check(env.validityReported && !env.windows.length && !env.trace.includes('checkout'), 'E-mail obrigatório vazio deve bloquear antes da janela e da cobrança.');
    env.emailInput.value = 'endereco-invalido';
    await env.pay('Cartao');
    check(!env.windows.length && !env.trace.includes('checkout'), 'E-mail inválido não deve abrir a K8.');
    env.emailInput.value = 'responsavel@example.invalid';
    await env.emailInput.dispatch('change');
    check(env.savedContact.email === env.emailInput.value && env.savedContact.reminder === '0', 'Contato deve salvar antes de emitir pedido, sem autorizar lembrete automaticamente.');
    env.reminder.checked = true;
    await env.reminder.dispatch('change');
    check(env.savedContact.reminder === '1' && env.savedContact.token === 'contexto-teste', 'Preferência de lembrete deve salvar com o contexto do aluno.');
    await env.pay('Pix');
    check(env.checkoutContact.email === env.emailInput.value && env.checkoutContact.reminder === '1', 'Checkout deve enviar o e-mail e a preferência ao servidor.');
    check(env.windows[0].url === env.currentOrder.redirect, 'Pagamento com e-mail deve continuar abrindo em outra janela.');
  }
  {
    const env = await fixture({email: true, emailRequired: false});
    check(!env.emailInput.required && !env.reminder.checked, 'Somente lembrete não deve exigir e-mail nem pré-marcar a preferência.');
    env.reminder.checked = true;
    await env.reminder.dispatch('change');
    check(env.emailInput.required, 'Optar pelo lembrete deve exigir e-mail.');
    env.reminder.checked = false;
    await env.reminder.dispatch('change');
    check(!env.emailInput.required, 'Desmarcar lembrete deve restaurar e-mail opcional.');
    await env.pay('Boleto');
    check(env.checkoutContact.email === '' && env.checkoutContact.reminder === '0' && env.windows.length === 1, 'Sem confirmação e sem lembrete é possível comprar sem e-mail.');
  }
  {
    const env = await fixture({email: true, prefill: 'salvo@example.invalid', reminder: true});
    check(env.emailInput.value === 'salvo@example.invalid' && env.reminder.checked, 'Nova consulta deve recuperar o contato e a preferência já salvos.');
    env.emailInput.value = 'novo@example.invalid'; env.reminder.checked = false;
    env.elements.coupon.fields = {cupom: ''};
    await env.elements.coupon.dispatch('submit');
    await settle();
    check(env.emailInput.value === 'novo@example.invalid' && !env.reminder.checked, 'Atualizar cotação não deve sobrescrever o contato que a pessoa está editando.');
    check(env.savedContact.email === 'novo@example.invalid', 'Aplicar cupom deve salvar o contato atual sem restaurar o endereço antigo.');
  }
  {
    const env = await fixture({email: true, emailActive: false});
    check(env.emailBox.hidden, 'Produtos sem envio devem manter o campo oculto.');
    await env.pay('Cartao');
    check(env.checkoutContact.email === null && env.windows.length === 1, 'Envio desligado deve preservar a compra anterior, sem campo de e-mail.');
  }
  {
    const env = await fixture({payBoleto: true});
    await env.pay('Boleto');
    check(!env.addressBox.hidden && !env.addressBox.disabled && env.addressValidityReported, 'Boleto PAY deve revelar e validar endereço.');
    check(!env.windows.length && !env.trace.includes('checkout'), 'Endereço vazio bloqueia antes da janela e de qualquer pedido.');
    const address = {cep: '01234-567', endereco: 'Rua de Teste', numero: '42', bairro: 'Centro', cidade: 'São Paulo', uf: 'SP', complemento: ''};
    env.addressInputs.forEach(field => { field.value = address[field.name.replace('pay_', '')]; });
    await env.pay('Boleto');
    check(env.checkoutAddress.cep === address.cep && env.checkoutAddress.uf === address.uf && env.checkoutMethod === 'Boleto', 'Endereço preenchido acompanha o checkout de boleto.');
    check(env.windows.length === 1 && env.trace.indexOf('open') < env.trace.indexOf('checkout'), 'Boleto válido mantém abertura no clique antes da requisição.');
  }
  for (const method of ['Pix', 'Cartao']) {
    const env = await fixture({payBoleto: true});
    await env.pay(method);
    check(env.addressBox.hidden && env.addressBox.disabled && env.windows.length === 1, 'Endereço não bloqueia nem aparece para ' + method);
    check(Object.values(env.checkoutAddress).every(value => value === null), 'Endereço não é enviado no pagamento por ' + method);
  }
  {
    const destination = 'https://checkout.infinitepay.com.br/fixture/pedido';
    const env = await fixture({infinite: true, email: true, emailActive: false, emailRequired: false,
      methods: ['Pix', 'Cartao'], order: {...pendingOrder('InfinitePay'), provedor: 'InfinitePay', redirect: destination}});
    check(env.buttons.filter(button => !button.hidden).map(button => button.dataset.method).join() === 'InfinitePay', 'O produto abre um único checkout da InfinitePay.');
    check(!env.phoneBox.hidden && !env.emailBox.hidden && !env.emailInput.required, 'Contato opcional disponível para preencher o checkout.');
    check(env.root.selectors['[data-k8-reminder-label]'].hidden, 'E-mail de checkout não ativa lembretes.');
    check(!env.elements['payment-terms'].textContent.includes('6x'), 'Parcelas da K8 não devem ser anunciadas na InfinitePay.');
    env.emailInput.value = 'familia@example.invalid';
    await env.emailInput.dispatch('blur');
    env.phone.value = '(11) 99888-7766';
    await env.pay('InfinitePay');
    check(env.checkoutMethod === 'InfinitePay' && env.checkoutPhone === env.phone.value && env.checkoutContact.email === env.emailInput.value, 'O checkout recebe contato e provedor da compra.');
    check(!env.trace.includes('save_cart'), 'Pré-preencher o e-mail não inscreve o responsável em lembretes.');
    check(env.windows[0].document.title.includes('InfinitePay') && env.windows[0].url === destination && env.link()?.href === destination, 'Pagamento e link de continuação usam a InfinitePay.');
  }
  {
    const env = await fixture({infinite: true, savedPhone: true});
    await env.pay('InfinitePay');
    check(env.phoneBox.hidden && env.checkoutPhone === null, 'Telefone já cadastrado dispensa digitação.');
  }
  {
    const env = await fixture({infinite: true, methods: []});
    check(env.buttons.every(button => button.hidden) && env.elements['payment-terms'].textContent.includes('secretaria'), 'Produto incompatível não oferece checkout.');
  }
  return checks;
}

runPaymentWindowTests(
  fs.readFileSync(path.join(__dirname, '../assets/app.js'), 'utf8'),
  (source, context) => vm.runInNewContext(source, context, {filename: 'app.js', timeout: 2000})
).then(checks => {
  console.log(`${checks} verificações de abertura do pagamento e contato aprovadas.`);
}).catch(error => {
  console.error(error);
  process.exitCode = 1;
});
