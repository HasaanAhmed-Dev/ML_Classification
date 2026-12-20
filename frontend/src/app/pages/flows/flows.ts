import { Component, inject, signal } from '@angular/core';
import { DecimalPipe } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApiService } from '../../core/api.service';
import { errorMessage } from '../../core/error-message';
import { CLASS_NAMES, FlowSummary } from '../../core/models';

/** Catalog of example flows (one per attack stage), filterable by class. */
@Component({
  selector: 'app-flows',
  imports: [DecimalPipe, FormsModule, RouterLink],
  templateUrl: './flows.html',
})
export class FlowsPage {
  private readonly api = inject(ApiService);
  readonly classes = CLASS_NAMES;
  readonly flows = signal<FlowSummary[]>([]);
  readonly total = signal(0);
  readonly loading = signal(true);
  readonly error = signal('');
  selectedClass = '';

  constructor() {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.error.set('');
    this.api.flows(this.selectedClass || null).subscribe({
      next: page => {
        this.flows.set(page.items);
        this.total.set(page.total);
        this.loading.set(false);
      },
      error: (err: unknown) => {
        this.error.set(errorMessage(err));
        this.loading.set(false);
      },
    });
  }
}
