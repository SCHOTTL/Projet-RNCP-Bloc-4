import { Component, OnInit, inject } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';

interface Client{
  id:number,
  name:string,
  type:string,
  sIRENSIRET:string,
  representative:string,
  job:string,
  email:string,
  phone:string,
  address:string,
  postalCode: number,
  city:string
}

@Component({
  standalone: false,
  selector: 'app-clientbyid',
  templateUrl: './clientbyid.component.html',
  styleUrl: './clientbyid.component.scss'
})


export class ClientbyidComponent implements OnInit {
  private conventionsapiservice = inject(ConventionsapiService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);

  client: Client | null = null
  error: string | null = null

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.displayClientById(id);
  }
  displayClientById(id:number):void{
    this.conventionsapiservice.getClientById(id).subscribe({
      next:(data)=>{
        this.client=data
      },
      error: (err) => {
        this.error = err.message;
      }
    })
  }
  onDelete(id:number):void{
    this.conventionsapiservice.deleteClient(id).subscribe({
      next:()=>{
        this.router.navigate(['/clients'])
      },
      error:(err)=>{
        this.error = err.message;
      }
    })
  }
}
