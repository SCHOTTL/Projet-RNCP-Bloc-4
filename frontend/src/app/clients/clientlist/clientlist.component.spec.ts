import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ClientlistComponent } from './clientlist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, name: 'Client A', type: 'Entreprise', sIRENSIRET: '123', representative: 'Rep', job: 'CEO', email: 'a@a.com', phone: '0600000000', address: '1 rue Test', postalCode: 75000, city: 'Paris' }
  ],
  total: 1,
  totalPages: 2
};

describe('ClientlistComponent', () => {
  let component: ClientlistComponent;
  let fixture: ComponentFixture<ClientlistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllClients', 'deleteClient']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllClients.and.returnValue(of(mockResponse));

    await TestBed.configureTestingModule({
      declarations: [ClientlistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ClientlistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load clients on init', () => {
    expect(apiSpy.getAllClients).toHaveBeenCalledWith(1);
    expect(component.clients.length).toBe(1);
    expect(component.total).toBe(1);
    expect(component.totalPages).toBe(2);
    expect(component.pages).toEqual([1, 2]);
  });

  it('should set error when loading clients fails', () => {
    apiSpy.getAllClients.and.returnValue(throwError(() => ({ message: 'Erreur réseau' })));
    component.displayClients();
    expect(component.error).toBe('Erreur réseau');
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllClients).toHaveBeenCalledWith(2);
  });

  it('should not navigate to page 0', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should not navigate beyond totalPages', () => {
    component.totalPages = 3;
    component.currentPage = 3;
    component.goToPage(4);
    expect(component.currentPage).toBe(3);
  });

  it('should delete a client and refresh the list', () => {
    apiSpy.deleteClient.and.returnValue(of({}));
    component.onDelete(1);
    expect(apiSpy.deleteClient).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllClients).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteClient.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.onDelete(1);
    expect(component.error).toBe('Suppression impossible');
  });
});
