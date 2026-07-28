import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';

interface Participants{
  id:number
  name:string,
  email:string,
  job:string
}


@Component({
  standalone: false,
  selector: 'app-participantbyid',
  templateUrl: './participantbyid.component.html',
  styleUrl: './participantbyid.component.scss'
})
export class ParticipantbyidComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  participant: Participants | null = null
  error: string | null = null
  ngOnInit(): void {
        const id = Number(this.route.snapshot.paramMap.get('id'));
        this.displayFormateur(id)
  }
  displayFormateur(id:number){
    this.conventionapiservice.getParticipantById(id).subscribe({
      next:(data)=>{
        this.participant=data
      },
      error:(err)=>{
        this.error=err.message
      }
    })
  }
  onDelete(id:number):void{
    this.conventionapiservice.deleteParticipant(id).subscribe({
      next:()=>{
        this.router.navigate(['/participants'])
      },
      error:(err)=>{
        this.error = err.message;
      }
    })
  }
}
