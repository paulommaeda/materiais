# Alterações

## Plugin 2.9.0

- Acrescenta InfinitePay ao seletor de provedor para novas compras. A atualização respeita a configuração instalada. Os pedidos continuam vinculados à conta e ao provedor originais.
- Envia o valor calculado pelo plugin, o nome do responsável identificado, o e-mail da compra e o telefone daquele responsável. Cada link aceita um pagamento e tem vencimento.
- Registra a confirmação recebida por webhook ou retorno após conferir a referência, o método e o valor pela API. O painel também permite consultar a transação e a fatura. Reenvios da mesma confirmação são reconhecidos.

## Plugin 2.8.5

- Confere o instrumento pelos campos Tipo e TipoPagamento do PAY, na consulta por ID e na busca automática. Um Tipo reconhecido pode confirmar cartão, Pix ou boleto mesmo quando TipoPagamento não está definido.
- Mantém a recusa de instrumentos reconhecidos contraditórios e não confirma quando nenhum campo identifica um método suportado. Não deduz o significado de códigos numéricos pela posição dos enums.
- Normaliza os rótulos de cartão de crédito e preserva todas as verificações de pedido, CPF, ID, estado e valores integrais antes de gravar Paga.
- Mostra os dois campos de método no resumo administrativo e na mensagem de divergência, usando apenas rótulos seguros.
- Reproduz a recusa por método e o descarte na busca do pacote 2.8.4; verifica recuperação manual e automática após atualizar, sem criar outra cobrança.

## Plugin 2.8.4

- Recupera pedidos presos ao vínculo de uma tentativa antiga pendente, buscando uma aprovação única e correspondente antes de atualizar o mesmo pedido para Paga.
- O vínculo administrativo consulta a tentativa anterior antes de substituí-la e registra os dois IDs no histórico. Pagamentos já confirmados e pedidos em conferência mantêm o vínculo protegido.
- Confere a gravação do status e do ID no banco antes de responder sucesso; uma gravação sem efeito gera erro e preserva a pendência.
- Exibe Última consulta PAY no painel, com estado retornado, valores, transação e situação registrada, inclusive quando a consulta não encontra aprovação e não há erro.
- Consultar e vincular informam a situação efetivamente registrada, em vez da mensagem genérica de alteração salva. O resumo não contém CPF, nome ou dados do cartão e não é enviado ao comprador.
- Testes reproduzem a pendência da 2.8.3 e verificam recuperação, gravação, painel, ambiguidade e proteção do histórico, sem criar pagamentos reais.

## Plugin 2.8.3

- Separa definitivamente ID de checkout e ID da transação; não consulta o checkout como se fosse um pagamento.
- Lê Identificador/IdentificadorCheckout do callback PAY e o ID no GET de recuperação, usando-os apenas como pistas para consulta autenticada.
- Recupera pagamentos por critérios de data/método e identificação do pedido, confirmando o ID real individualmente e recusando busca ambígua.
- Aceita a descrição exata do pedido quando número/referência não foram retornados; mantém as verificações de pagador, valor integral, método, estado e ID.
- Congela a descrição enviada e não prende o pedido ao identificador de uma tentativa não paga.
- Detalha os campos divergentes e preserva erros de consulta/vínculo para administradores, com documentos e credenciais mascarados.
- Testes com R$ 0,23, IDs distintos e payload oficial de callback; mantém a compra já paga sem emitir outra cobrança.


## Plugin 2.8.2

- PAY para novos cartões, Pix e boletos pelo checkout hospedado v2; credenciais próprias para produção e testes. Pedidos e credenciais COB anteriores preservados.
- Referências UUID de 36 caracteres em novas compras, com validação local antes de criar o checkout; referências antigas mantidas nas consultas.
- Consulta pelo ID da transação vinculada ou pelo identificador recebido no checkout, com alternativa por referência quando aplicável.
- Vínculo administrativo de transação PAY já existente após conferir identificador, número do pedido, comprador, valor integral e método. Recupera confirmação sem gerar outro pagamento.
- URL de confirmação assinada e página de retorno para novos checkouts. Avisos do navegador e da notificação só provocam consulta autenticada; não declaram pagamento por conta própria.
- Preserva parcelamento por data e impede repetição de criação em falhas incertas. Mantém entregas e a devolução física registráveis após estorno remoto.
- GitHub Actions executa também os testes PAY e verifica os pacotes antes de publicação. O gerador preserva o ZIP validado e rejeita mudança de conteúdo sem nova versão.

## Plugin 2.8.1

- Corrige a referência PAY que excedia 36 caracteres. O histórico não é truncado nem renomeado e tentativas anteriores não são reenviadas automaticamente.

## Plugin 2.8.0

- Integração inicial de PAY para os três meios, com ambiente por pedido, endereço para boleto e confirmação por referência.
- Mantém o COB para o histórico e exige conferência administrativa antes de liberar uma tentativa de pagamento incerta.


## Plugin 2.7.0

- Confirmação de compra após pagamento confirmado, inclusive cortesia, com assunto e texto próprios por produto.
- Recuperação de carrinhos antes do pedido e de pagamentos pendentes, com espera configurável, contato válido e preferência de lembrete.
- Editor visual e 19 marcadores de personalização; links de pagamento, acompanhamento e cancelamento dos lembretes.
- Coleta de e-mail no checkout quando habilitada. Validação acontece antes de criar o pedido ou chamar a K8; o endereço fica registrado no pedido.
- Fila pelo WP-Cron e envio pelo wp_mail, aproveitando o SMTP existente sem alterar o remetente. Histórico por produto, até três tentativas e nova tentativa manual.
- Conferência do pagamento na K8 antes da recuperação, respeito a produto/turma/vínculo ativos e descadastro. Produtos ocultos podem manter confirmações de compras já pagas.
- Opções desligadas inicialmente, sem disparo retroativo. Identificador único de cada mensagem evita repetições normais; envios interrompidos ficam para conferência no SMTP.
- Testes JavaScript do contato, integração real com WordPress/MariaDB e comunicação financeira/e-mails simulados no GitHub Actions.
- Mantém o checkout K8 em outra janela. Não implementa checkout transparente.

## Plugin 2.6.1

- Checkout K8 abre em outra janela, mantendo a loja e o acompanhamento do pedido abertos.
- A janela é preparada no clique antes da requisição; se o navegador bloquear ou o comprador fechar a janela, o botão Continuar pagamento na K8 permite abrir o checkout separado.
- Cortesias não abrem janela. Falhas de cobrança e pedidos sem checkout fecham a janela de espera.
- Links de continuação abrem com proteção de opener e informam a abertura em nova janela à tecnologia assistiva.
- Retornar à loja atualiza a situação do pedido, sem emitir outro pagamento. Cliques repetidos durante o envio são ignorados.
- Acrescenta testes JavaScript do fluxo com janelas e RPC simulados e geração dos pacotes pelo GitHub Actions após verificação. Checkout transparente não foi implementado.

## Plugin 2.6.0

- Campo Situação do produto com desativação total e ação rápida de desativar/reativar na lista administrativa.
- Produto desativado não aparece em catálogo ou shortcode, retorna 404 no link direto e bloqueia operações públicas. Disponibilidade é revalidada no navegador para ocultar conteúdo antigo de compra.
- Retira o preço específico por turma do editor, das operações de administração e dos cálculos. Novas compras usam o preço normal do produto e suas faixas por data; produtos ativos exigem preço normal.
- Adiciona Excluir faixa às tabelas de preço e parcelamento por data, com confirmação e verificação de vínculo ao produto.
- Excluir faixas preserva as condições dos pedidos já emitidos. Cotações abertas são revalidadas antes de gerar novos pagamentos.
- Desativação mantém pedidos, estoque e entregas no painel administrativo.

## Plugin 2.5.0

- Escolha de Pix, boleto e cartão de crédito no cadastro de cada produto, com validação no servidor e exibição somente das opções aceitas.
- Limite padrão de 1 a 12 parcelas no cartão e faixas por data independentes por produto, com último dia inteiro e rejeição de sobreposição.
- Catálogo e compra mostram o parcelamento vigente. Mudança de preço, métodos ou parcelas exige nova confirmação antes de gerar o pedido.
- Novo cartão usa link K8 individual de valor fixo, não reutilizável, com os campos documentados `ParcelaFixa`/`ParcelaFixaQtd`; leitura de retorno confere as condições antes de redirecionar.
- Pedido registra limite e período aplicados. Atualizar o produto não modifica condições de pedidos já emitidos, inclusive os cartões anteriores à atualização.
- Consulta de link e cobrança para confirmar pagamento, integração com WP-Cron, conciliação de falhas e cancelamento com desativação de link e conferência de transações pendentes.
- Guia de configuração e homologação em `docs/PAGAMENTO-POR-PRODUTO.md`.

## Plugin 2.4.0

- Seleção explícita das turmas disponíveis no cadastro de cada produto; novos produtos exigem pelo menos uma turma.
- Editor reúne cadastro, turmas, preço normal, preço por data, publicação e preços específicos por turma no contexto do produto aberto.
- O preço normal não libera novas turmas. Consulta por CPF, cotação e checkout conferem a seleção no servidor, inclusive quando o comprador manteve a página aberta.
- Preços e promoções para turmas não selecionadas ficam sem efeito; cadastro de novos preços e faixas só aceita as turmas do produto.
- Catálogo considera apenas preços de turmas liberadas e oculta produtos sem combinação válida de turma/preço. Dashboard filtra adesão e pendências pelo produto.
- Importar uma turma nova não a libera automaticamente nos produtos. A lista anterior é convertida em seleção explícita na atualização, sem repor turmas removidas depois.
- Pedidos e entregas anteriores continuam acessíveis, preservando valores e histórico.

## Plugin 2.3.0

- Corrige o registro da página Alunos após o menu pai, eliminando a falha de acesso ao importador no painel.
- Importação por cabeçalhos, com ordem variável, nomes usuais em português e colunas opcionais; mantém o CSV legado de dez colunas.
- Aceita UTF-16 e tabulação do Excel, diretiva `sep=;` e colunas opcionais vazias no final.
- Mostra o limite real de upload da hospedagem e trata erros de upload e POST acima do limite sem perder a página de retorno.
- Adiciona validação do arquivo sem importar e avisos para alunos sem vínculo por CPF ou com busca configurada em base externa.
- Nova API REST autenticada para JSON e CSV, com Senhas de aplicação, validação sem gravação, atualização por RA e substituição total explícita.
- API aceita vários responsáveis, preserva IDs na atualização, registra resumo no painel e mantém a gravação transacional.
- Exemplos de integração, formatos, limites e respostas em `docs/API-ALUNOS.md`.

## Plugin 2.2.0

- Cadastro de faixas de desconto por data, em percentual ou preço promocional, com início opcional, término inclusive e restrição por turma.
- Preço original riscado, preço com desconto e data limite no catálogo e no fluxo de compra.
- Cálculo no servidor e nova confirmação quando o preço mudar ou a promoção terminar com a página aberta.
- Controle explícito de acumulação com cupons; sem acumulação, prevalece o melhor preço sem consumir cupom desnecessário.
- Atualização dos preços no catálogo aberto, incluindo mudanças de período, e preservação da condição gravada em pedidos existentes.
- Registro da promoção e dos valores original e promocional no pedido.

## Plugin 2.1.0

- Incorpora o Sistema de Alunos — Busca Direta 4.1.0, com importação CSV, consolidação de responsáveis e reaproveitamento das tabelas existentes.
- Passa a usar todos os vínculos RA/CPF na consulta e na autorização de compra, incluindo responsáveis adicionais.
- Adiciona categoria, imagem, publicação na home e ordem de exibição por produto.
- Oferece catálogo público e páginas de compra geradas automaticamente, além dos shortcodes anteriores.
- Adiciona canal de atualizações pelo GitHub com conferência SHA-256 dos pacotes e consulta pelo painel WordPress.
- Preserva pedidos, cupons, saldos, assinaturas e histórico da versão 2.0.0.

## Tema BMT Educacional 1.0.0

- Logo BMT original e identidade em azul, ciano e tons neutros.
- Home responsiva com apresentação, categorias, produtos reais do plugin e orientação de compra.
- Catálogo filtrável, imagens opcionais e integração com o fluxo completo por produto.
- Logo, textos, menu e contatos configuráveis; funcionamento sem dependência de fontes ou bibliotecas externas.
- Atualizações pelo mesmo repositório, inclusive quando o plugin estiver desativado e o tema ativo.
