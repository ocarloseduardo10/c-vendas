/**
 * Conteúdo das páginas institucionais do footer da C-Vendas.
 *
 * Cada entrada é renderizada pelo `InfoPageComponent` a partir do slug
 * recebido via rota (withComponentInputBinding liga `data.slug` ao input).
 *
 * O conteúdo é real e específico da C-Vendas (Brasília/DF, loja de moda),
 * com telefone (61) 99999-0000 e e-mail contato@cvendas.com onde faz sentido.
 * Não há placeholders vazios.
 */
export interface InfoSection {
  heading: string;
  body: string[];
}

export interface InfoPage {
  slug: string;
  title: string;
  subtitle: string;
  icon: string;
  updated: string;
  sections: InfoSection[];
}

export const INFO_PAGES: InfoPage[] = [
  {
    slug: 'sobre',
    title: 'Sobre a C-Vendas',
    subtitle: 'Moda, confiança e atendimento de pertinho — do Distrito Federal para todo o Brasil.',
    icon: 'house',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Quem somos',
        body: [
          'A C-Vendas nasceu em Ceilândia, no Distrito Federal, como uma loja de moda feminina e masculina focada em oferecer peças de marcas reconhecidas com preços justos e atendimento próximo. Trabalhamos com camisas, polos, camisetas, vestidos, ternos e calçados de marcas como Gucci, Valentino, Armani, Ralph Lauren, Calvin Klein, Nike, Adidas e Puma.',
          'Nossa missão é simples: democratizar o acesso a peças de qualidade, com transparência sobre estoque, preços e prazos, e tratar cada cliente como vizinho — porque, para nós, você é.',
        ],
      },
      {
        heading: 'Onde estamos',
        body: [
          'Loja física: Ceilândia — Distrito Federal, Brasília/DF.',
          'Atendimento por telefone: (61) 99999-0000.',
          'Atendimento por e-mail: contato@cvendas.com.',
          'Horário de atendimento: segunda a sexta, das 9h às 18h; sábado das 9h às 13h.',
        ],
      },
      {
        heading: 'Nossos valores',
        body: [
          'Transparência: preços, estoque e prazos informados com clareza, sem letra miúda.',
          'Respeito ao cliente: atendimento humano e respostas rápidas em todos os canais.',
          'Qualidade: seleção criteriosa de peças e marcas parceiras.',
          'Sustentabilidade: incentivamos o consumo consciente e o guarda-roupa cápsula — peças duráveis que valem o investimento.',
        ],
      },
      {
        heading: 'Carreiras',
        body: [
          'A C-Vendas cresce e, eventualmente, abre vagas em atendimento, logística e estilo. Envie seu currículo para contato@cvendas.com com o assunto "Carreiras — C-Vendas". Mantemos os currículos em banco por 6 meses.',
        ],
      },
    ],
  },
  {
    slug: 'termos',
    title: 'Termos de Uso',
    subtitle: 'Regras claras para o uso da loja online da C-Vendas.',
    icon: 'package',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Aceitação dos termos',
        body: [
          'Ao acessar e comprar no site da C-Vendas, você concorda com estes Termos de Uso. Se não concordar, não utilize a loja. Estes termos podem ser atualizados a qualquer momento; a data da última revisão consta no topo desta página.',
        ],
      },
      {
        heading: 'Cadastro e conta',
        body: [
          'Para finalizar compras você precisa de uma conta. Você se compromete a fornecer dados verdadeiros e a manter suas informações atualizadas. A senha é de uso pessoal e intransferível — você é responsável por manter sua conta segura.',
          'É proibido criar contas com dados de terceiros ou utilizar a loja para qualquer finalidade ilegal, abusiva ou fraudulenta.',
        ],
      },
      {
        heading: 'Produtos e preços',
        body: [
          'Tudo esforço é feito para manter imagens, descrições, preços e estoques atualizados. Em caso de erro tipográfico ou divergência, a C-Vendas poderá cancelar o pedido e reembolsar integralmente o valor pago antes da constatação.',
          'Os preços exibidos já incluem os impostos aplicáveis. Frete é calculado no checkout conforme o CEP de destino.',
        ],
      },
      {
        heading: 'Pedidos',
        body: [
          'O pedido é confirmado após a aprovação do pagamento. Você recebe por e-mail o número do pedido e o acompanhamento de status. O prazo de entrega começa a contar após a confirmação do pagamento.',
          'A C-Vendas reserva-se o direito de recusar ou cancelar pedidos em caso de suspeita de fraude ou inconsistência de dados.',
        ],
      },
      {
        heading: 'Propriedade intelectual',
        body: [
          'Todo o conteúdo do site (logotipo, textos, layout, fotos) é protegido por direitos autorais e marcas. É proibido reproduzir, copiar ou explorar comercialmente o conteúdo sem autorização prévia por escrito.',
        ],
      },
    ],
  },
  {
    slug: 'privacidade',
    title: 'Política de Privacidade',
    subtitle: 'Como a C-Vendas coleta, usa e protege seus dados — em conformidade com a LGPD.',
    icon: 'lock',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Dados que coletamos',
        body: [
          'Dados de cadastro: nome, e-mail, telefone e senha (armazenada de forma criptografada).',
          'Dados de pedido: produtos comprados, endereço de entrega, valor e forma de pagamento.',
          'Dados de navegação: páginas visitadas, dispositivo e origem do acesso, para melhorar a experiência.',
        ],
      },
      {
        heading: 'Para que usamos',
        body: [
          'Processar e entregar seus pedidos; prestar atendimento; enviar confirmações e novidades (apenas com seu consentimento); prevenir fraudes; cumprir obrigações legais e fiscais.',
        ],
      },
      {
        heading: 'Compartilhamento',
        body: [
          'Compartilhamos dados apenas com parceiros estritamente necessários à operação: gateway de pagamento, transportadora e provedor de e-mail. Nenhum dado é vendido a terceiros.',
        ],
      },
      {
        heading: 'Seus direitos (LGPD)',
        body: [
          'Você pode solicitar, a qualquer momento: acesso aos seus dados; correção; exclusão; portabilidade; e a revogação do consentimento para marketing. Para exercer qualquer direito, escreva para contato@cvendas.com com o assunto "LGPD — C-Vendas".',
          'Responderemos em até 15 dias úteis.',
        ],
      },
      {
        heading: 'Segurança',
        body: [
          'Adotamos medidas técnicas e organizativas para proteger seus dados: senhas com hash (não em texto puro), conexão HTTPS, controle de acesso e backups. Nenhum sistema é 100% seguro, mas trabalhamos continuamente para reduzir riscos.',
        ],
      },
    ],
  },
  {
    slug: 'reembolso',
    title: 'Política de Reembolso e Troca',
    subtitle: 'Trocas e devoluções sem burocracia, dentro do prazo legal.',
    icon: 'credit-card',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Prazo para desistência (CDC)',
        body: [
          'Você pode desistir da compra em até 7 dias corridos após o recebimento do produto, conforme o Código de Defesa do Consumidor. O reembolso é integral (produto + frete) quando o item retorna em perfeito estado, com etiqueta e embalagem original.',
        ],
      },
      {
        heading: 'Defeito ou produto errado',
        body: [
          'Se o produto chegar com defeito de fabricação, divergente do pedido ou avariado no transporte, entre em contato em até 7 dias com fotos do estado. Enviamos a troca ou reembolso integral, incluindo o frete de retorno, por nossa conta.',
        ],
      },
      {
        heading: 'Como solicitar',
        body: [
          'Envie um e-mail para contato@cvendas.com com o número do pedido, o motivo e (se aplicável) fotos. Orientamos o endereço de retorno e o prazo.',
          'Após recebermos e conferirmos o produto, o reembolso é processado em até 2 faturas (cartão) ou 2 dias úteis (PIX/boleto).',
        ],
      },
      {
        heading: 'Exceções',
        body: [
          'Por questões de higiene, não aceitamos devolução de peças íntimas, toucas ou bijuterias, salvo defeito de fabricação. Itens em promoção podem ser trocados, mas não reembolsados — exceto por defeito.',
        ],
      },
    ],
  },
  {
    slug: 'faq',
    title: 'Perguntas Frequentes',
    subtitle: 'As dúvidas mais comuns sobre compras na C-Vendas.',
    icon: 'help-circle',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Como finalizo uma compra?',
        body: [
          'Escolha o produto, selecione o tamanho/cor, adicione ao carrinho e clique em "Finalizar". Você precisa estar logado; depois informe o endereço de entrega e a forma de pagamento. Ao confirmar, o pedido é gerado e você recebe o número por e-mail.',
        ],
      },
      {
        heading: 'Quais formas de pagamento?',
        body: [
          'Aceitamos cartão de crédito (à vista ou parcelado), PIX (com 5% de desconto) e boleto bancário. O processamento é feito por um gateway de pagamento seguro — seus dados de cartão nunca passam pelos nossos servidores.',
        ],
      },
      {
        heading: 'Quanto tempo leva a entrega?',
        body: [
          'O prazo começa a contar após a confirmação do pagamento e varia conforme a região. No DF, em geral 1 a 3 dias úteis; demais regiões, 3 a 10 dias úteis. O prazo real aparece no checkout ao informar o CEP.',
        ],
      },
      {
        heading: 'Como acompanho meu pedido?',
        body: [
          'Em "Minha Conta" você vê todos os seus pedidos e o status atual (criado, pagamento pendente, aprovado, separação, enviado, entregue). Também enviamos atualizações por e-mail.',
        ],
      },
      {
        heading: 'Esqueci minha senha, como recupero?',
        body: [
          'Na tela de login, clique em "Esqueci minha senha" e informe seu e-mail. Você recebe um link temporário (válido por 30 minutos) para criar uma nova senha.',
        ],
      },
      {
        heading: 'O produto esgotou — avisa quando voltar?',
        body: [
          'Sim. Na página do produto sem estoque, ative o alerta "Avise-me quando chegar". Assim que o item for reabastecido, enviamos um e-mail para você antes de qualquer divulgação pública.',
        ],
      },
    ],
  },
  {
    slug: 'ajuda',
    title: 'Central de Ajuda',
    subtitle: 'Tudo sobre pedidos, pagamento, envio e sua conta.',
    icon: 'info',
    updated: 'Dezembro de 2026',
    sections: [
      {
        heading: 'Status do pedido',
        body: [
          'Cada pedido passa por etapas: Criado → Pagamento pendente → Pagamento aprovado → Separação → Enviado → Entregue. Acompanhe tudo em "Minha Conta". Se algo travar em "Pagamento pendente" por mais de 2 dias úteis, entre em contato.',
        ],
      },
      {
        heading: 'Pagamento',
        body: [
          'O pagamento é processado pelo gateway; nenhum dado de cartão fica conosco. Em caso de recusa, verifique limite, dados informados ou tente outra forma. PIX com 5% de desconto é confirmado em minutos.',
        ],
      },
      {
        heading: 'Envio e rastreamento',
        body: [
          'Assim que o pedido é enviado, o código de rastreamento aparece em "Minha Conta" e por e-mail. Use-o no site da transportadora para acompanhar o trajeto.',
        ],
      },
      {
        heading: 'Conta e dados',
        body: [
          'Em "Minha Conta" você atualiza nome, e-mail e endereço, e pode excluir a conta a qualquer momento (seus dados pessoais são removidos conforme a LGPD, mantidos apenas os registros fiscais obrigatórios).',
        ],
      },
      {
        heading: 'Fale com a gente',
        body: [
          'Telefone: (61) 99999-0000 — segunda a sexta, 9h às 18h.',
          'E-mail: contato@cvendas.com — respondemos em até 1 dia útil.',
          'Para dúvidas sobre privacidade, use o assunto "LGPD — C-Vendas".',
        ],
      },
    ],
  },
];

/** Busca uma página pelo slug. */
export function findInfoPage(slug: string | undefined): InfoPage | undefined {
  if (!slug) return undefined;
  return INFO_PAGES.find((p) => p.slug === slug);
}
