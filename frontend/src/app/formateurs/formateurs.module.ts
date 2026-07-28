import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormateurlistComponent } from './formateurlist/formateurlist.component';
import { FormateurbyidComponent } from './formateurbyid/formateurbyid.component';
import { AddformateurComponent } from './addformateur/addformateur.component';
import { UpdateformateurComponent } from './updateformateur/updateformateur.component';



@NgModule({
  declarations: [
    FormateurlistComponent,
    FormateurbyidComponent,
    AddformateurComponent,
    UpdateformateurComponent
  ],
  imports: [
    CommonModule
  ]
})
export class FormateursModule { }
