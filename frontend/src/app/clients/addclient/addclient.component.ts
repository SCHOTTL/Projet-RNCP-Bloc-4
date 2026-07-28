import { Component, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

@Component({
  standalone: false,
  selector: 'app-addclient',
  templateUrl: './addclient.component.html',
  styleUrl: './addclient.component.scss'
})
export class AddclientComponent {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  name = ''
  type = ''
  sIRENSIRET = ''
  representative = ''
  job = ''
  email = ''
  phone = ''
  address = ''
  postalCode = ''
  city = ''
  submittedClient: unknown = null
  errorMessage = '';

  onSubmit(): void {
    const clientData = {
      name: this.name,
      type: this.type,
      sIRENSIRET: this.sIRENSIRET,
      representative: this.type === 'Particulier' ? this.name : this.representative,
      job: this.job,
      email: this.email,
      address: this.address,
      phone: this.phone,
      postalCode: this.postalCode,
      city: this.city
    }
    this.conventionapiservice.addClient(clientData).subscribe({
      next: (response) => {
        this.submittedClient = response
        this.errorMessage = '';
        this.router.navigate(['/clients']);
      },
      error: () => {
        this.errorMessage = 'There was an error creating the client. Please try again.';
        this.submittedClient = null;
      }
    })
  }
  onTypeChange(): void {
  if (this.type !== 'Entreprise') {
    this.sIRENSIRET = '';
  }
}
}
