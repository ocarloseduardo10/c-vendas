import { Component, computed, DestroyRef, inject, signal } from '@angular/core';
import {
  NonNullableFormBuilder,
  ReactiveFormsModule,
  Validators,
} from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import {
  AuthService,
  CartService,
  OrderService,
  ProductService,
  ToastService,
  applyPaymentDiscount,
  PIX_DISCOUNT_RATE,
} from '../../core/services';
import { setTimeoutUntilDestroyed } from '../../core/utils/timer';
import { IconComponent } from '../../shared/components/icon/icon.component';

/** Validador de CEP no formato 00000-000 ou 00000000. */
function cepValidator(control: { value: string }) {
  const value = (control.value ?? '').trim();
  if (!value) return null; // required cuida do vazio
  return /^\d{5}-?\d{3}$/.test(value) ? null : { cep: true };
}

/**
 * Valida o número de cartão: 16 dígitos (espaços permitidos) E dígito
 * verificador de Luhn. Apenas a quantidade de dígitos não basta — um número
 * com erro de digitação passa pelo comprimento mas falha em Luhn.
 */
function cardNumberValidator(control: { value: string }) {
  const value = (control.value ?? '').replace(/\s+/g, '');
  if (!value) return null; // required cuida do vazio
  if (!/^\d{16}$/.test(value)) return { cardNumber: true };
  if (!luhnValid(value)) return { cardNumber: true };
  return null;
}

/** Algoritmo de Luhn (mod 10) — valida o dígito verificador do cartão. */
function luhnValid(digits: string): boolean {
  let sum = 0;
  for (let i = 0; i < digits.length; i++) {
    let n = Number(digits[digits.length - 1 - i]);
    if (i % 2 === 1) {
      n *= 2;
      if (n > 9) n -= 9;
    }
    sum += n;
  }
  return sum % 10 === 0;
}

/**
 * Validador de validade MM/AA (mês 01-12) que também confere se o cartão
 * NÃO está vencido. Um cartão expira no final do mês indicado — portanto
 * validar MM/AA no mês corrente ainda é válido.
 */
function cardExpiryValidator(control: { value: string }) {
  const value = (control.value ?? '').trim();
  if (!value) return null;
  if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(value)) return { cardExpiry: true };
  const [mm, yy] = value.split('/');
  const month = Number(mm);
  const year = 2000 + Number(yy);
  const now = new Date();
  const curYear = now.getFullYear();
  const curMonth = now.getMonth() + 1;
  // Expirado: ano anterior ao atual, ou mesmo ano com mês anterior.
  if (year < curYear || (year === curYear && month < curMonth)) {
    return { cardExpiry: true };
  }
  return null;
}

/** Validador de CVV: 3 ou 4 dígitos. */
function cvvValidator(control: { value: string }) {
  const value = (control.value ?? '').trim();
  if (!value) return null;
  return /^\d{3,4}$/.test(value) ? null : { cvv: true };
}

/**
 * Pagamento — no original era só um placeholder.
 *
 * IMPORTANTE: esta página é uma DEMONSTRAÇÃO. Não há backend, gateway de
 * pagamento, tokenização de cartão nem pedidos reais. O "número de pedido"
 * mostrado é gerado localmente (DEMO-XXXXXX) e persistido apenas no
 * navegador pelo `OrderService`.
 *
 * Correção 2.1 (validação): o checkout agora usa Reactive Forms TIPADOS
 * com validadores por campo (endereço, CEP, número de cartão, validade e
 * CVV), mensagens de erro individuais e estado visual de campo inválido.
 * Ao trocar para PIX ou boleto, os campos do cartão são DESABILITADOS —
 * controles desabilitados são ignorados pela validação do grupo, então um
 * cartão preenchido pela metade nunca mais bloqueia a finalização.
 *
 * Correção 2.3 (submissão duplicada): `submit()` tem guarda própria —
 * chamadas repetidas (duplo clique, Enter + clique) são ignoradas e o
 * callback reconfirma que ainda existem itens antes de criar o pedido.
 *
 * Correção 2.7 (timer): o temporizador que simula o processamento é
 * cancelado via `DestroyRef` — o carrinho só é limpo se o usuário ainda
 * estiver no checkout quando a simulação conclui. O estoque de todos os
 * itens é conferido antes de iniciar E revalidado ao criar o pedido.
 */
@Component({
  selector: 'app-payment',
  standalone: true,
  imports: [ReactiveFormsModule, RouterLink, IconComponent],
  templateUrl: './payment.component.html',
  styleUrls: ['./payment.component.scss'],
})
export class PaymentComponent {
  private readonly cart = inject(CartService);
  private readonly orders = inject(OrderService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);
  private readonly fb = inject(NonNullableFormBuilder);

  readonly items = this.cart.items;
  readonly total = this.cart.total;
  readonly totalCents = this.cart.totalCents;
  readonly userName = this.auth.userName;

  /** Forma de pagamento selecionada (fora do form — radio controlado). */
  paymentMethod = signal<'cartao' | 'boleto' | 'pix'>('cartao');

  /**
   * Formulário de endereço + cartão (tipado).
   *
   * Correção 2.1 (validação inicial): `Validators.required` dos campos do
   * cartão é declarado DIRETAMENTE na criação de cada controle — assim os
   * validadores já participam do estado de validação desde o início, sem
   * depender de `addValidators()` + `updateValueAndValidity()` no
   * construtor (o Angular exige essa atualização manual após
   * `addValidators`, o que era omitido e podia deixar campos vazios válidos).
   *
   * Os controles do cartão são DESABILITADOS quando a forma de pagamento
   * não é cartão (ver `setPaymentMethod`) — controles desabilitados são
   * ignorados pela validação do grupo, então os validadores permanecem
   * instalados e voltam a valer integralmente ao reativar o cartão.
   */
  readonly form = this.fb.group({
    endereco: this.fb.control('', [
      Validators.required,
      Validators.minLength(5),
      Validators.maxLength(120),
    ]),
    cidade: this.fb.control('', [
      Validators.required,
      Validators.minLength(2),
      Validators.maxLength(60),
    ]),
    cep: this.fb.control('', [Validators.required, cepValidator]),
    cardNumber: this.fb.control('', [Validators.required, cardNumberValidator]),
    cardName: this.fb.control('', [
      Validators.required,
      Validators.minLength(3),
      Validators.maxLength(60),
    ]),
    cardExpiry: this.fb.control('', [Validators.required, cardExpiryValidator]),
    cardCvv: this.fb.control('', [Validators.required, cvvValidator]),
  });

  /** Campos do cartão — desabilitados em massa ao trocar a forma de pagamento. */
  private readonly cardFields = ['cardNumber', 'cardName', 'cardExpiry', 'cardCvv'] as const;

  /** Estado de processamento. */
  processing = signal(false);
  /** Pedido finalizado — número LOCAL (demonstração). */
  orderNumber = signal<string | null>(null);

  /**
   * Troca a forma de pagamento e ajusta os campos do cartão.
   *
   * Correção 2.1: em vez de apenas remover `Validators.required`, os
   * controles do cartão são DESABILITADOS quando outra forma de pagamento
   * é escolhida. Controles desabilitados não invalidam o formulário — os
   * validadores (required, número, validade, CVV) continuam instalados e
   * voltam a valer integralmente quando o cartão é selecionado de novo.
   */
  setPaymentMethod(method: 'cartao' | 'boleto' | 'pix'): void {
    this.paymentMethod.set(method);

    const needCard = method === 'cartao';

    for (const field of this.cardFields) {
      const control = this.form.controls[field];

      if (needCard) {
        control.enable({ emitEvent: false });
      } else {
        control.disable({ emitEvent: false });
      }
    }

    this.form.updateValueAndValidity();
  }

  /** Mensagem de erro individual por campo. */
  errorMessage(
    controlName:
      | 'endereco'
      | 'cidade'
      | 'cep'
      | 'cardNumber'
      | 'cardName'
      | 'cardExpiry'
      | 'cardCvv',
  ): string {
    const control = this.form.controls[controlName];
    if (!control.errors || !(control.touched || control.dirty)) return '';

    if (control.errors['required']) return 'Campo obrigatório.';
    if (control.errors['cep']) return 'CEP inválido (formato: 00000-000).';
    if (control.errors['cardNumber'])
      return 'Número de cartão inválido (16 dígitos).';
    if (control.errors['cardExpiry']) return 'Validade inválida (MM/AA).';
    if (control.errors['cvv']) return 'CVV inválido (3 ou 4 dígitos).';
    if (control.errors['minlength']) {
      const min = control.errors['minlength'].requiredLength as number;
      return `Digite pelo menos ${min} caracteres.`;
    }
    return '';
  }

  /**
   * Total final do pedido — aplica o desconto PIX conforme a forma de
   * pagamento.
   *
   * Correção 2.4/4: o cálculo do desconto vive no SERVIÇO de pedidos
   * (`applyPaymentDiscount`). Aqui apenas espelhamos o MESMO valor para o
   * preview exibir exatamente o que será gravado no pedido.
   */
  readonly finalTotalCents = computed(() =>
    applyPaymentDiscount(this.totalCents(), this.paymentMethod()),
  );

  readonly finalTotal = computed(() =>
    ProductService.formatBRL(this.finalTotalCents()),
  );

  submit(): void {
    // Correção 2.3: proteção contra submissão duplicada. O botão
    // desabilitado ajuda, mas não substitui uma guarda dentro do próprio
    // método — sem ela, duas chamadas podiam agendar dois temporizadores e
    // o segundo criava um pedido vazio.
    if (this.processing() || this.orderNumber()) {
      return;
    }

    this.form.markAllAsTouched();

    if (this.items().length === 0) {
      this.toast.warning('Seu carrinho está vazio.');
      return;
    }
    if (this.form.invalid) {
      this.toast.warning('Verifique os campos destacados antes de continuar.');
      return;
    }

    // Correção 2.7: confere o estoque de TODOS os itens antes de iniciar o
    // processamento — um item insuficiente aborta a finalização.
    const issues = this.orders.stockIssues(this.items());
    if (issues.length > 0) {
      this.toast.warning('Não foi possível finalizar: ' + issues.join(' '));
      return;
    }

    this.processing.set(true);
    // DEMONSTRAÇÃO: simula apenas o processamento local. Nenhum pagamento
    // real é autorizado. O timer é cancelado se o usuário sair da página
    // (DestroyRef) — o carrinho NÃO é apagado após a navegação.
    setTimeoutUntilDestroyed(
      this.destroyRef,
      () => {
        this.processing.set(false);

        // Correção 2.3: reconfirma que ainda existem produtos — se o
        // carrinho já foi consumido, não cria um pedido vazio.
        const items = this.items();
        if (items.length === 0) return;

        // Correção 2.4: o TOTAL é recalculado pelo serviço a partir dos
        // preços ATUAIS do catálogo — não passamos mais um total confiado ao
        // componente. Apenas itens + forma de pagamento.
        const order = this.orders.create(items, this.paymentMethod());
        if (!order) {
          this.toast.warning(
            'Estoque insuficiente para um ou mais itens. Revise seu carrinho.',
          );
          return;
        }

        this.orderNumber.set(order.number);
        this.cart.clear();
        this.toast.info(
          `Demonstração: simulação de pedido ${order.number} concluída. Nenhum pagamento foi processado.`,
        );
      },
      1600,
    );
  }

  backToHome(): void {
    this.router.navigate(['/home']);
  }

  /** Valor do desconto PIX (5% sobre o total). Formatado em R$. */
  pixDiscount(): string {
    const cents = Math.round(this.totalCents() * PIX_DISCOUNT_RATE);
    return ProductService.formatBRL(cents);
  }

  /** Helper exposto ao template para formatar preços em centavos. */
  formatPrice(priceInCents: number): string {
    return ProductService.formatBRL(priceInCents);
  }
}
