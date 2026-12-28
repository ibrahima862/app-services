import { Component, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { AuthService, errorMessage } from '../auth/auth.service';
import { DocumentService } from '../document.service';

@Component({ imports: [RouterLink], templateUrl: './documents.html', styleUrl: './documents.css' })
export class Documents {
  private documents = inject(DocumentService);
  types = signal<{ id: string; label: string }[]>([]);
  sent = signal<string[]>([]);
  error = signal('');

  constructor() {
    inject(AuthService).me().subscribe({ next: m => this.types.set([
      { id: 'piece_identite', label: 'Pièce d’identité' },
      ...(m.roles.includes('PRESSING') ? [{ id: 'justificatif', label: 'Justificatif d’activité (obligatoire)' }] : []),
    ]), error: e => this.error.set(errorMessage(e)) });
    this.load();
  }

  load() {
    this.documents.mine().subscribe({ next: d => this.sent.set(d.map(x => x.type)), error: e => this.error.set(errorMessage(e)) });
  }

  send(type: string, input: HTMLInputElement) {
    const file = input.files?.[0];
    if (!file) return;
    this.error.set('');
    if (file.size > 2 * 1024 * 1024) { this.error.set('Fichier trop lourd : 2 Mo maximum.'); return; }
    this.documents.send(type, file).subscribe({ next: () => this.load(), error: e => this.error.set(errorMessage(e)) });
  }
  completionPercent = computed(() => {
  const total = this.types().length;
  if (!total) return 0;
  return Math.round((this.sent().length / total) * 100);
});

}
