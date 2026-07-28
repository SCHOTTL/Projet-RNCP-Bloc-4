import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { AuthService } from '../../auth.service';

interface Formation{
  id:number,
  name:string,
  global_objective:string,
  educational_objective:string,
  program:string,
  duration:number,
  prerequisites:string,
  participants:number,
  horaires:string,
  status:boolean,
  public_visé:string,
  rythm:string,
  place:string,
  price:number,
  min_participants:string,
  contact:string,
  training_program_file:string,
  trainer_id:string

}

@Component({
  standalone: false,
  selector: 'app-formationslist',
  templateUrl: './formationslist.component.html',
  styleUrl: './formationslist.component.scss'
})
export class FormationslistComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);
  private authService = inject(AuthService);

  get role(): string | null {
    return this.authService.getRole();
  }

  formations: Formation[] = []
  error: string | null = null
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayFormations()
  }

  displayFormations(): void {
    this.conventionapiservice.getAllFormations(this.currentPage).subscribe({
      next: (response) => {
        this.formations = response.data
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
      this.displayFormations()
    }
  }

  onDelete(id: number): void {
    this.conventionapiservice.deleteFormation(id).subscribe({
      next: () => {
        this.displayFormations()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }
}
