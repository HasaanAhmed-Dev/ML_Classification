import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { ActivatedRouteSnapshot, RouterStateSnapshot, UrlTree, provideRouter } from '@angular/router';
import { authGuard } from './auth.guard';
import { storeSession } from './test-helpers';

describe('authGuard', () => {
  function run(url: string): boolean | UrlTree {
    TestBed.configureTestingModule({ providers: [provideRouter([]), provideHttpClient()] });
    return TestBed.runInInjectionContext(() =>
      authGuard({} as ActivatedRouteSnapshot, { url } as RouterStateSnapshot)) as boolean | UrlTree;
  }

  beforeEach(() => sessionStorage.clear());

  it('redirects to /login with the return URL when signed out', () => {
    const result = run('/results');
    expect(result instanceof UrlTree).toBe(true);
    expect(String(result)).toBe('/login?returnUrl=%2Fresults');
  });

  it('allows the route when signed in', () => {
    storeSession();
    expect(run('/results')).toBe(true);
  });
});
