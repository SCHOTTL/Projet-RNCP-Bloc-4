import { Component, OnInit, inject } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../../environments/environment';

@Component({
  standalone: false,
  selector: 'app-reset-password',
  templateUrl: './reset-password.component.html',
  styleUrl: './reset-password.component.scss'
})
export class ResetPasswordComponent implements OnInit {
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  private http = inject(HttpClient);

  token = ''
  password = ''
  confirm = ''
  errorMessage = ''

  ngOnInit(): void {
    this.token = this.route.snapshot.paramMap.get('token') ?? '';
  }

  onSubmit(): void {
    if (this.password !== this.confirm) {
      this.errorMessage = 'Les mots de passe ne correspondent pas.';
      return;
    }
    this.http.post(`${environment.apiUrl}/reset-password/${this.token}`, {
      password: this.password
    }).subscribe({
      next: () => this.router.navigate(['/login']),
      error: () => this.errorMessage = 'Token invalide ou expiré.'
    });
  }
}