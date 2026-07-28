import { ComponentFixture, TestBed } from '@angular/core/testing';
import { AddformateurComponent } from './addformateur.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

describe('AddformateurComponent', () => {
  let component: AddformateurComponent;
  let fixture: ComponentFixture<AddformateurComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['addFormateur']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);

    await TestBed.configureTestingModule({
      declarations: [AddformateurComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(AddformateurComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should initialize with empty fields', () => {
    expect(component.firstname).toBe('');
    expect(component.lastname).toBe('');
    expect(component.email).toBe('');
    expect(component.errorMessage).toBe('');
  });

  it('should navigate to /formateurs on successful submit', () => {
    apiSpy.addFormateur.and.returnValue(of({ id: 1 }));
    component.firstname = 'Alice';
    component.lastname = 'Martin';
    component.email = 'alice@mail.com';
    component.onSubmit();
    expect(apiSpy.addFormateur).toHaveBeenCalledWith(jasmine.any(FormData));
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/formateurs']);
  });

  it('should set errorMessage on submit failure', () => {
    apiSpy.addFormateur.and.returnValue(throwError(() => new Error('Error')));
    component.onSubmit();
    expect(component.errorMessage).toBe('There was an error creating the formateur. Please try again.');
    expect(component.submittedFormateur).toBeNull();
  });

  it('should set CV file on onFileChange for CV field', () => {
    const file = new File(['content'], 'cv.pdf', { type: 'application/pdf' });
    const mockEvent = { target: { files: [file] } } as unknown as Event;
    component.onFileChange(mockEvent, 'CV');
    expect(component.CV).toBe(file);
  });

  it('should set insurance file on onFileChange for insurance field', () => {
    const file = new File(['content'], 'insurance.pdf', { type: 'application/pdf' });
    const mockEvent = { target: { files: [file] } } as unknown as Event;
    component.onFileChange(mockEvent, 'insurance');
    expect(component.insurance).toBe(file);
  });

  it('should not set file when event has no files', () => {
    const mockEvent = { target: { files: [] } } as unknown as Event;
    component.onFileChange(mockEvent, 'CV');
    expect(component.CV).toBeNull();
  });
});
