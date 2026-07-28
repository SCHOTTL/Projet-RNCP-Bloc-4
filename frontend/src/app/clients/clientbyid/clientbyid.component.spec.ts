import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ClientbyidComponent } from './clientbyid.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { ActivatedRoute, Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockClient = {
  id: 1, name: 'Client A', type: 'Entreprise', sIRENSIRET: '123456789',
  representative: 'Alice', job: 'CEO', email: 'alice@acme.com',
  phone: '0600000000', address: '1 rue de la Paix', postalCode: 75001, city: 'Paris'
};

describe('ClientbyidComponent', () => {
  let component: ClientbyidComponent;
  let fixture: ComponentFixture<ClientbyidComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getClientById', 'deleteClient']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getClientById.and.returnValue(of(mockClient));

    await TestBed.configureTestingModule({
      declarations: [ClientbyidComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy },
        { provide: ActivatedRoute, useValue: { snapshot: { paramMap: { get: () => '1' } } } }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ClientbyidComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load the client on init with the route id', () => {
    expect(apiSpy.getClientById).toHaveBeenCalledWith(1);
    expect(component.client).toEqual(mockClient);
  });

  it('should set error when loading client fails', () => {
    apiSpy.getClientById.and.returnValue(throwError(() => ({ message: 'Non trouvé' })));
    component.displayClientById(99);
    expect(component.error).toBe('Non trouvé');
  });

  it('should navigate to /clients after deletion', () => {
    apiSpy.deleteClient.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteClient).toHaveBeenCalledWith(1);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/clients']);
  });

  it('should set error when deletion fails', () => {
    apiSpy.deleteClient.and.returnValue(throwError(() => ({ message: 'Erreur suppression' })));
    component.onDelete(1);
    expect(component.error).toBe('Erreur suppression');
  });
});
