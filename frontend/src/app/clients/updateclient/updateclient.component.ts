import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';

@Component({
  standalone: false,
  selector: 'app-updateclient',
  templateUrl: './updateclient.component.html',
  styleUrl: './updateclient.component.scss'
})
export class UpdateclientComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);

  id = 0;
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
  errorMessage = ''

  ngOnInit(): void {
    this.id = Number(this.route.snapshot.paramMap.get('id'));
    this.conventionapiservice.getClientById(this.id).subscribe({
      next: (data) => {
        this.name = data.name;
        this.type = data.type;
        this.sIRENSIRET = data.sIRENSIRET;
        this.representative = data.representative;
        this.job = data.job;
        this.email = data.email;
        this.phone = data.phone;
        this.address = data.address;
        this.postalCode = data.postalCode;
        this.city = data.city;
      }
    });
  }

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
      postal_code: this.postalCode,
      city: this.city
    }
    this.conventionapiservice.updateCLient(this.id, clientData).subscribe({
      next: (response) => {
        console.log('success:', response);
        this.submittedClient=response
        this.errorMessage = '';
        this.router.navigate(['/clients', this.id]);
      },
      error: (err) => {
         console.log('erreur:', err);
        this.errorMessage = err.message;
      }
    });
  }
  onTypeChange(): void {
  if (this.type !== 'Entreprise') {
    this.sIRENSIRET = '';
  }
}
}