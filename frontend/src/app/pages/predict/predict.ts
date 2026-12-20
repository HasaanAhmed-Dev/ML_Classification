import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService } from '../../core/api.service';
import { errorMessage } from '../../core/error-message';
import { FEATURES } from '../../core/feature-schema';
import { Features, FlowSummary, PredictionResult } from '../../core/models';
import { PredictionCard } from '../../shared/prediction-card';

/** Custom input: the full model form (one box per feature). Examples can be loaded from the catalog. */
@Component({
  selector: 'app-predict',
  imports: [FormsModule, PredictionCard],
  templateUrl: './predict.html',
})
export class PredictPage {
  private readonly api = inject(ApiService);
  readonly fields = FEATURES;
  readonly examples = signal<FlowSummary[]>([]);
  readonly loadedFlow = signal<number | null>(null);
  readonly loading = signal(false);
  readonly error = signal('');
  readonly result = signal<PredictionResult | null>(null);
  values: Record<string, number | string | null> = {};

  constructor() {
    this.clear();
    this.api.flows().subscribe({ next: page => this.examples.set(page.items), error: () => this.examples.set([]) });
  }

  loadExample(id: number): void {
    this.error.set('');
    this.result.set(null);
    this.api.flow(id).subscribe({
      next: flow => {
        for (const f of this.fields) {
          this.values[f.name] = flow.features[f.name] ?? null;
        }
        this.loadedFlow.set(id);
      },
      error: (err: unknown) => this.error.set(errorMessage(err)),
    });
  }

  clear(): void {
    for (const f of this.fields) {
      this.values[f.name] = null;
    }
    this.loadedFlow.set(null);
    this.result.set(null);
    this.error.set('');
  }

  /** Builds the payload; returns null (and sets an error) if any box is empty or not a finite number. */
  payload(): Features | null {
    const features: Features = {};
    for (const f of this.fields) {
      const raw = this.values[f.name];
      if (raw === null || raw === undefined || raw === '') {
        this.error.set(`Enter a value for "${f.label}".`);
        return null;
      }
      const numeric = Number(raw);
      if (!Number.isFinite(numeric)) {
        this.error.set(`"${f.label}" must be a number.`);
        return null;
      }
      features[f.name] = numeric;
    }
    return features;
  }

  submit(): void {
    this.error.set('');
    this.result.set(null);
    const features = this.payload();
    if (!features) {
      return;
    }
    this.loading.set(true);
    this.api.predict(features, this.loadedFlow()).subscribe({
      next: result => {
        this.result.set(result);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
