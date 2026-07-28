import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Client {
  id: number,
  name: string
}

interface Formation {
  id: number,
  name: string
}

@Component({
  standalone: false,
  selector: 'app-createconvention',
  templateUrl: './createconvention.component.html',
  styleUrl: './createconvention.component.scss'
})
export class CreateconventionComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  clients: Client[] = []
  formations: Formation[] = []
  client_id = 0
  training_program_id = 0
  rythm = ''
  dates: string[] = ['']
  participants: { name: string, email: string, job: string }[] = [
    { name: '', email: '', job: '' }
  ]
  errorMessage = ''

  ngOnInit(): void {
    this.conventionapiservice.getAllClients().subscribe({
      next: (data) => this.clients = data.data,
      error: (err) => this.errorMessage = err.message
    });
    this.conventionapiservice.getAllFormations().subscribe({
      next: (data) => this.formations = data.data,
      error: (err) => this.errorMessage = err.message
    });
  }

  addParticipant(): void {
    this.participants.push({ name: '', email: '', job: '' });
  }

  removeParticipant(index: number): void {
    this.participants.splice(index, 1);
  }

  addDate(): void {
    this.dates.push('');
  }

  removeDate(index: number): void {
    this.dates.splice(index, 1);
  }

  onSubmit(): void {
    const conventionData = {
      client_id: this.client_id,
      training_program_id: this.training_program_id,
      rythm: this.rythm,
      participants: this.participants,
      dates: this.dates
    };
    console.log('client_id:', this.client_id);
    console.log('training_program_id:', this.training_program_id);
    this.conventionapiservice.addConvention(conventionData).subscribe({
      next: () => this.router.navigate(['/conventions']),
      error: () => this.errorMessage = 'Erreur lors de la création.'
    });
  }
}