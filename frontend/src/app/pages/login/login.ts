import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { switchMap } from 'rxjs';
import { AuthService } from '../../core/auth.service';
import { errorMessage } from '../../core/error-message';

/** Login and registration on one page. */
@Component({
  selector: 'app-login',
  imports: [FormsModule],
  templateUrl: './login.html',
})
export class LoginPage {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  readonly mode = signal<'login' | 'register'>('login');
  readonly loading = signal(false);
  readonly error = signal('');
  email = '';
  password = '';
  name = '';

  switchMode(): void {
    this.mode.update(m => (m === 'login' ? 'register' : 'login'));
    this.error.set('');
  }

  submit(): void {
    this.error.set('');
    if (!this.email.trim() || !this.password) {
      this.error.set('Enter your email and password.');
      return;
    }
    if (this.mode() === 'register' && this.password.length < 8) {
      this.error.set('The password needs at least 8 characters.');
      return;
    }
    this.loading.set(true);
    const email = this.email.trim();
    const login$ = this.mode() === 'register'
      ? this.auth.register(email, this.password, this.name.trim() || null).pipe(switchMap(() => this.auth.login(email, this.password)))
      : this.auth.login(email, this.password);
    login$.subscribe({
      next: () => {
        this.loading.set(false);
        const returnUrl = this.route.snapshot.queryParamMap.get('returnUrl');
        void this.router.navigateByUrl(returnUrl?.startsWith('/') && !returnUrl.startsWith('/login') ? returnUrl : '/flows');
      },
      error: (err: unknown) => {
        this.loading.set(false);
        this.error.set(errorMessage(err));
      },
    });
  }
}
