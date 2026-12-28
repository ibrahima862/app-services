import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';

@Injectable({ providedIn: 'root' })
export class DocumentService {
  private http = inject(HttpClient);
  mine() { return this.http.get<{ type: string }[]>('/api/documents'); }
  send(type: string, file: File) {
    const data = new FormData();
    data.append('type', type);
    data.append('file', file);
    return this.http.post('/api/documents', data);
  }
  ofUser(userId: string) { return this.http.get<{ id: number; type: string }[]>(`/api/admin/users/${userId}/documents`); }
  download(id: number) { return this.http.get(`/api/admin/documents/${id}`, { responseType: 'blob', observe: 'response' }); }
}
