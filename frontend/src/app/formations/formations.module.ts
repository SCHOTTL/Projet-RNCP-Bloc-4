import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormationslistComponent } from './formationslist/formationslist.component';
import { FormationbyidComponent } from './formationbyid/formationbyid.component';
import { AddformationComponent } from './addformation/addformation.component';
import { UpdateformationComponent } from './updateformation/updateformation.component';



@NgModule({
  declarations: [
    FormationslistComponent,
    FormationbyidComponent,
    AddformationComponent,
    UpdateformationComponent
  ],
  imports: [
    CommonModule
  ]
})
export class FormationsModule { }
