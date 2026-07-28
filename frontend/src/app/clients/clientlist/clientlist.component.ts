import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';


interface Client{
  id:number,
  name:string,
  type:string,
   sIRENSIRET: string,
  representative:string,
  job:string,
  email:string,
  phone:string,
  address:string,
  postalCode: number,
  city:string
}

@Component({
  standalone: false,
  selector: 'app-clientlist',
  templateUrl: './clientlist.component.html',
  styleUrl: './clientlist.component.scss'
})
export class ClientlistComponent implements OnInit {
  private conventionsapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  clients: Client[] = []
  error: string | null = null
  currentPage = 1
  totalPages = 1
  total = 0
  pages: number[] = []

  ngOnInit(): void {
    this.displayClients()
  }

  displayClients(): void {
    this.conventionsapiservice.getAllClients(this.currentPage).subscribe({
      next: (response) => {
        this.clients = response.data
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
      this.displayClients()
    }
  }

  onDelete(id: number): void {
    this.conventionsapiservice.deleteClient(id).subscribe({
      next: () => {
        this.displayClients()
      },
      error: (err) => {
        this.error = err.message
      }
    })
  }
}
