import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Convention{
  id:number,
  rythm:string,
  participants:number,
  sessions:number,
  client_id:{
    name:string
  },
  training_program_id:{
    name:string,
  }
}

@Component({
  standalone: false,
  selector: 'app-conventionslist',
  templateUrl: './conventionslist.component.html',
  styleUrl: './conventionslist.component.scss'
})
export class ConventionslistComponent implements OnInit {
  private conventionsapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  conventions: Convention[] = []
  error: string | null = null
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayConventions()
  }

  displayConventions(): void {
    this.conventionsapiservice.getAllConventions(this.currentPage).subscribe({
      next: (response) => {
        this.conventions = response.data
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
      this.displayConventions()
    }
  }

  deleteConvention(id: number): void {
    this.conventionsapiservice.deleteConvention(id).subscribe({
      next: () => {
        this.displayConventions()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }
}
