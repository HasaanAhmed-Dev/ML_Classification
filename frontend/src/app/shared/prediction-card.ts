import { Component, input } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { PredictionResult } from '../core/models';
import { ProbabilityBars } from './probability-bars';

/** Result of a live prediction, with a link to the saved result. */
@Component({
  selector: 'app-prediction-card',
  imports: [DecimalPipe, RouterLink, ProbabilityBars],
  template: `
    <section class="card" aria-live="polite">
      <h2>Predicted attack stage: {{ result().prediction }}</h2>
      <p>Confidence {{ result().confidence * 100 | number: '1.1-1' }}% · model {{ result().model_version ?? 'n/a' }} ·
        <a [routerLink]="['/results', result().result_id]">saved as result #{{ result().result_id }}</a></p>
      <app-probability-bars [probabilities]="result().probabilities" />
    </section>
  `,
})
export class PredictionCard {
  readonly result = input.required<PredictionResult>();
}
