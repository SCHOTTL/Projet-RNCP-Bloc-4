import { ComponentFixture, TestBed } from '@angular/core/testing';
import { AddclientComponent } from './addclient.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

describe('AddclientComponent', () => {
  let component: AddclientComponent;
  let fixture: ComponentFixture<AddclientComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['addClient']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);

    await TestBed.configureTestingModule({
      declarations: [AddclientComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(AddclientComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should initialize with empty fields and no error', () => {
    expect(component.name).toBe('');
    expect(component.type).toBe('');
    expect(component.errorMessage).toBe('');
    expect(component.submittedClient).toBeNull();
  });

  it('should navigate to /clients on successful submit', () => {
    apiSpy.addClient.and.returnValue(of({ id: 1 }));
    component.name = 'Acme Corp';
    component.type = 'Entreprise';
    component.onSubmit();
    expect(apiSpy.addClient).toHaveBeenCalled();
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/clients']);
    expect(component.errorMessage).toBe('');
  });

  it('should set errorMessage and null submittedClient on submit failure', () => {
    apiSpy.addClient.and.returnValue(throwError(() => new Error('Error')));
    component.onSubmit();
    expect(component.errorMessage).toBe('There was an error creating the client. Please try again.');
    expect(component.submittedClient).toBeNull();
  });

  it('should use name as representative when type is Particulier', () => {
    apiSpy.addClient.and.returnValue(of({}));
    component.name = 'Jean Dupont';
    component.type = 'Particulier';
    component.representative = 'Autre personne';
    component.onSubmit();
    const callArg = apiSpy.addClient.calls.mostRecent().args[0];
    expect(callArg['representative']).toBe('Jean Dupont');
  });

  it('should keep representative field when type is Entreprise', () => {
    apiSpy.addClient.and.returnValue(of({}));
    component.name = 'Acme Corp';
    component.type = 'Entreprise';
    component.representative = 'Alice';
    component.onSubmit();
    const callArg = apiSpy.addClient.calls.mostRecent().args[0];
    expect(callArg['representative']).toBe('Alice');
  });

  it('should clear sIRENSIRET when type changes to non-Entreprise', () => {
    component.sIRENSIRET = '123456789';
    component.type = 'Particulier';
    component.onTypeChange();
    expect(component.sIRENSIRET).toBe('');
  });

  it('should not clear sIRENSIRET when type remains Entreprise', () => {
    component.sIRENSIRET = '123456789';
    component.type = 'Entreprise';
    component.onTypeChange();
    expect(component.sIRENSIRET).toBe('123456789');
  });
});
