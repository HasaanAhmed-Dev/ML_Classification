import { HttpErrorResponse } from '@angular/common/http';

/** Turns an API error into one readable sentence for the user. */
export function errorMessage(err: unknown): string {
  if (!(err instanceof HttpErrorResponse)) {
    return 'Unexpected error';
  }
  if (err.status === 0) {
    return 'Cannot reach the API. Is the PHP API running?';
  }
  const body = err.error as { error?: string; details?: Record<string, unknown> } | null;
  const message = body?.error ?? `HTTP ${err.status}`;
  const details = body?.details;
  if (!details) {
    return message;
  }
  const parts = Object.entries(details).map(([key, value]) =>
    Array.isArray(value) ? `${key}: ${value.join(', ')}` : `${key}: ${String(value)}`);
  return parts.length ? `${message} (${parts.join('; ')})` : message;
}
