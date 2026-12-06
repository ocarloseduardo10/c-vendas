/**
 * Rastreamento de entrega — contrato da API
 * `GET /api/v1/tracking/{codigo}` (por código de rastreio OU nº do pedido).
 *
 * A linha do tempo (steps) reproduz o modelo "Acompanhe seu pedido":
 * confirmado → preparado → em trânsito → saiu para entrega → entregue.
 * Cada etapa carrega o texto da ÚLTIMA movimentação REAL recebida da
 * transportadora — a loja nunca inventa etapas nem localizações.
 */

/** Uma etapa da linha do tempo do rastreamento. */
export interface TrackingStep {
  /** Chave canônica: confirmed | prepared | in_transit | out_for_delivery | delivered. */
  key: 'confirmed' | 'prepared' | 'in_transit' | 'out_for_delivery' | 'delivered';
  /** Rótulo exibido (ex.: "Pedido confirmado"). */
  label: string;
  /** Texto de apoio da etapa (última movimentação real ou "Aguardando atualização"). */
  description: string;
  /** Etapa já concluída. */
  done: boolean;
  /** Etapa em andamento agora. */
  current: boolean;
}

/** Uma movimentação real registrada pela transportadora. */
export interface TrackingEvent {
  id: number;
  /** Status normalizado (in_transit, out_for_delivery, delivered...). */
  status: string;
  description: string;
  location: string | null;
  /** ISO 8601. */
  occurredAt: string | null;
}

/** Resposta completa do rastreamento. */
export interface TrackingResponse {
  orderNumber: string;
  orderStatus: string;
  carrierName: string;
  trackingCode: string;
  status: string;
  statusLabel: string;
  headline: string;
  service: string | null;
  estimatedDelivery: string | null;
  shippedAt: string | null;
  deliveredAt: string | null;
  isDelayed: boolean;
  steps: TrackingStep[];
  events: TrackingEvent[];
}
