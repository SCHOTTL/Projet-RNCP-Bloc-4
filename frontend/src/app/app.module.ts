import { NgModule } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { BrowserModule, provideClientHydration } from '@angular/platform-browser';
import { HttpClientModule, provideHttpClient, withFetch, withInterceptorsFromDi } from '@angular/common/http';
import { ClientlistComponent } from './clients/clientlist/clientlist.component';
import { HTTP_INTERCEPTORS } from '@angular/common/http';
import { AuthInterceptor } from './auth.interceptor';
import { AppRoutingModule } from './app-routing.module';
import { AppComponent } from './app.component';
import { NotfoundComponent } from './notfound/notfound.component';
import { ClientbyidComponent } from './clients/clientbyid/clientbyid.component';
import { AddclientComponent } from './clients/addclient/addclient.component';
import { UpdateclientComponent } from './clients/updateclient/updateclient.component';
import { FormateurlistComponent } from './formateurs/formateurlist/formateurlist.component';
import { FormateurbyidComponent } from './formateurs/formateurbyid/formateurbyid.component';
import { AddformateurComponent } from './formateurs/addformateur/addformateur.component';
import { UpdateformateurComponent } from './formateurs/updateformateur/updateformateur.component';
import { FormationslistComponent } from './formations/formationslist/formationslist.component';
import { FormationbyidComponent } from './formations/formationbyid/formationbyid.component';
import { AddformationComponent } from './formations/addformation/addformation.component';
import { UpdateformationComponent } from './formations/updateformation/updateformation.component';
import { ParticipantslistComponent } from './participants/participantslist/participantslist.component';
import { ParticipantbyidComponent } from './participants/participantbyid/participantbyid.component';
import { SeanceslistComponent } from './sessions/seanceslist/seanceslist.component';
import { FullCalendarModule } from '@fullcalendar/angular';
import { ConventionslistComponent } from './conventions/conventionslist/conventionslist.component';
import { ConventionbyidComponent } from './conventions/conventionbyid/conventionbyid.component';
import { CreateconventionComponent } from './conventions/createconvention/createconvention.component';
import { UserlistComponent } from './user/userlist/userlist.component';
import { DashboardComponent } from './dashboard/dashboard.component';
import { SidebarComponent } from './sidebar/sidebar.component';
import { AuthModule } from './auth/auth.module';


@NgModule({
  declarations: [
    AppComponent,
    ClientlistComponent,
    NotfoundComponent,
    ClientbyidComponent,
    AddclientComponent,
    UpdateclientComponent,
    FormateurlistComponent,
    FormateurbyidComponent,
    AddformateurComponent,
    UpdateformateurComponent,
    FormationslistComponent,
    FormationbyidComponent,
    AddformationComponent,
    UpdateformationComponent,
    ParticipantslistComponent,
    ParticipantbyidComponent,
    SeanceslistComponent,
    ConventionslistComponent,
    ConventionbyidComponent,
    CreateconventionComponent,
    UserlistComponent,
    DashboardComponent,
    SidebarComponent,
  ],
  imports: [
    BrowserModule,
    AppRoutingModule,
    CommonModule,
    HttpClientModule,
    FormsModule,
    FullCalendarModule,
    AuthModule
  ],
  providers: [
    provideClientHydration(),
    provideHttpClient(withFetch(), withInterceptorsFromDi()),
    { provide: HTTP_INTERCEPTORS, useClass: AuthInterceptor, multi: true }
  ],
  bootstrap: [AppComponent]
})
export class AppModule { }
