import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ApiService } from './api.service';

describe('ApiService', () => {
  let api: ApiService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    api = TestBed.inject(ApiService);
    http = TestBed.inject(HttpTestingController);
  });
  afterEach(() => http.verify());

  it('lists flows with class filter and page', () => {
    api.flows('Exfiltration', 2).subscribe();
    const req = http.expectOne(r => r.url === '/api/flows');
    expect(req.request.params.get('class')).toBe('Exfiltration');
    expect(req.request.params.get('page')).toBe('2');
    req.flush({ items: [], total: 0, page: 2, per_page: 20 });
  });

  it('unwraps flow and result details', () => {
    let label = '';
    let prediction = '';
    api.flow(3).subscribe(f => (label = f.label));
    api.result(9).subscribe(r => (prediction = r.prediction));
    http.expectOne('/api/flows/3').flush({ flow: { id: 3, label: 'Benign', features: {}, prediction: 'Benign', confidence: 1, probabilities: {} } });
    http.expectOne('/api/results/9').flush({ result: { id: 9, prediction: 'Exfiltration' } });
    expect([label, prediction]).toEqual(['Benign', 'Exfiltration']);
  });

  it('sends features, and flow_id only when given', () => {
    api.predict({ a: 1 }).subscribe();
    api.predict({ a: 1 }, 4).subscribe();
    const [plain, withFlow] = http.match('/api/predict');
    expect(plain.request.body).toEqual({ features: { a: 1 } });
    expect(withFlow.request.body).toEqual({ features: { a: 1 }, flow_id: 4 });
    plain.flush({});
    withFlow.flush({});
  });
});
