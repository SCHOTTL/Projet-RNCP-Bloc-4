import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface User{
  id:number
  email:string,
  roles:string[]
}

@Component({
  standalone: false,
  selector: 'app-userlist',
  templateUrl: './userlist.component.html',
  styleUrl: './userlist.component.scss'
})
export class UserlistComponent implements OnInit {
  private conventionsapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  users: User[] = []
  error = ''
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayUsers()
  }

  displayUsers(): void {
    this.conventionsapiservice.getAllusers(this.currentPage).subscribe({
      next: (response) => {
        this.users = response.data
        this.total = response.total
        this.totalPages = response.totalPages
        this.pages = Array.from({ length: this.totalPages }, (_, i) => i + 1)
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }

  goToPage(page: number): void {
    if (page >= 1 && page <= this.totalPages) {
      this.currentPage = page
      this.displayUsers()
    }
  }

  deleteUser(id: number): void {
    this.conventionsapiservice.deleteUser(id).subscribe({
      next: () => {
        this.displayUsers()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }

  promoteUser(id: number): void {
    this.conventionsapiservice.updateUserRole(id, 'ROLE_ADMIN').subscribe({
      next: () => this.displayUsers(),
      error: (err) => this.error = err.message
    })
  }

  demoteUser(id: number): void {
    this.conventionsapiservice.updateUserRole(id, 'ROLE_FORMATEUR').subscribe({
      next: () => this.displayUsers(),
      error: (err) => this.error = err.message
    })
  }
}
