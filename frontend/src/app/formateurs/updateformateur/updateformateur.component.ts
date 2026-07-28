import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router, ActivatedRoute } from '@angular/router';

@Component({
  standalone: false,
  selector: 'app-updateformateur',
  templateUrl: './updateformateur.component.html',
  styleUrl: './updateformateur.component.scss'
})
export class UpdateformateurComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);

  id = 0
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
  ngOnInit(): void {
    this.id=Number(this.route.snapshot.paramMap.get('id'))
    this.conventionapiservice.getFormateurById(this.id).subscribe({
      next:(data)=>{
        this.firstname= data.firstname;
        this.lastname=data.lastname;
        this.email=data.email;
        this.phone=data.phone
        this.type=data.type
        this.sIRENSIRET=data.sIRENSIRET
        this.legalInfos=data.legalInfos
        this.nda=data.nda
      }
    })
  }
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
  this.conventionapiservice.updateFormateur(this.id, formData).subscribe({
    next: () => {
      this.router.navigate(['/formateurs'])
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
