import { ComponentFixture, TestBed } from '@angular/core/testing';
import { FormateurlistComponent } from './formateurlist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, firstname: 'Alice', lastname: 'Martin', email: 'alice@mail.com', phone: '0600000000', type: 'Indépendant', sIRENSIRET: '', CV: '', insurance: '', legalInfos: '', nda: '' }
  ],
  total: 1,
  totalPages: 2
};

describe('FormateurlistComponent', () => {
  let component: FormateurlistComponent;
  let fixture: ComponentFixture<FormateurlistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllFormateurs', 'deleteFormateur']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllFormateurs.and.returnValue(of(mockResponse));

    await TestBed.configureTestingModule({
      declarations: [FormateurlistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(FormateurlistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load formateurs on init', () => {
    expect(apiSpy.getAllFormateurs).toHaveBeenCalledWith(1);
    expect(component.formateurs.length).toBe(1);
    expect(component.total).toBe(1);
    expect(component.totalPages).toBe(2);
    expect(component.pages).toEqual([1, 2]);
  });

  it('should set error when loading formateurs fails', () => {
    const err = { message: 'Erreur réseau' };
    apiSpy.getAllFormateurs.and.returnValue(throwError(() => err));
    component.displayFormateurs();
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllFormateurs).toHaveBeenCalledWith(2);
  });

  it('should not navigate to invalid page', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should delete a formateur and refresh the list', () => {
    apiSpy.deleteFormateur.and.returnValue(of({}));
    component.deleteFormateur(1);
    expect(apiSpy.deleteFormateur).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllFormateurs).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteFormateur.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.deleteFormateur(1);
    expect(component.error).toBe('Suppression impossible');
  });
});
