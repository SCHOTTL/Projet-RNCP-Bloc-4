import { ComponentFixture, TestBed } from '@angular/core/testing';
import { UpdateclientComponent } from './updateclient.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockClient = {
  id: 1, name: 'Acme Corp', type: 'Entreprise', sIRENSIRET: '123456789',
  representative: 'Alice', job: 'CEO', email: 'alice@acme.com',
  phone: '0600000000', address: '1 rue de la Paix', postalCode: 75001, city: 'Paris'
};

describe('UpdateclientComponent', () => {
  let component: UpdateclientComponent;
  let fixture: ComponentFixture<UpdateclientComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getClientById', 'updateCLient']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getClientById.and.returnValue(of(mockClient));

    await TestBed.configureTestingModule({
      declarations: [UpdateclientComponent],
      imports: [FormsModule],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(UpdateclientComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load existing client data on init', () => {
    expect(apiSpy.getClientById).toHaveBeenCalledWith(1);
    expect(component.name).toBe('Acme Corp');
    expect(component.type).toBe('Entreprise');
    expect(component.email).toBe('alice@acme.com');
    expect(component.city).toBe('Paris');
  });

  it('should navigate to /clients/:id on successful update', () => {
    apiSpy.updateCLient.and.returnValue(of({ id: 1 }));
    component.id = 1;
    component.type = 'Entreprise';
    component.onSubmit();
    expect(apiSpy.updateCLient).toHaveBeenCalledWith(1, jasmine.any(Object));
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/clients', 1]);
    expect(component.errorMessage).toBe('');
  });

  it('should set errorMessage on update failure', () => {
    apiSpy.updateCLient.and.returnValue(throwError(() => ({ message: 'Erreur serveur' })));
    component.onSubmit();
    expect(component.errorMessage).toBe('Erreur serveur');
  });

  it('should clear sIRENSIRET when type changes to non-Entreprise', () => {
    component.sIRENSIRET = '123456789';
    component.type = 'Particulier';
    component.onTypeChange();
    expect(component.sIRENSIRET).toBe('');
  });

  it('should use name as representative when type is Particulier', () => {
    apiSpy.updateCLient.and.returnValue(of({}));
    component.id = 1;
    component.name = 'Jean Dupont';
    component.type = 'Particulier';
    component.representative = 'Autre';
    component.onSubmit();
    const callArg = apiSpy.updateCLient.calls.mostRecent().args[1];
    expect(callArg['representative']).toBe('Jean Dupont');
  });
});
