import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ActivatedRoute, Router, convertToParamMap, provideRouter } from '@angular/router';
import { LoginPage } from './login';

describe('LoginPage', () => {
  let http: HttpTestingController;
  let navigateByUrl: ReturnType<typeof vi.spyOn>;

  function create(returnUrl: string | null = null) {
    TestBed.configureTestingModule({
      imports: [LoginPage],
      providers: [
        provideRouter([]), provideHttpClient(), provideHttpClientTesting(),
        { provide: ActivatedRoute, useValue: { snapshot: { queryParamMap: convertToParamMap(returnUrl ? { returnUrl } : {}) } } },
      ],
    });
    http = TestBed.inject(HttpTestingController);
    navigateByUrl = vi.spyOn(TestBed.inject(Router), 'navigateByUrl').mockResolvedValue(true);
    return TestBed.createComponent(LoginPage).componentInstance;
  }

  beforeEach(() => sessionStorage.clear());

  it('asks for email and password before calling the API', () => {
    const page = create();
    page.submit();
    expect(page.error()).toBe('Enter your email and password.');
    http.expectNone('/api/login');
  });

  it('enforces the minimum password length when registering', () => {
    const page = create();
    page.switchMode();
    page.email = 'a@b.io';
    page.password = 'short';
    page.submit();
    expect(page.error()).toContain('at least 8');
  });

  it('signs in and returns to the requested page', () => {
    const page = create('/results');
    page.email = 'a@b.io';
    page.password = 'secret-pass';
    page.submit();
    http.expectOne('/api/login').flush({ token: 't', token_type: 'Bearer', expires_at: new Date(Date.now() + 60_000).toISOString() });
    http.expectOne('/api/me').flush({ user: { id: 1, email: 'a@b.io', name: null } });
    expect(navigateByUrl).toHaveBeenCalledWith('/results');
  });

  it('shows the API error on wrong credentials', () => {
    const page = create();
    page.email = 'a@b.io';
    page.password = 'wrong-pass';
    page.submit();
    http.expectOne('/api/login').flush({ error: 'Invalid email or password' }, { status: 401, statusText: 'Unauthorized' });
    expect(page.error()).toBe('Invalid email or password');
    expect(page.loading()).toBe(false);
  });
});
