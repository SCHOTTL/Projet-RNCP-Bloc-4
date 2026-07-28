import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ClientlistComponent } from './clientlist/clientlist.component';
import { ClientbyidComponent } from './clientbyid/clientbyid.component';
import { AddclientComponent } from './addclient/addclient.component';
import { UpdateclientComponent } from './updateclient/updateclient.component';
@NgModule({
  declarations: [
    ClientlistComponent,
    ClientbyidComponent,
    AddclientComponent,
    UpdateclientComponent
  ],
  imports: [
    CommonModule,
  ]
})
export class ClientsModule { }
