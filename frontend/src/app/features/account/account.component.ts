import { Component, computed, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { NgxEchartsDirective, provideEchartsCore } from 'ngx-echarts';
import * as echarts from 'echarts/core';
import { PieChart } from 'echarts/charts';
import { TooltipComponent, LegendComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

import {
  AuthService,
  CartService,
  FavoriteService,
  OrderService,
  ProductService,
} from '../../core/services';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Registro tree-shaken do ECharts — feito aqui (e não no app.config) para
 * que o bundle do ECharts entre apenas no chunk LAZY da conta, não no
 * inicial. Usamos apenas pizza + tooltip + legenda + canvas.
 */
echarts.use([PieChart, TooltipComponent, LegendComponent, CanvasRenderer]);

/**
 * Página da conta do usuário — o original tinha só "Seja bem vindo!".
 *
 * Modernização: dashboard do usuário com:
 *  - Saudação personalizada.
 *  - Resumo de pedidos / carrinho / favoritos.
 *  - HISTÓRICO DE PEDIDOS (persistido localmente pelo OrderService —
 *    antes o número do pedido existia apenas na memória do checkout).
 *  - GRÁFICO ECharts: distribuição do gasto por método de pagamento.
 *  - Atalhos rápidos.
 *  - Botão de logout.
 *
 * Correção 2.2: a página usa o histórico FILTRADO pelo usuário autenticado
 * (`currentUserOrders`/`currentUserCount`) — nunca a lista global do
 * navegador, que podia conter pedidos de outra pessoa que usou o mesmo
 * computador.
 */
@Component({
  selector: 'app-account',
  standalone: true,
  imports: [RouterLink, NgxEchartsDirective, IconComponent],
  providers: [provideEchartsCore({ echarts })],
  templateUrl: './account.component.html',
  styleUrls: ['./account.component.scss'],
})
export class AccountComponent {
  private readonly auth = inject(AuthService);
  private readonly cart = inject(CartService);
  private readonly favorite = inject(FavoriteService);
  private readonly ordersService = inject(OrderService);
  private readonly router = inject(Router);

  readonly userName = this.auth.userName;
  readonly cartCount = this.cart.count;
  readonly favoriteCount = this.favorite.count;
  readonly cartTotal = this.cart.total;
  /** Correção 2.2: histórico do usuário autenticado — não a lista global. */
  readonly orders = this.ordersService.currentUserOrders;
  readonly orderCount = this.ordersService.currentUserCount;

  readonly greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'Bom dia';
    if (h < 18) return 'Boa tarde';
    return 'Boa noite';
  });

  /** Total acumulado de todos os pedidos do usuário (em R$). */
  readonly totalSpent = computed(() => {
    const cents = this.orders().reduce((sum, o) => sum + o.totalCents, 0);
    return ProductService.formatBRL(cents);
  });

  /**
   * Opções do gráfico ECharts: pizza (donut) do gasto por método de
   * pagamento. Construído de forma reativa a partir dos pedidos do usuário.
   */
  readonly paymentChartOptions = computed(() => {
    const totals = new Map<string, number>();
    for (const o of this.orders()) {
      const label = this.paymentLabel(o.paymentMethod);
      totals.set(label, (totals.get(label) ?? 0) + o.totalCents / 100);
    }
    const data = Array.from(totals.entries()).map(([name, value]) => ({
      name,
      value: Number(value.toFixed(2)),
    }));
    return {
      tooltip: {
        trigger: 'item',
        formatter: '{b}: R$ {c} ({d}%)',
      },
      legend: { bottom: 0, textStyle: { color: '#696763' } },
      color: ['#FE980F', '#A05100', '#B85B00', '#363432', '#767371'],
      series: [
        {
          type: 'pie',
          radius: ['45%', '70%'],
          center: ['50%', '46%'],
          avoidLabelOverlap: true,
          itemStyle: {
            borderRadius: 6,
            borderColor: '#fff',
            borderWidth: 2,
          },
          label: {
            show: true,
            formatter: '{b}\n{d}%',
            color: '#363432',
          },
          labelLine: { show: true },
          data,
        },
      ],
    };
  });

  /** Rótulo da forma de pagamento. */
  paymentLabel(method: string): string {
    switch (method) {
      case 'cartao':
        return 'Cartão de Crédito';
      case 'boleto':
        return 'Boleto Bancário';
      case 'pix':
        return 'PIX';
      default:
        return method;
    }
  }

  /** Data/hora do pedido formatada em pt-BR. */
  orderDate(iso: string): string {
    return OrderService.formatDate(iso);
  }

  /** Total do pedido formatado em R$. */
  orderTotal(totalCents: number): string {
    return ProductService.formatBRL(totalCents);
  }

  logout(): void {
    this.auth.logout();
    this.router.navigateByUrl('/');
  }
}
