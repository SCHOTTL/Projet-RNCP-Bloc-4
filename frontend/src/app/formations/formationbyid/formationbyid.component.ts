import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { environment } from '../../../environments/environment';
import { AuthService } from '../../auth.service';

interface Formation{
  id:number,
  name:string,
  global_objective:string,
  educational_objective:string,
  program:string,
  duration:number,
  prerequisites:string,
  participants:number,
  horaires:string,
  status:boolean,
  publicVise:string,
  rythm:string,
  place:string,
  price:number,
  min_participants:string,
  contact:string,
  training_program_file:string,
  trainer_id:string

}
@Component({
  standalone: false,
  selector: 'app-formationbyid',
  templateUrl: './formationbyid.component.html',
  styleUrl: './formationbyid.component.scss'
})
export class FormationbyidComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private authService = inject(AuthService);

  formation: Formation | null = null
  error: string | null = null
  uploadsUrl = environment.uploadsUrl

  get role(): string | null {
    return this.authService.getRole();
  }

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.displayFormationById(id)
  }
  displayFormationById(id:number){
    this.conventionapiservice.getFormationById(id).subscribe({
      next:(data)=>{
        this.formation=data
      },error:(err)=>{
        this.error=err.message
      }
    })
  }
  onDelete(id:number):void{
    this.conventionapiservice.deleteFormation(id).subscribe({
      next:()=>{
        this.router.navigate(['/formations'])
      },
      error:(err)=>{
        this.error = err.message;
      }
    })
  }
}
