import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { Features, FlowDetail, FlowSummary, Page, PredictionResult, ResultDetail, ResultSummary } from './models';

/** Typed client of the PHP API (catalog, predictions, saved results). */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  flows(className: string | null = null, page = 1): Observable<Page<FlowSummary>> {
    let params = new HttpParams().set('page', page);
    if (className) {
      params = params.set('class', className);
    }
    return this.http.get<Page<FlowSummary>>('/api/flows', { params });
  }

  flow(id: number): Observable<FlowDetail> {
    return this.http.get<{ flow: FlowDetail }>(`/api/flows/${id}`).pipe(map(r => r.flow));
  }

  predict(features: Features, flowId: number | null = null): Observable<PredictionResult> {
    const body = flowId === null ? { features } : { features, flow_id: flowId };
    return this.http.post<PredictionResult>('/api/predict', body);
  }

  results(page = 1): Observable<Page<ResultSummary>> {
    return this.http.get<Page<ResultSummary>>('/api/results', { params: new HttpParams().set('page', page) });
  }

  result(id: number): Observable<ResultDetail> {
    return this.http.get<{ result: ResultDetail }>(`/api/results/${id}`).pipe(map(r => r.result));
  }
}
