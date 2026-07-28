import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Formateur {
  id: number,
  firstname: string,
  lastname: string,
}

@Component({
  standalone: false,
  selector: 'app-addformation',
  templateUrl: './addformation.component.html',
  styleUrl: './addformation.component.scss'
})
export class AddformationComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  formateurs: Formateur[] = []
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
    this.displayFormateurs();
  }

  onSubmit(): void {
    const formData = new FormData()
    formData.append('name', this.name)
    formData.append('globalObjective', this.global_objective)
    formData.append('educationalObjective', this.educational_objective)
    formData.append('program', this.program)
    formData.append('duration', this.duration)
    formData.append('prerequisites', this.prerequisites)
    formData.append('participants', this.participants)
    formData.append('horaires', this.horaires)
    formData.append('status', String(this.status))
    formData.append('publicVise', this.publicVise)
    formData.append('rythm', this.rythm)
    formData.append('place', this.place)
    formData.append('price', this.price)
    formData.append('contact', this.contact)
    formData.append('trainer', String(this.trainer_id))

    this.conventionapiservice.addFormation(formData).subscribe({
      next: (response) => {
        this.submittedFormation = response;
        this.router.navigate(['/formations'])
      },
      error: () => {
        this.errorMessage = 'There was an error creating the formation. Please try again.';
        this.submittedFormation = null;
      }
    })
  }


  displayFormateurs(): void {
    this.conventionapiservice.getAllFormateurs().subscribe({
      next: (data) => {
        this.formateurs = data.data
      },
      error: (err) => {
        this.errorMessage = err.message
      }
    })
  }
}