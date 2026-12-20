import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';
import { Observable, catchError, map, of, switchMap, tap } from 'rxjs';
import { LoginResponse, User } from './models';

interface Session {
  token: string;
  expiresAt: string;
}

const STORAGE_KEY = 'iomt.session';

/** Login state. The bearer token is kept in sessionStorage (cleared when the browser tab closes). */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly session = signal<Session | null>(this.restore());

  readonly user = signal<User | null>(null);
  readonly isLoggedIn = computed(() => {
    const s = this.session();
    return s !== null && new Date(s.expiresAt).getTime() > Date.now();
  });

  token(): string | null {
    return this.isLoggedIn() ? this.session()?.token ?? null : null;
  }

  register(email: string, password: string, name: string | null): Observable<User> {
    return this.http.post<{ user: User }>('/api/register', { email, password, name }).pipe(map(r => r.user));
  }

  login(email: string, password: string): Observable<User> {
    return this.http.post<LoginResponse>('/api/login', { email, password }).pipe(
      tap(r => this.store({ token: r.token, expiresAt: r.expires_at })),
      switchMap(() => this.loadUser()),
    );
  }

  loadUser(): Observable<User> {
    return this.http.get<{ user: User }>('/api/me').pipe(
      map(r => r.user),
      tap(user => this.user.set(user)),
    );
  }

  logout(): Observable<void> {
    const request = this.token() ? this.http.post<void>('/api/logout', {}) : of(undefined);
    return request.pipe(
      catchError(() => of(undefined)),
      map(() => undefined),
      tap(() => this.clear()),
    );
  }

  /** Forget the session locally (also used when the API answers 401). */
  clear(): void {
    sessionStorage.removeItem(STORAGE_KEY);
    this.session.set(null);
    this.user.set(null);
  }

  private store(session: Session): void {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(session));
    this.session.set(session);
  }

  private restore(): Session | null {
    try {
      const raw = sessionStorage.getItem(STORAGE_KEY);
      const parsed = raw ? (JSON.parse(raw) as Session) : null;
      return parsed?.token && parsed.expiresAt ? parsed : null;
    } catch {
      return null;
    }
  }
}
