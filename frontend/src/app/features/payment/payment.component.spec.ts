import { describe, it, expect, beforeEach, vi } from 'vitest';
import { TestBed, ComponentFixture } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';
import { provideRouter } from '@angular/router';

import { PaymentComponent } from './payment.component';
import { CartService } from '../../core/services/cart.service';
import { OrderService } from '../../core/services/order.service';
import { ProductService } from '../../core/services/product.service';

/**
 * Aguarda a execução dos `effect()` de persistência (assíncronos no modo
 * zoneless).
 */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do componente de Pagamento.
 *
 * Correção 2.1 — os três modos de pagamento devem finalizar sem bloqueio:
 * ao trocar para boleto/PIX os campos do cartão são DESABILITADOS, então um
 * cartão preenchido pela metade não invalida o formulário.
 * Correção 2.3 — submissões duplicadas criam no máximo UM pedido.
 * Correção 2.7 — estoque insuficiente aborta a finalização.
 */
describe('PaymentComponent', () => {
  let fixture: ComponentFixture<PaymentComponent>;
  let component: PaymentComponent;
  let cart: CartService;
  let orders: OrderService;
  let products: ProductService;

  const fillAddress = (): void => {
    component.form.controls['endereco'].setValue('Rua das Acácias, 123');
    component.form.controls['cidade'].setValue('Brasília');
    component.form.controls['cep'].setValue('70000-000');
  };

  const fillCard = (): void => {
    component.form.controls['cardNumber'].setValue('4111 1111 1111 1111');
    component.form.controls['cardName'].setValue('Carlos da Silva');
    component.form.controls['cardExpiry'].setValue('12/28');
    component.form.controls['cardCvv'].setValue('123');
  };

  beforeEach(async () => {
    sessionStorage.clear();
    localStorage.clear();
    TestBed.configureTestingModule({
      imports: [PaymentComponent],
      providers: [provideZonelessChangeDetection(), provideRouter([])],
    });
    cart = TestBed.inject(CartService);
    orders = TestBed.inject(OrderService);
    products = TestBed.inject(ProductService);
    fixture = TestBed.createComponent(PaymentComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
    // Produto 1: R$ 189,90 (18990 centavos), estoque 12.
    cart.add(1);
  });

  describe('correção 2.1 — troca de forma de pagamento', () => {
    it('cartão (padrão): campos do cartão habilitados e obrigatórios', () => {
      fillAddress();
      for (const field of ['cardNumber', 'cardName', 'cardExpiry', 'cardCvv'] as const) {
        expect(component.form.controls[field].enabled).toBe(true);
      }
      expect(component.form.invalid).toBe(true); // falta preencher o cartão
      fillCard();
      expect(component.form.valid).toBe(true);
    });

    it('boleto: desabilita os campos do cartão — não bloqueia a finalização', () => {
      fillAddress();
      // Simula o cenário do relatório: usuário digita um número incompleto,
      // desiste do cartão e escolhe boleto.
      component.form.controls['cardNumber'].setValue('4111');
      component.setPaymentMethod('boleto');

      for (const field of ['cardNumber', 'cardName', 'cardExpiry', 'cardCvv'] as const) {
        expect(component.form.controls[field].disabled).toBe(true);
      }
      expect(component.form.valid).toBe(true);
    });

    it('pix: desabilita os campos do cartão e aplica desconto de 5%', () => {
      fillAddress();
      component.setPaymentMethod('pix');

      expect(component.form.controls['cardNumber'].disabled).toBe(true);
      expect(component.form.valid).toBe(true);
      expect(component.finalTotalCents()).toBe(18041); // 18990 - 5% (arredondado)
    });

    it('voltar ao cartão reativa os campos e a validação', () => {
      fillAddress();
      component.setPaymentMethod('pix');
      component.setPaymentMethod('cartao');

      for (const field of ['cardNumber', 'cardName', 'cardExpiry', 'cardCvv'] as const) {
        expect(component.form.controls[field].enabled).toBe(true);
      }
      // Campos do cartão vazios voltam a exigir preenchimento.
      expect(component.form.invalid).toBe(true);
    });
  });

  describe('correção 2.3 — submissão duplicada', () => {
    it('duas chamadas de submit() criam apenas UM pedido', async () => {
      vi.useFakeTimers();
      try {
        fillAddress();
        fillCard();

        component.submit();
        expect(component.processing()).toBe(true);

        component.submit(); // 2ª chamada (duplo clique) deve ser ignorada
        await vi.advanceTimersByTimeAsync(1600);

        expect(orders.orders()).toHaveLength(1);
        expect(component.orderNumber()).toMatch(/^DEMO-/);
        expect(cart.count()).toBe(0); // carrinho limpo uma única vez
      } finally {
        vi.useRealTimers();
      }
    });

    it('submit() após o pedido concluído é ignorado', async () => {
      vi.useFakeTimers();
      try {
        fillAddress();
        fillCard();

        component.submit();
        await vi.advanceTimersByTimeAsync(1600);

        component.submit(); // orderNumber() já definido → guarda rejeita
        await vi.advanceTimersByTimeAsync(1600);

        expect(orders.orders()).toHaveLength(1);
      } finally {
        vi.useRealTimers();
      }
    });
  });

  describe('correção 2.7 — estoque insuficiente', () => {
    it('não inicia o processamento quando falta estoque', async () => {
      const stock = products.findById(1)!.stock;
      products.decrementStock(1, stock); // esgota o produto 1
      fillAddress();
      component.setPaymentMethod('boleto');

      component.submit();
      await flushEffects();

      expect(component.processing()).toBe(false); // abortou antes do timer
      expect(component.orderNumber()).toBeNull();
      expect(orders.orders()).toHaveLength(0);
      expect(cart.count()).toBe(1); // carrinho intacto para revisão
      fixture.destroy(); // cancela qualquer timer remanescente
    });
  });

  describe('correção 4 — validadores de cartão', () => {
    it('na inicialização com cartão, o formulário JÁ é inválido (campos vazios exigidos) — prioridade #1', () => {
      // Correção 2.1: os validadores required são declarados na criação dos
      // controles — antes, addValidators sem updateValueAndValidity deixava
      // os campos vazios como válidos no carregamento inicial.
      expect(component.paymentMethod()).toBe('cartao');
      expect(component.form.invalid).toBe(true);
      for (const field of ['cardNumber', 'cardName', 'cardExpiry', 'cardCvv'] as const) {
        expect(component.form.controls[field].errors?.['required']).toBeTruthy();
      }
    });

    it('número de cartão falha no Luhn mesmo tendo 16 dígitos', () => {
      component.form.controls['cardNumber'].setValue('4111 1111 1111 1112');
      expect(component.form.controls['cardNumber'].errors?.['cardNumber']).toBeTruthy();
    });

    it('número de cartão válido (Luhn OK) não produz erro', () => {
      component.form.controls['cardNumber'].setValue('4111 1111 1111 1111');
      expect(component.form.controls['cardNumber'].errors).toBeNull();
    });

    it('validade de cartão VENCIDO é rejeitada', () => {
      component.form.controls['cardExpiry'].setValue('01/20');
      expect(component.form.controls['cardExpiry'].errors?.['cardExpiry']).toBeTruthy();
    });

    it('validade no mês atual é aceita (cartão expira no fim do mês)', () => {
      const now = new Date();
      const mm = String(now.getMonth() + 1).padStart(2, '0');
      const yy = String(now.getFullYear() % 100).padStart(2, '0');
      component.form.controls['cardExpiry'].setValue(`${mm}/${yy}`);
      expect(component.form.controls['cardExpiry'].errors).toBeNull();
    });
  });
});
