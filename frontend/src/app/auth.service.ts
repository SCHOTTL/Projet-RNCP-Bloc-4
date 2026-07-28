import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { tap } from 'rxjs/operators';
import { Router } from '@angular/router';
import {environment} from '../environments/environment'

interface AuthResponse {
  roles: string[];
}

@Injectable({ providedIn: 'root' })
export class AuthService {
  private apiUrl = environment.apiUrl;
  private role: string | null = null;
  private http = inject(HttpClient);
  private router = inject(Router);

  login(email: string, password: string): Observable<AuthResponse> {
    return this.http.post<AuthResponse>(`${this.apiUrl}/login`, { email, password }, {
      withCredentials: true
    }).pipe(
      tap(response => {
        this.role = response.roles?.[0] ?? null;
      })
    );
  }

  logout(): void {
    this.role = null;
    this.http.post(`${this.apiUrl}/logout`, {}, { withCredentials: true }).subscribe();
    this.router.navigate(['/']);
  }

  isLoggedIn(): boolean {
    return this.role !== null;
  }

  register(email: string, role: string): Observable<void> {
    return this.http.post<void>(`${this.apiUrl}/users/new`, { email, role });
  }

  checkAuth(): Observable<AuthResponse> {
    return this.http.get<AuthResponse>(`${this.apiUrl}/me`, { withCredentials: true }).pipe(
      tap(response => {
        this.role = response.roles?.[0] ?? null;
      })
    );
  }

  getRole(): string | null {
    return this.role;
  }
}