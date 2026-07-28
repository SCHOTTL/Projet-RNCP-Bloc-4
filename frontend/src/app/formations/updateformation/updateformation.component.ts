import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';

interface Formateur {
  id: number,
  firstname: string,
  lastname: string,
}

@Component({
  standalone: false,
  selector: 'app-updateformation',
  templateUrl: './updateformation.component.html',
  styleUrl: './updateformation.component.scss'
})
export class UpdateformationComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);

  formateurs: Formateur[] = []
  id = 0
  name = ''
  global_objective = ''
  educational_objective = ''
  program = ''
  duration = ''
  prerequisites = ''
  participants = ''
  horaires = ''
  status = false
  publicVise = ''
  rythm = ''
  place = ''
  price = ''
  contact = ''
  trainer_id = 0
  submittedFormation: unknown = null
  errorMessage = ''

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.displayFormateurs();
    this.conventionapiservice.getFormationById(this.id).subscribe({
      next: (data) => {
        this.name = data.name;
        this.global_objective = data.global_objective;
        this.educational_objective = data.educational_objective;
        this.program = data.program;
        this.duration = data.duration;
        this.prerequisites = data.prerequisites;
        this.participants = data.participants;
        this.horaires = data.horaires;
        this.status = data.status;
        this.publicVise = data.publicVise;
        this.rythm = data.rythm;
        this.place = data.place;
        this.price = data.price;
        this.contact = data.contact;
        this.trainer_id = data.trainer?.id ?? 0;
      },
      error: (err) => {
        this.errorMessage = err.message;
      }
    });
  }

  onSubmit(): void {
    const formData = new FormData();
    formData.append('name', this.name);
    formData.append('globalObjective', this.global_objective);
    formData.append('educationalObjective', this.educational_objective);
    formData.append('program', this.program);
    formData.append('duration', this.duration);
    formData.append('prerequisites', this.prerequisites);
    formData.append('participants', this.participants);
    formData.append('horaires', this.horaires);
    formData.append('status', String(this.status));
    formData.append('publicVise', this.publicVise);
    formData.append('rythm', this.rythm);
    formData.append('place', this.place);
    formData.append('price', this.price);
    formData.append('contact', this.contact);
    formData.append('trainer', String(this.trainer_id));

    this.conventionapiservice.updateFormation(this.id, formData).subscribe({
      next: () => {
        this.router.navigate(['/formations', this.id]);
      },
      error: () => {
        this.errorMessage = 'Erreur lors de la modification. Veuillez réessayer.';
      }
    });
  }

  displayFormateurs(): void {
    this.conventionapiservice.getAllFormateurs().subscribe({
      next: (data) => {
        this.formateurs = data.data;
      },
      error: (err) => {
        this.errorMessage = err.message;
      }
    });
  }
}