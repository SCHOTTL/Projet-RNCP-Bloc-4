import { NgModule } from '@angular/core';
import { RouterModule, Routes } from '@angular/router';
import { ClientlistComponent } from './clients/clientlist/clientlist.component';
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
import { ConventionslistComponent } from './conventions/conventionslist/conventionslist.component';
import { ConventionbyidComponent } from './conventions/conventionbyid/conventionbyid.component';
import { CreateconventionComponent } from './conventions/createconvention/createconvention.component';
import { LoginComponent } from './auth/login/login.component';
import { loginGuard } from './login.guard';
import { roleGuard } from './role.guard';
import { RegisterComponent } from './auth/register/register.component';
import { ResetPasswordComponent } from './auth/reset-password/reset-password.component';
import { ForbiddenComponent } from './auth/forbidden/forbidden.component';
import { UserlistComponent } from './user/userlist/userlist.component';
import { DashboardComponent } from './dashboard/dashboard.component';

const routes: Routes = [
  { path: '', component: LoginComponent, data: { hideSidebar: true } },
  { path: 'clients', component: ClientlistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'clients/new', component: AddclientComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'clients/:id', component: ClientbyidComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'clients/update/:id', component: UpdateclientComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formateurs', component: FormateurlistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formateurs/new', component: AddformateurComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formateurs/:id', component: FormateurbyidComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formateurs/update/:id', component: UpdateformateurComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formations', component: FormationslistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_FORMATEUR')] },
  { path: 'formations/new', component: AddformationComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'formations/:id', component: FormationbyidComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_FORMATEUR')] },
  { path: 'formations/update/:id', component: UpdateformationComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'participants', component: ParticipantslistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'participants/:id', component: ParticipantbyidComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'seances', component: SeanceslistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_FORMATEUR')] },
  { path: 'conventions', component: ConventionslistComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'conventions/new', component: CreateconventionComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'conventions/:id', component: ConventionbyidComponent, canActivate: [loginGuard, roleGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN')] },
  { path: 'users/new', component: RegisterComponent, canActivate: [loginGuard, roleGuard('ROLE_SUPER_ADMIN')] },
  { path: 'users', component: UserlistComponent, canActivate: [loginGuard, roleGuard('ROLE_SUPER_ADMIN')] },
  { path: 'reset-password/:token', component: ResetPasswordComponent, data: { hideSidebar: true } },
  { path: 'dashboard', component: DashboardComponent, canActivate: [loginGuard] },
  { path: 'forbidden', component: ForbiddenComponent, data: { hideSidebar: true } },
  { path: '**', component: NotfoundComponent, data: { hideSidebar: true } }
];

@NgModule({
  imports: [RouterModule.forRoot(routes)],
  exports: [RouterModule]
})
export class AppRoutingModule { }
