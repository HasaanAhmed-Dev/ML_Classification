import { Component, effect, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AuthService } from './core/auth.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  templateUrl: './app.html',
  styles: `
    header { background: #1e3a5f; color: #fff; }
    nav { max-width: 1100px; margin: 0 auto; padding: .7rem 1.5rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
    nav a { color: #dbe7f5; text-decoration: none; }
    nav a.active { color: #fff; font-weight: 600; text-decoration: underline; }
    .brand { font-weight: 700; color: #fff; margin-right: auto; }
    .user { font-size: .85rem; color: #dbe7f5; }
    header button { background: transparent; color: #fff; border-color: #dbe7f5; padding: .3rem .7rem; }
  `,
})
export class App {
  protected readonly auth = inject(AuthService);
  private readonly router = inject(Router);

  constructor() {
    // After a page reload the token is restored from sessionStorage; fetch the user's details once.
    effect(() => {
      if (this.auth.isLoggedIn() && this.auth.user() === null) {
        this.auth.loadUser().subscribe({ error: () => undefined });
      }
    });
  }

  logout(): void {
    this.auth.logout().subscribe(() => void this.router.navigate(['/login']));
  }
}
