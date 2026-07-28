import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormationslistComponent } from './formationslist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { AuthService } from '../../auth.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, name: 'Formation JS', global_objective: 'Apprendre JS', educational_objective: '', program: '', duration: 14, prerequisites: '', participants: 10, horaires: '9h-17h', status: true, public_visé: '', rythm: '', place: 'Paris', price: 1000, min_participants: '5', contact: '', training_program_file: '', trainer_id: '1' }
  ],
  total: 1,
  totalPages: 2
};

describe('FormationslistComponent', () => {
  let component: FormationslistComponent;
  let fixture: ComponentFixture<FormationslistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;
  let authServiceSpy: jasmine.SpyObj<AuthService>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllFormations', 'deleteFormation']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    authServiceSpy = jasmine.createSpyObj('AuthService', ['getRole']);
    apiSpy.getAllFormations.and.returnValue(of(mockResponse));
    authServiceSpy.getRole.and.returnValue('ROLE_ADMIN');

    await TestBed.configureTestingModule({
      declarations: [FormationslistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: AuthService, useValue: authServiceSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(FormationslistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should return role from authService', () => {
    expect(component.role).toBe('ROLE_ADMIN');
  });

  it('should load formations on init', () => {
    expect(apiSpy.getAllFormations).toHaveBeenCalledWith(1);
    expect(component.formations.length).toBe(1);
    expect(component.total).toBe(1);
    expect(component.totalPages).toBe(2);
    expect(component.pages).toEqual([1, 2]);
  });

  it('should set error when loading formations fails', () => {
    apiSpy.getAllFormations.and.returnValue(throwError(() => ({ message: 'Erreur réseau' })));
    component.displayFormations();
    expect(component.error).toBe('Erreur réseau');
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllFormations).toHaveBeenCalledWith(2);
  });

  it('should not navigate to invalid page', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should delete a formation and refresh the list', () => {
    apiSpy.deleteFormation.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteFormation).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllFormations).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteFormation.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.onDelete(1);
    expect(component.error).toBe('Suppression impossible');
  });
});
