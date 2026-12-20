import { TestBed } from '@angular/core/testing';
import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { Router, provideRouter } from '@angular/router';
import { authInterceptor } from './auth.interceptor';
import { AuthService } from './auth.service';
import { storeSession } from './test-helpers';

describe('authInterceptor', () => {
  let http: HttpClient;
  let ctrl: HttpTestingController;
  let navigate: ReturnType<typeof vi.spyOn>;

  beforeEach(() => {
    sessionStorage.clear();
    storeSession(3_600_000, 'tok123');
    TestBed.configureTestingModule({
      providers: [provideRouter([]), provideHttpClient(withInterceptors([authInterceptor])), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpClient);
    ctrl = TestBed.inject(HttpTestingController);
    navigate = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
  });
  afterEach(() => ctrl.verify());

  it('adds the bearer token to API calls only', () => {
    http.get('/api/flows').subscribe();
    http.get('/assets/x.json').subscribe();
    expect(ctrl.expectOne('/api/flows').request.headers.get('Authorization')).toBe('Bearer tok123');
    expect(ctrl.expectOne('/assets/x.json').request.headers.has('Authorization')).toBe(false);
  });

  it('on 401 clears the session and redirects to /login', () => {
    let status = 0;
    http.get('/api/results').subscribe({ error: e => (status = e.status) });
    ctrl.expectOne('/api/results').flush({ error: 'Authentication required' }, { status: 401, statusText: 'Unauthorized' });
    expect(status).toBe(401);
    expect(TestBed.inject(AuthService).isLoggedIn()).toBe(false);
    expect(navigate).toHaveBeenCalledWith(['/login'], expect.anything());
  });

  it('does not redirect when the login call itself returns 401', () => {
    http.post('/api/login', {}).subscribe({ error: () => undefined });
    ctrl.expectOne('/api/login').flush({ error: 'Invalid email or password' }, { status: 401, statusText: 'Unauthorized' });
    expect(navigate).not.toHaveBeenCalled();
  });
});
