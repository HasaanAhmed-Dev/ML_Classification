import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { AuthService } from './auth.service';
import { storeSession } from './test-helpers';

describe('AuthService', () => {
  let http: HttpTestingController;

  function setup(): AuthService {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    http = TestBed.inject(HttpTestingController);
    return TestBed.inject(AuthService);
  }

  beforeEach(() => sessionStorage.clear());
  afterEach(() => http.verify());

  it('logs in, stores the token and loads the user', () => {
    const auth = setup();
    let email = '';
    auth.login('a@b.io', 'secret-pass').subscribe(u => (email = u.email));

    const login = http.expectOne('/api/login');
    expect(login.request.body).toEqual({ email: 'a@b.io', password: 'secret-pass' });
    login.flush({ token: 'abc', token_type: 'Bearer', expires_at: new Date(Date.now() + 60_000).toISOString() });
    http.expectOne('/api/me').flush({ user: { id: 1, email: 'a@b.io', name: null } });

    expect(email).toBe('a@b.io');
    expect(auth.isLoggedIn()).toBe(true);
    expect(auth.token()).toBe('abc');
    expect(sessionStorage.getItem('iomt.session')).toContain('abc');
  });

  it('restores a stored session but ignores an expired one', () => {
    storeSession();
    expect(setup().isLoggedIn()).toBe(true);

    TestBed.resetTestingModule();
    sessionStorage.clear();
    storeSession(-1000);
    const auth = setup();
    expect(auth.isLoggedIn()).toBe(false);
    expect(auth.token()).toBeNull();
  });

  it('register returns the created user', () => {
    const auth = setup();
    let id = 0;
    auth.register('n@b.io', 'long-enough', 'N').subscribe(u => (id = u.id));
    const req = http.expectOne('/api/register');
    expect(req.request.body).toEqual({ email: 'n@b.io', password: 'long-enough', name: 'N' });
    req.flush({ user: { id: 7, email: 'n@b.io', name: 'N' } }, { status: 201, statusText: 'Created' });
    expect(id).toBe(7);
  });

  it('logout clears the session even if the API call fails', () => {
    storeSession();
    const auth = setup();
    let done = false;
    auth.logout().subscribe(() => (done = true));
    http.expectOne('/api/logout').flush({ error: 'x' }, { status: 500, statusText: 'Error' });
    expect(done).toBe(true);
    expect(auth.isLoggedIn()).toBe(false);
    expect(sessionStorage.getItem('iomt.session')).toBeNull();
  });
});
