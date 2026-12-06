import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { NewsletterService } from '../../core/services/newsletter.service';
import { ToastService } from '../../core/services';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Footer — reproduz o `<footer id="footer">` do `index.blade.php` original,
 * com 4 colunas de widgets (Serviços, Políticas, Sobre, Newsletter) e a faixa
 * de copyright.
 *
 * Modernização: os links antes "demonstração — sem destino" agora apontam para
 * páginas institucionais reais (rotas /sobre, /termos, /privacidade, /reembolso,
 * /faq, /ajuda e /contatos) criadas no app.routes.ts.
 *
 * Newsletter: o e-mail é validado e inscrito localmente pelo `NewsletterService`
 * (localStorage), com detecção de duplicatas e mensagens claras.
 */
@Component({
  selector: 'app-footer',
  standalone: true,
  imports: [FormsModule, RouterLink, IconComponent, RevealDirective],
  templateUrl: './footer.component.html',
  styleUrls: ['./footer.component.scss'],
})
export class FooterComponent {
  private readonly newsletter = inject(NewsletterService);
  private readonly toast = inject(ToastService);

  readonly year = new Date().getFullYear();

  /** E-mail digitado no formulário da newsletter. */
  newsletterEmail = signal('');

  /** Mensagem de feedback da inscrição. */
  newsletterMessage = signal<{ ok: boolean; text: string } | null>(null);

  readonly services = [
    { label: 'Acompanhe seu Pedido', path: '/rastreamento' },
    { label: 'Ajuda Online', path: '/ajuda' },
    { label: 'Entre Em Contato Conosco', path: '/contatos' },
    { label: 'Status do Pedido', path: '/rastreamento' },
    { label: "FAQ's", path: '/faq' },
  ];

  readonly policies = [
    { label: 'Termos de Uso', path: '/termos' },
    { label: 'Política de Privacidade', path: '/privacidade' },
    { label: 'Política de Reembolso', path: '/reembolso' },
    { label: 'Sistema de Cobrança', path: '/ajuda' },
    { label: 'Sistema de Bilheteira', path: '/ajuda' },
  ];

  readonly about = [
    { label: 'Informação da Empresa', path: '/sobre' },
    { label: 'Carreiras', path: '/sobre' },
    { label: 'Local da loja', path: '/sobre' },
    { label: 'Copyright', path: '/sobre' },
  ];

  /** Inscreve o e-mail na newsletter local (com validação e dedupe). */
  subscribeNewsletter(): void {
    const result = this.newsletter.subscribe(this.newsletterEmail());
    this.newsletterMessage.set({ ok: result.ok, text: result.message });
    if (result.ok) {
      this.toast.success(result.message);
      this.newsletterEmail.set('');
    }
  }
}
