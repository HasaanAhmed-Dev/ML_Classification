/** Shapes of the PHP API responses (backend-php). */
export type Features = Record<string, number>;
export type Probabilities = Record<string, number>;

export const CLASS_NAMES = ['Benign', 'Exfiltration', 'Initial access', 'Lateral movement', 'Reconnaissance'] as const;

export interface User {
  id: number;
  email: string;
  name: string | null;
  created_at?: string;
}

export interface LoginResponse {
  token: string;
  token_type: string;
  expires_at: string;
}

export interface Page<T> {
  items: T[];
  total: number;
  page: number;
  per_page: number;
}

export interface FlowSummary {
  id: number;
  label: string;
  prediction: string;
  confidence: number;
}

export interface FlowDetail extends FlowSummary {
  features: Features;
  probabilities: Probabilities;
}

export interface PredictionResult {
  result_id: number;
  prediction: string;
  confidence: number;
  probabilities: Probabilities;
  model_version: string | null;
  flow_id: number | null;
  disclaimer?: string | null;
}

export interface ResultSummary {
  id: number;
  flow_id: number | null;
  prediction: string;
  confidence: number;
  created_at: string;
}

export interface ResultDetail extends ResultSummary {
  features: Features;
  probabilities: Probabilities;
  model_version: string | null;
}
