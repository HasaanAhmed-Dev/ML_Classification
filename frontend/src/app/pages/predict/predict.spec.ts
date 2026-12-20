import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { FEATURES } from '../../core/feature-schema';
import { PredictPage } from './predict';

describe('PredictPage', () => {
  let http: HttpTestingController;

  function create(): PredictPage {
    TestBed.configureTestingModule({
      imports: [PredictPage],
      providers: [provideRouter([]), provideHttpClient(), provideHttpClientTesting()],
    });
    http = TestBed.inject(HttpTestingController);
    const page = TestBed.createComponent(PredictPage).componentInstance;
    http.expectOne(r => r.url === '/api/flows').flush({ items: [{ id: 1, label: 'Benign', prediction: 'Benign', confidence: 1 }], total: 1, page: 1, per_page: 20 });
    return page;
  }

  it('has one input per model feature (65)', () => {
    expect(create().fields.length).toBe(65);
    expect(FEATURES.length).toBe(65);
  });

  it('rejects an empty form without calling the API', () => {
    const page = create();
    page.submit();
    expect(page.error()).toContain('Enter a value');
    http.expectNone('/api/predict');
  });

  it('rejects a non-numeric value', () => {
    const page = create();
    for (const f of page.fields) page.values[f.name] = 1;
    page.values[page.fields[3].name] = 'abc';
    expect(page.payload()).toBeNull();
    expect(page.error()).toContain('must be a number');
  });

  it('loads an example from the catalog and submits it with its flow id', () => {
    const page = create();
    page.loadExample(1);
    const features = Object.fromEntries(page.fields.map(f => [f.name, 2]));
    http.expectOne('/api/flows/1').flush({ flow: { id: 1, label: 'Benign', features, prediction: 'Benign', confidence: 1, probabilities: {} } });
    page.submit();
    const req = http.expectOne('/api/predict');
    expect(req.request.body).toEqual({ features, flow_id: 1 });
    req.flush({ result_id: 5, prediction: 'Benign', confidence: 0.9, probabilities: { Benign: 0.9 }, model_version: '2.0', flow_id: 1 });
    expect(page.result()?.result_id).toBe(5);
  });
});
