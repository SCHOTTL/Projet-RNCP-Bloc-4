import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ConventionslistComponent } from './conventionslist/conventionslist.component';
import { ConventionbyidComponent } from './conventionbyid/conventionbyid.component';
import { CreateconventionComponent } from './createconvention/createconvention.component';



@NgModule({
  declarations: [
    ConventionslistComponent,
    ConventionbyidComponent,
    CreateconventionComponent
  ],
  imports: [
    CommonModule
  ]
})
export class ConventionsModule { }
