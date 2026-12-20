import { Component, inject, input, numberAttribute, signal, OnInit } from '@angular/core';
import { DatePipe, DecimalPipe, KeyValuePipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { errorMessage } from '../../core/error-message';
import { ResultDetail } from '../../core/models';
import { ProbabilityBars } from '../../shared/probability-bars';

/** One saved prediction: class, probabilities and the submitted features. */
@Component({
  selector: 'app-result-detail',
  imports: [DatePipe, DecimalPipe, KeyValuePipe, RouterLink, ProbabilityBars],
  templateUrl: './result-detail.html',
})
export class ResultDetailPage implements OnInit {
  private readonly api = inject(ApiService);
  readonly id = input.required({ transform: numberAttribute });
  readonly result = signal<ResultDetail | null>(null);
  readonly loading = signal(true);
  readonly error = signal('');

  ngOnInit(): void {
    this.api.result(this.id()).subscribe({
      next: r => {
        this.result.set(r);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.loading.set(false);
      },
    });
  }

  readonly keepOrder = (): number => 0;
}
