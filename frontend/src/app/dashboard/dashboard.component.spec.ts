import { ComponentFixture, TestBed } from '@angular/core/testing';
import { DashboardComponent } from './dashboard.component';
import { ConventionsapiService } from '../convetionsapi.service';
import { AuthService } from '../auth.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockDashboardData = {
  seances_par_mois: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
  total_conventions: 15,
  total_formations: 8,
  total_formateurs: 5,
  total_clients: 20
};

describe('DashboardComponent', () => {
  let component: DashboardComponent;
  let fixture: ComponentFixture<DashboardComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let authServiceSpy: jasmine.SpyObj<AuthService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getDashboard']);
    authServiceSpy = jasmine.createSpyObj('AuthService', ['getRole']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getDashboard.and.returnValue(of(mockDashboardData));
    authServiceSpy.getRole.and.returnValue('ROLE_ADMIN');

    await TestBed.configureTestingModule({
      declarations: [DashboardComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: AuthService, useValue: authServiceSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(DashboardComponent);
    component = fixture.componentInstance;
    spyOn(component, 'buildChart');
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should call getDashboard on init', () => {
    expect(apiSpy.getDashboard).toHaveBeenCalled();
  });

  it('should set admin stats when user is ROLE_ADMIN', () => {
    expect(component.isAdmin).toBe(true);
    expect(component.totalConventions).toBe(15);
    expect(component.totalFormations).toBe(8);
    expect(component.totalFormateurs).toBe(5);
    expect(component.totalClients).toBe(20);
  });

  it('should call buildChart with seances data', () => {
    expect(component.buildChart).toHaveBeenCalledWith(mockDashboardData.seances_par_mois);
  });

  it('should not set admin stats when user is ROLE_FORMATEUR', () => {
    authServiceSpy.getRole.and.returnValue('ROLE_FORMATEUR');
    apiSpy.getDashboard.and.returnValue(of(mockDashboardData));
    component.displayDashboard();
    expect(component.isAdmin).toBe(false);
    expect(component.totalConventions).toBeNull();
  });

  it('should set error message when getDashboard fails', () => {
    apiSpy.getDashboard.and.returnValue(throwError(() => ({ message: 'Erreur serveur' })));
    component.displayDashboard();
    expect(component.error).toBe('Erreur serveur');
  });
});
