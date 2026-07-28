import { Component, inject } from '@angular/core';
import { AuthService } from '../auth.service';

@Component({
  standalone: false,
  selector: 'app-sidebar',
  templateUrl: './sidebar.component.html',
  styleUrl: './sidebar.component.scss'
})
export class SidebarComponent {
  private authService = inject(AuthService);

  get role(): string | null {
    return this.authService.getRole();
  }

  logout(): void {
    this.authService.logout();
  }
}
