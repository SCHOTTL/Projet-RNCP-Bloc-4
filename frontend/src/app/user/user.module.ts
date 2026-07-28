import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { UserlistComponent } from './userlist/userlist.component';
import { ProfilComponent } from './profil/profil.component';



@NgModule({
  declarations: [
    UserlistComponent,
    ProfilComponent
  ],
  imports: [
    CommonModule,
    FormsModule
  ]
})
export class UserModule { }
