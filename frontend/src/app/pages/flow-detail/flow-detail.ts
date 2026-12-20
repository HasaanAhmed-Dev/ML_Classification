import { Component, inject, input, numberAttribute, signal, OnInit } from '@angular/core';
import { DecimalPipe, KeyValuePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { errorMessage } from '../../core/error-message';
import { FlowDetail, PredictionResult } from '../../core/models';
import { PredictionCard } from '../../shared/prediction-card';
import { ProbabilityBars } from '../../shared/probability-bars';

/** One catalog flow: its features, the stored prediction, and a live "Run prediction" button. */
@Component({
  selector: 'app-flow-detail',
  imports: [DecimalPipe, KeyValuePipe, RouterLink, PredictionCard, ProbabilityBars],
  templateUrl: './flow-detail.html',
})
export class FlowDetailPage implements OnInit {
  private readonly api = inject(ApiService);
  readonly id = input.required({ transform: numberAttribute });
  readonly flow = signal<FlowDetail | null>(null);
  readonly result = signal<PredictionResult | null>(null);
  readonly loading = signal(true);
  readonly predicting = signal(false);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.flow(this.id()).subscribe({
      next: flow => {
        this.flow.set(flow);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.loading.set(false);
      },
    });
  }

  runPrediction(): void {
    const flow = this.flow();
    if (!flow) {
      return;
    }
    this.predicting.set(true);
    this.error.set('');
    this.api.predict(flow.features, flow.id).subscribe({
      next: result => {
        this.result.set(result);
        this.predicting.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.predicting.set(false);
      },
    });
  }

  /** Keeps the feature order of the API response in the keyvalue pipe. */
  readonly keepOrder = (): number => 0;
}
