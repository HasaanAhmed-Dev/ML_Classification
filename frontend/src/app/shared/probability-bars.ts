import { Component, computed, input } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { Probabilities } from '../core/models';

/** Horizontal bars of class probabilities, highest first. */
@Component({
  selector: 'app-probability-bars',
  imports: [DecimalPipe],
  template: `
    <ul class="bars" aria-label="Class probabilities">
      @for (b of bars(); track b.name) {
        <li>
          <span class="name">{{ b.name }}</span>
          <span class="bar" aria-hidden="true"><span class="fill" [style.width.%]="b.value * 100"></span></span>
          <span class="val">{{ b.value * 100 | number: '1.1-1' }}%</span>
        </li>
      }
    </ul>
  `,
  styles: `
    .bars { list-style: none; padding: 0; margin: .5rem 0; }
    li { display: grid; grid-template-columns: 150px 1fr 60px; gap: .5rem; align-items: center; margin: .25rem 0; font-size: .85rem; }
    .bar { background: #dde6ef; height: .8rem; border-radius: 4px; overflow: hidden; }
    .fill { display: block; height: 100%; background: #2b6cb0; }
    .val { text-align: right; font-variant-numeric: tabular-nums; }
  `,
})
export class ProbabilityBars {
  readonly probabilities = input.required<Probabilities>();
  readonly bars = computed(() =>
    Object.entries(this.probabilities())
      .map(([name, value]) => ({ name, value }))
      .sort((a, b) => b.value - a.value));
}
