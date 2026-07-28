import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ParticipantslistComponent } from './participantslist/participantslist.component';
import { ParticipantbyidComponent } from './participantbyid/participantbyid.component';



@NgModule({
  declarations: [
    ParticipantslistComponent,
    ParticipantbyidComponent
  ],
  imports: [
    CommonModule
  ]
})
export class ParticipantsModule { }
