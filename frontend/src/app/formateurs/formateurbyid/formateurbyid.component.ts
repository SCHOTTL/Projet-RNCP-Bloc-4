import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router, ActivatedRoute } from '@angular/router';
import { environment } from '../../../environments/environment';

interface Formateur{
  id:number,
  firstname:string,
  lastname:string,
  email:string,
  phone:string,
  type:string,
  sIRENSIRET:string,
  CV:string,
  insurance:string,
  legalInfos:string,
  nda:string,
}

@Component({
  standalone: false,
  selector: 'app-formateurbyid',
  templateUrl: './formateurbyid.component.html',
  styleUrl: './formateurbyid.component.scss'
})
export class FormateurbyidComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  formateur: Formateur | null = null
  error: string | null = null
  uploadsUrl = environment.uploadsUrl

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.displayFormateurById(id)
  }
  displayFormateurById(id:number){
    this.conventionapiservice.getFormateurById(id).subscribe({
      next:(data)=>{
        this.formateur=data
      },
      error:(err)=>{
        this.error=err.message
      }
    })
  }
  deleteFormateur(id:number){
    this.conventionapiservice.deleteFormateur(id).subscribe({
      next:()=>{
        this.router.navigate(['/formateurs'])
      },
      error:(err)=>{
        this.error = err.message;
      }
    })
  }
}
