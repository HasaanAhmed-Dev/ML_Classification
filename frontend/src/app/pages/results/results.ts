import { Component, inject, signal } from '@angular/core';
import { DatePipe, DecimalPipe } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { errorMessage } from '../../core/error-message';
import { ResultSummary } from '../../core/models';

/** The signed-in user's saved predictions, newest first. */
@Component({
  selector: 'app-results',
  imports: [DatePipe, DecimalPipe, RouterLink],
  templateUrl: './results.html',
})
export class ResultsPage {
  private readonly api = inject(ApiService);
  readonly results = signal<ResultSummary[]>([]);
  readonly total = signal(0);
  readonly page = signal(1);
  readonly perPage = signal(20);
  readonly loading = signal(true);
  readonly error = signal('');

  constructor() {
    this.load(1);
  }

  load(page: number): void {
    this.loading.set(true);
    this.api.results(page).subscribe({
      next: p => {
        this.results.set(p.items);
        this.total.set(p.total);
        this.page.set(p.page);
        this.perPage.set(p.per_page);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.loading.set(false);
      },
    });
  }

  lastPage(): number {
    return Math.max(1, Math.ceil(this.total() / this.perPage()));
  }
}
