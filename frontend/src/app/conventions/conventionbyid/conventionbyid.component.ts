import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';

interface Convention{
  id:number,
  rythm:string,
  participants:number,
  sessions:number,
  convention_file:string
  client_id:{
    name:string,
    sIRENSIRET:string,
    representative:string,
    job:string,
    email:string,
    phone:string,
    address:string,
    postalCode: number,
    city:string
  },
  training_program_id:{
    name:string,
    duration:number,
    horaires:string,
    rythm:string,
    place:string,
    price:number,
    contact:string,
    trainer_id:string
  }
}

@Component({
  standalone: false,
  selector: 'app-conventionbyid',
  templateUrl: './conventionbyid.component.html',
  styleUrl: './conventionbyid.component.scss'
})
export class ConventionbyidComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  convention: Convention | null = null
  error: string | null = null

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.displayConventionById(id)
  }
  displayConventionById(id:number):void{
    this.conventionapiservice.getConventionById(id).subscribe({
      next:(data)=>{
        this.convention=data
      },
      error:(err)=>{
        this.error=err.message
      }
    })
  }
  deleteConvention(id:number):void{
    this.conventionapiservice.deleteConvention(id).subscribe({
      next:()=>{
        this.router.navigate(['/conventions'])
      },
      error:(err)=>{
        this.error = err.message;
      }
    })
  }

}
