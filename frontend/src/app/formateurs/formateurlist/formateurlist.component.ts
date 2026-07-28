import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Formateur{
  id:number,
  firstname:string,
  lastname:string,
  email:string,
  phone:string,
  type:string,
  sIRENSIRET:string,
  CV:string,
  insurance:string,
  legalInfos:string,
  nda:string,
}

@Component({
  standalone: false,
  selector: 'app-formateurlist',
  templateUrl: './formateurlist.component.html',
  styleUrl: './formateurlist.component.scss'
})
export class FormateurlistComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  formateurs: Formateur[] = []
  error: string | null = null
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayFormateurs()
  }

  displayFormateurs(): void {
    this.conventionapiservice.getAllFormateurs(this.currentPage).subscribe({
      next: (response) => {
        this.formateurs = response.data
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
      this.displayFormateurs()
    }
  }

  deleteFormateur(id: number) {
    this.conventionapiservice.deleteFormateur(id).subscribe({
      next: () => {
        this.displayFormateurs()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }
}
