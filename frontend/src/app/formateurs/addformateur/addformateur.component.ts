import { Component, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

@Component({
  standalone: false,
  selector: 'app-addformateur',
  templateUrl: './addformateur.component.html',
  styleUrl: './addformateur.component.scss'
})
export class AddformateurComponent {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  firstname = ''
  lastname = ''
  email = ''
  phone = ''
  type = ''
  sIRENSIRET = ''
  CV: File | null = null
  insurance: File | null = null
  legalInfos = ''
  nda = ''
  submittedFormateur: unknown = null
  errorMessage = ''
  onSubmit():void{
  const formData = new FormData();
  formData.append('firstname', this.firstname);
  formData.append('lastname',this.lastname)
  formData.append('email', this.email);
  formData.append('phone',this.phone)
  formData.append('type', this.type);
  formData.append('sIRENSIRET', this.sIRENSIRET);
  if (this.CV) formData.append('CV', this.CV);
  if (this.insurance) formData.append('insurance', this.insurance);
  formData.append('legalInfos',this.legalInfos)
  formData.append('nda', this.nda);
    this.conventionapiservice.addFormateur(formData).subscribe({
      next:(response)=>{
        this.submittedFormateur=response
        this.router.navigate(['/formateurs'])
      },
      error: () => {
        this.errorMessage = 'There was an error creating the formateur. Please try again.';
        this.submittedFormateur = null;
      }
    })
  }
  onFileChange(event: Event, field: string): void {
  const input = event.target as HTMLInputElement;
  if (input.files?.length) {
    if (field === 'CV') this.CV = input.files[0];
    if (field === 'insurance') this.insurance = input.files[0];
  }
  }
}
