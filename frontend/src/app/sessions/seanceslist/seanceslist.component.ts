import { Component, OnInit, inject } from '@angular/core';
import { ConventionsapiService } from '../../convetionsapi.service';
import { CalendarOptions } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import { Router } from '@angular/router';

interface Seance{
  id:number,
  date:Date,
  contract_id: {
    client_id: {
      name: string
    },
    training_program_id: {
      name: string
    }
  }
}



@Component({
  standalone: false,
  selector: 'app-seanceslist',
  templateUrl: './seanceslist.component.html',
  styleUrl: './seanceslist.component.scss'
})
export class SeanceslistComponent implements OnInit {
  private conventionapiservice = inject(ConventionsapiService);
  private router = inject(Router);

  seances: Seance[] = []
  error: string | null = null
  calendarOptions: CalendarOptions = {
    plugins: [dayGridPlugin],
    initialView: 'dayGridMonth',
    locale: 'fr',
    events: []
  };
  ngOnInit(): void {
    this.displaySeances()
  }
  displaySeances(){
    this.conventionapiservice.getAllSeances().subscribe({
      next: (data) => {
      this.calendarOptions.events = data.map((seances: Seance) => ({
        title: seances.contract_id.training_program_id.name + ' — ' + seances.contract_id.client_id.name,
        date: seances.date
      }));
    },
      error:(err)=>{
        this.error=err.message
      }
    })
  }
}
