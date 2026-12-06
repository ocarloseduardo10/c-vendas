/** Modelo de Usuário, equivalente à tabela `users` do e-vendas. */
export interface User {
  id: number;
  name: string;
  email: string;
  /** Senha em texto puro SOMENTE no mock em memória. Em produção nunca expor. */
  password?: string;
  /**
   * Administrador (papel "admin" no backend)? Quando true, a loja exibe o
   * atalho para o painel Filament (/admin). Vem da API junto com o token;
   * no modo standalone (sem backend) é sempre false/undefined.
   */
  is_admin?: boolean;
}
