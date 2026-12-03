# BMT Comercial — materiais e eventos para escolas

Site WordPress com cadastro e importação de alunos, catálogo público, compra por aluno, cupons, estoque e entregas. O plugin oferece K8 e InfinitePay.

## Checkout opcional da InfinitePay na versão 2.9.0

Em **K8 Produtos → Configurações**, preencha a InfiniteTag e a chave de API da sua conta. É possível guardar as credenciais enquanto usa a K8. Para usar a InfinitePay, habilite o Checkout Integrado na sua conta, selecione **InfinitePay** em **Novas compras → Provedor de pagamento** e salve. Para voltar à K8, selecione novamente **K8 PAY** ou **K8 COB**. Cada pedido guarda o seu provedor.

O plugin envia o preço final calculado pelas regras de produto, turma, promoção e cupom. O link aceita um pagamento e vence no primeiro prazo aplicável entre produto, promoção e cupom. O nome do responsável, o e-mail informado na compra e o telefone vinculado àquele CPF e aluno seguem preenchidos quando disponíveis. A família pode completar os dados e verificar o contato na InfinitePay.

O cartão deve estar habilitado no produto. O Pix também aparece se estiver habilitado. Boleto e limites de parcelas por data são recursos dos modos K8. No modo InfinitePay, as parcelas e as taxas seguem a conta do lojista.

O aviso de pagamento chega ao WordPress por HTTPS, mesmo quando a família fecha o navegador. O plugin confirma a transação e o valor original em `/payment_check`. Se for preciso conferir um pagamento manualmente, abra o pedido no painel e use **Conferir pagamento na InfinitePay** com a transação e a fatura. Os e-mails seguem as preferências de cada produto. [Documentação da InfinitePay](https://www.infinitepay.io/checkout-documentacao).

## Pagamentos PAY e atualização pelo WordPress

A versão 2.8.5 reúne cartão, Pix e boleto pelo checkout hospedado K8 PAY, com credenciais próprias por ambiente, consulta por identificador, confirmação pelo servidor e página de retorno. Os pedidos antigos mantêm seu provedor COB e suas condições registradas. A instalação preserva o provedor atual até o administrador escolher PAY nas configurações. [Guia de migração](k8-produtos/MIGRACAO-PAY.md).

Se o cartão já foi pago e a referência não é localizada, preserve o pedido. Após atualizar, use **Consultar este pedido** ou **Vincular transação PAY existente**, informando o ID da operação aprovada no PAY. A confirmação depende da conferência pela API; não é necessário cancelar a compra nem pagar novamente. [Recuperação do pagamento e retorno](docs/RETORNO-PAY.md). O checkout e a transação possuem IDs separados; a busca e o callback usam o identificador real do pagamento. A 2.8.5 também recupera vínculos antigos de tentativas pendentes, confere a gravação do status e mostra **Última consulta PAY** mesmo sem erro. [Pagamento conferido e pedido pendente](k8-produtos/CORRECAO-STATUS-PAY.md).

As alterações deste plugin são publicadas no GitHub com pacote e manifesto para atualização pelo WordPress. Em **K8 Produtos → Configurações**, use **Verificar atualizações**; depois instale em **Painel → Atualizações**. O canal respeita a preferência de atualização automática escolhida no site. Pacotes de versões anteriores são preservados e o SHA-256 anunciado precisa corresponder ao ZIP.

A conferência PAY usa **Tipo** e **TipoPagamento** para reconhecer cartão, Pix e boleto. Um campo não definido não invalida o instrumento confirmado pelo outro; campos reconhecidos contraditórios continuam bloqueados. [Correção da forma de pagamento](k8-produtos/CORRECAO-METODO-PAY.md).

## Instalar

1. Faça backup do WordPress e do banco antes de migrar os plugins anteriores.
2. Baixe [k8-produtos-2.9.0.zip](https://raw.githubusercontent.com/paulommaeda/materiais/main/dist/k8-produtos-2.9.0.zip) e instale em **Plugins → Adicionar plugin → Enviar plugin**. Se já usa a versão 2.0.0, substitua por esta uma vez para habilitar o canal de atualização.
3. Baixe [bmt-educacional-1.0.0.zip](https://raw.githubusercontent.com/paulommaeda/materiais/main/dist/bmt-educacional-1.0.0.zip), instale em **Aparência → Temas → Adicionar tema → Enviar tema** e ative **BMT Educacional**.
4. Abra **K8 Produtos → Alunos**. A base anterior `lista_alunos_v4` e os vínculos de `sba_guardians` são reaproveitados. Importe o CSV quando precisar atualizar o cadastro.
5. Em **K8 Produtos → Produtos e preços**, abra ou crie um produto, selecione suas turmas e cadastre categoria, descrição, imagem opcional e preço normal do produto. Marque **Exibir este produto na home e no catálogo**.
6. Confira as credenciais e os endpoints em **K8 Produtos → Configurações**. Homologue uma cobrança na sua conta K8 antes de liberar pagamentos reais.

O tema assume a apresentação da página inicial ao ser ativado. Produtos ativos, publicados e com preço configurado aparecem automaticamente na home, com filtros para didáticos, paradidáticos e eventos. Cada produto abre sua página de compra sem exigir criar uma página ou colar um shortcode. As páginas antigas com shortcode continuam disponíveis.

Não instale o ZIP do repositório inteiro como plugin ou tema: os dois pacotes de `dist/` são instalados separadamente. Nenhuma instalação no seu site é realizada pelo simples envio do código ao GitHub.

## Atualizações pelo painel

Plugin e tema usam o sistema de atualização do WordPress, com os manifestos `updates/plugin.json` e `updates/theme.json` deste repositório público. As atualizações aparecem em **Painel → Atualizações**; no plugin também há um botão **Verificar atualizações** em Configurações.

A atualização automática pode ser ligada ou desligada pelo administrador na tela de plugins ou temas. O código não muda essa preferência. Cada pacote é conferido por SHA-256 antes de ser instalado. O repositório não exige token no WordPress enquanto permanecer público.

O workflow `wordpress-packages.yml` confere JavaScript e sintaxe PHP, executa os testes de abertura do checkout e usa `scripts/build.py` para publicar os ZIPs e os manifestos na própria branch. Ele roda em `main` e nas branches de preparação `codex/release-*`, com o token temporário do GitHub limitado à escrita do repositório. A geração é interrompida se uma verificação falhar. O passo a passo manual continua disponível:

Para publicar uma próxima versão:

1. Faça as alterações e aumente o número da versão. No plugin, atualize tanto o cabeçalho quanto `K8PROD_VERSION`; no tema, o cabeçalho de `style.css`.
2. Atualize `CHANGELOG.md` e execute `python3 scripts/build.py`.
3. Faça commit e push do código, dos novos ZIPs e dos manifestos na branch `main`. Preserve os pacotes de versões já publicadas.
4. No WordPress, use **Verificar atualizações**. A consulta normal usa cache de até uma hora e segue a agenda do próprio WordPress.

Não basta editar arquivos PHP sem gerar os pacotes e aumentar a versão. Os sites só recebem uma atualização quando o manifesto anunciar uma versão maior. O canal depende de acesso HTTPS do servidor a `raw.githubusercontent.com`.

## E-mails por produto

Em **Produtos e preços → editar produto → E-mails deste produto**, ative a confirmação após pagamento e/ou o lembrete de carrinho abandonado. Personalize assunto e mensagem no editor, usando marcadores como `[nome_responsavel]`, `[nome_aluno]`, `[produto]`, `[valor]`, `[numero_pedido]` e `[link_pagamento]`. O envio usa o SMTP já configurado no WordPress, pelo `wp_mail()`.

O checkout coleta o e-mail do comprador. A confirmação exige um endereço válido; a recuperação depende de a pessoa escolher receber lembrete. O prazo padrão é de 60 minutos, configurável no produto. A fila roda a cada cinco minutos pelo WP-Cron, com histórico, até três tentativas e repetição manual após falha. As opções começam desligadas e não geram disparos retroativos para pedidos antigos. [Guia dos e-mails](docs/EMAILS-POR-PRODUTO.md).

## Turmas e preços por produto

Em **K8 Produtos → Produtos e preços**, abra o produto que deseja configurar. No cadastro ficam **Turmas disponíveis para este produto**, **Preço normal deste produto** e **Preço por data deste produto**. Cada produto tem sua própria seleção, preços e faixas de promoção; não há liberação geral de turmas por preço.

1. Marque as turmas que poderão comprar. A lista usa as turmas da base de alunos; se necessário, informe outras turmas no campo próprio, uma por linha. É necessário escolher ao menos uma turma para salvar.
2. Cadastre o preço normal do produto, válido para as turmas selecionadas. Esse campo é obrigatório para produtos ativos. O cadastro de preço específico por turma foi retirado; valores antigos por turma não participam de novas compras.
3. Salve o produto e, na mesma tela, use **Preço por data deste produto**. A faixa pode abranger as turmas selecionadas nesse produto ou apenas uma delas.

Uma turma não selecionada não pode gerar nova compra, mesmo que exista um preço ou desconto antigo para ela. O catálogo considera o preço normal do produto e as promoções aplicáveis às turmas liberadas; o dashboard usa essa seleção nas pendências e na adesão. Pedidos já emitidos conservam os valores históricos e a administração no painel. O acompanhamento público depende de o produto continuar ativo.

Turmas novas importadas pelo painel ou pela API aparecem como opções para seleção; não são liberadas automaticamente nos produtos. A migração das versões anteriores preserva a seleção de turmas. Produtos que só tinham preço por turma precisam receber um preço normal no produto para voltar a aparecer no catálogo. Nenhum preço normal é inventado a partir de valores distintos por turma; os pedidos anteriores conservam seus valores.

### Desativar e ocultar o produto

No editor, use **Situação do produto → Desativado — ocultar totalmente do site** e salve. Também há um botão **Desativar produto** na lista, para alterar a visibilidade sem precisar preencher o restante do cadastro. O produto fica fora da home, dos catálogos e dos shortcodes; seu link direto retorna página não encontrada (404), e as operações públicas ficam bloqueadas. O painel mantém produto, pedidos, estoque e entregas para administração e permite reativar depois.

As telas de compra conferem a disponibilidade ao abrir ou voltar à página, incluindo conteúdo de shortcode servido de cache. O catálogo consulta os produtos disponíveis novamente. Após atualizar ou mudar a visibilidade, limpe o cache da home/CDN quando houver cache externo.

### Excluir faixas de preço ou parcelamento

Nas tabelas **Preço por data deste produto** e **Parcelamento por data deste produto**, use **Excluir faixa**. A confirmação remove somente a faixa escolhida naquele produto. Os botões de ativar/desativar continuam disponíveis para pausar sem excluir.

Excluir uma faixa ativa faz as novas compras usarem as condições que restarem, incluindo preço normal e parcelamento padrão. A compra aberta exige nova confirmação quando a condição mudou. Pedidos já emitidos conservam os valores, nomes e limites registrados, mesmo depois de a faixa ser excluída.

### Formas de pagamento e parcelamento por data

O pagamento na K8 abre em **outra janela**, mantendo a loja aberta para acompanhar o pedido. Se a abertura for bloqueada ou a janela for fechada, use **Continuar pagamento na K8**. Ao voltar à loja, a situação é consultada novamente; também é possível usar **Atualizar situação**. O navegador pode abrir uma aba separada, especialmente no celular. Cortesias são confirmadas na própria loja.

No cadastro do produto, marque **Pix**, **Boleto** e/ou **Cartão de crédito** e escolha o limite de parcelas fora dos períodos especiais. Depois de salvar, use **Parcelamento por data deste produto** para definir faixas de 1 a 12 parcelas com início e término. Exemplo: padrão de 6x e faixa de 10x até 30/11. Os períodos ativos do mesmo produto não podem se sobrepor; o último dia é incluído por inteiro no fuso do site.

O catálogo e a compra mostram o parcelamento vigente. O servidor rejeita métodos desabilitados e condições antigas antes de gerar o pagamento. Cada pedido conserva seu limite registrado. Com PAY selecionado, os três métodos utilizam o checkout hospedado v2 e cada cartão recebe o limite de parcelas vigente. Com COB selecionado, o cartão usa link individual e Pix/boleto usam cobrança avulsa. Cada pedido continua sendo consultado no seu provedor de origem.

Na atualização, produtos anteriores continuam com as três formas habilitadas, e novos cartões começam com padrão de **1x** até você ajustar o produto. Pedidos existentes conservam o fluxo e as condições anteriores. Veja o [guia de configuração, integração e homologação](docs/PAGAMENTO-POR-PRODUTO.md).

### Preço por data

No produto aberto, use **Preço por data deste produto**. Cadastre o nome, o tipo (percentual ou preço promocional), a data inicial opcional e a data final. Você pode criar várias faixas e restringi-las a uma turma.

Durante a vigência, o catálogo e a compra mostram o preço original riscado, o valor menor e **“Até DD/MM/AAAA”**. O último dia é incluído por inteiro no fuso configurado em **Configurações → Geral** do WordPress. Depois, o preço normal volta automaticamente. Quando houver mais de uma faixa válida, vale o menor preço; as faixas não são somadas.

A opção **Permitir acumular com cupom** começa desmarcada. Sem ela, aplica-se o melhor preço entre a promoção e o cupom, e um cupom que não reduzir o valor não é consumido. Com a opção marcada, o cupom é aplicado sobre o preço promocional.

O valor é conferido no servidor ao gerar o pedido. Se a promoção vencer ou o preço mudar depois da consulta, o comprador precisa conferir e confirmar o novo valor. Pedidos já gerados conservam os valores registrados, mesmo após o fim da campanha. O catálogo consulta novamente os preços ao abrir ou voltar à página e nas mudanças de período; após atualizar o plugin, limpe o cache da home/CDN para carregar os novos recursos.

## Sistema de alunos incorporado

A integração foi feita a partir do **PHP Sistema de Alunos — Busca Direta 4.1.0** fornecido por Paulo Maeda. O guia antigo anexado descrevia SMS/NX de uma versão anterior; o código atual não usa OTP, SMS, NX nem consulta financeira externa, e esse funcionamento foi mantido.

- Importação CSV com cabeçalhos em qualquer ordem, colunas opcionais, separadores e codificações do Excel; [modelo](k8-produtos/assets/modelo-alunos.csv). O formato antigo de dez colunas continua aceito.
- Validação do arquivo sem gravar, limite de upload real da hospedagem e mensagens específicas de erro.
- API autenticada de importação por JSON ou CSV: **POST `/wp-json/k8-produtos/v1/alunos/importar`**, com Senha de aplicação de administrador. A URL do site aparece no menu Alunos; consulte os [exemplos e o contrato da API](docs/API-ALUNOS.md).
- RA repetido consolida vários responsáveis. O terceiro responsável e os seguintes também podem consultar e comprar para o aluno.
- CPF com dígito inválido, colunas incorretas ou dados conflitantes de um mesmo RA interrompem a importação antes de alterar a base.
- Importação incremental substitui todos os vínculos de cada RA enviado. A opção de substituição total remove alunos e vínculos ausentes no CSV, preservando pedidos e entregas históricos.
- A gravação é transacional. Uma importação bem-sucedida encerra os contextos temporários de compra, exigindo nova consulta por CPF.
- A base já existente é mantida; vínculos adicionais não são reduzidos às duas colunas antigas.

Os antigos plugins de pagamento, materiais, dashboard e o sistema de alunos são desativados ao ativar o plugin unificado. Remova também cópias avulsas desses códigos em temas, mu-plugins ou snippets. Não reative os plugins antigos sobre a base unificada.

A versão 2.3.0 também corrige a ordem de registro do submenu Alunos, que podia fazer o WordPress negar acesso à página de importação.

## Shortcodes e administração

| Uso | Shortcode |
| --- | --- |
| Catálogo completo | `[k8_catalogo]` |
| Somente eventos | `[k8_catalogo categoria="evento"]` |
| Fluxo completo de um produto | `[k8_produto id="1"]` |
| Dashboard com seletor de produto | `[k8_dashboard]` |
| Painel iniciando nas entregas | `[k8_dashboard produto="1" aba="deliveries"]` |
| Busca antiga vinculada a um produto | `[buscar_aluno produto="1"]` |

Os IDs são exemplos. Use os IDs exibidos no painel. `[buscar_aluno]` sem atributo abre o produto legado quando ele existir; sem produto legado, apresenta o catálogo. Não há redirecionamento para uma página fixa nem CPF/RA em parâmetros de URL.

No dashboard, selecione o produto para administrar pedidos, estoque, entregas, cupons e histórico. Produtos podem ter entrega única ou duas etapas/semestres. A assinatura registra quem recebeu; desfazer exige justificativa e estorna as quantidades da entrega. A venda não reserva estoque.

## Identidade e conteúdo

O tema usa a logo BMT fornecida, com azul, ciano e tons neutros. Em **Aparência → Personalizar → BMT — Página inicial**, é possível alterar o título, a apresentação e os canais de contato. Logo e menu também são configuráveis no Personalizador.

Nenhum produto, aluno, estoque, telefone ou e-mail fictício é criado na instalação. A home mostra um estado vazio quando não há ofertas. A logo original está em `bmt-educacional/assets/logo-bmt.webp`.

## Requisitos e validação

WordPress 6.2+, PHP 7.4+ com OpenSSL, MySQL/MariaDB com InnoDB e GET_LOCK, e permissão de criar/alterar tabelas. Ative por site em redes multisite. Exclua páginas de compra e respostas de `admin-ajax.php` do cache de página/CDN.

Confira o [guia do plugin](k8-produtos/LEIA-ME.md), o [histórico](CHANGELOG.md) e o [relatório de validação](docs/VALIDACAO.md). Os testes usam bancos descartáveis cujo nome termina em `_test`; nunca execute as fixtures em produção.

O contrato de cobrança avulsa K8 foi mantido para Pix e boleto. O cartão novo usa o contrato documentado de links de pagamento com limite de parcelas por pedido. Consulta, cancelamento, sandbox e URL do checkout precisam ser confirmados na documentação da conta K8. Testes com respostas simuladas não substituem essa homologação.

Referências do WordPress: [Update URI de plugins](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/), [Update URI de temas](https://developer.wordpress.org/reference/hooks/update_themes_hostname/) e [tabelas com dbDelta](https://developer.wordpress.org/plugins/creating-tables-with-plugins/).
