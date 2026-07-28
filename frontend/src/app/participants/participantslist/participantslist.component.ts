import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Participants{
  id:number
  name:string,
  email:string,
  job:string
}

@Component({
  standalone: false,
  selector: 'app-participantslist',
  templateUrl: './participantslist.component.html',
  styleUrl: './participantslist.component.scss'
})
export class ParticipantslistComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  participants: Participants[] = []
  error: string | null = null
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayParticipants()
  }

  displayParticipants(): void {
    this.conventionapiservice.getAllParticipants(this.currentPage).subscribe({
      next: (response) => {
        this.participants = response.data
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
      this.displayParticipants()
    }
  }

  onDelete(id: number): void {
    this.conventionapiservice.deleteParticipant(id).subscribe({
      next: () => {
        this.displayParticipants()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }
}
