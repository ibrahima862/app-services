import { Component, inject, signal } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { Observable } from 'rxjs';
import { errorMessage } from '../../../core/auth/auth.service';
import { Feedback, FeedbackService } from '../../../core/services/feedback.service';

@Component({
  imports: [],
  templateUrl: './feedback.html', styleUrl: './feedback.css',
})
export class FeedbackPage {
  service = inject(FeedbackService);
  id = inject(ActivatedRoute).snapshot.paramMap.get('id')!;
  data = signal<Feedback | null>(null);
  error = signal('');
  constructor() { this.load(); }
  load() {
    this.service.get(this.id).subscribe({ next: d => this.data.set(d), error: e => this.error.set(errorMessage(e)) });
  }
  run(action: Observable<unknown>) {
    this.error.set('');
    action.subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
}
