/** Test helper: pretend a session already exists (as after a page reload). */
export function storeSession(expiresInMs = 3_600_000, token = 'tok123'): void {
  sessionStorage.setItem('iomt.session', JSON.stringify({ token, expiresAt: new Date(Date.now() + expiresInMs).toISOString() }));
}
