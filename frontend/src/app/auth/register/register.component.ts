import { Component, inject } from '@angular/core';
import { AuthService } from '../../auth.service';
import { Router } from '@angular/router';

@Component({
  standalone: false,
  selector: 'app-register',
  templateUrl: './register.component.html',
  styleUrl: './register.component.scss'
})
export class RegisterComponent {
  private authService = inject(AuthService);
  private router = inject(Router);

  email = ''
  password = ''
  role = ''
  errorMessage = ''

  onSubmit(): void { // ← majuscule manquait
    this.authService.register(this.email, this.role).subscribe({
      next: () => {
        alert('Utilisateur créé. Un mail lui a été envoyé.');
        this.router.navigate(['/']);
      },
      error: () => this.errorMessage = 'Erreur lors de la création.'
    });
  }
}
