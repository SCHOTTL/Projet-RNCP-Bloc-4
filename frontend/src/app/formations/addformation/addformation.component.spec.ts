import { ComponentFixture, TestBed } from '@angular/core/testing';
import { AddformationComponent } from './addformation.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockFormateurs = {
  data: [
    { id: 1, firstname: 'Alice', lastname: 'Martin' },
    { id: 2, firstname: 'Bob', lastname: 'Dupont' }
  ]
};

describe('AddformationComponent', () => {
  let component: AddformationComponent;
  let fixture: ComponentFixture<AddformationComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['addFormation', 'getAllFormateurs']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllFormateurs.and.returnValue(of(mockFormateurs));

    await TestBed.configureTestingModule({
      declarations: [AddformationComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(AddformationComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load formateurs on init', () => {
    expect(apiSpy.getAllFormateurs).toHaveBeenCalled();
    expect(component.formateurs.length).toBe(2);
  });

  it('should set errorMessage when loading formateurs fails', () => {
    apiSpy.getAllFormateurs.and.returnValue(throwError(() => ({ message: 'Erreur formateurs' })));
    component.displayFormateurs();
    expect(component.errorMessage).toBe('Erreur formateurs');
  });

  it('should navigate to /formations on successful submit', () => {
    apiSpy.addFormation.and.returnValue(of({ id: 1 }));
    component.name = 'Formation Test';
    component.onSubmit();
    expect(apiSpy.addFormation).toHaveBeenCalledWith(jasmine.any(FormData));
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formations']);
  });

  it('should set errorMessage on submit failure', () => {
    apiSpy.addFormation.and.returnValue(throwError(() => new Error('Error')));
    component.onSubmit();
    expect(component.errorMessage).toBe('There was an error creating the formation. Please try again.');
    expect(component.submittedFormation).toBeNull();
  });

  it('should initialize with empty fields', () => {
    expect(component.name).toBe('');
    expect(component.status).toBe(false);
    expect(component.trainer_id).toBe(0);
  });
});
