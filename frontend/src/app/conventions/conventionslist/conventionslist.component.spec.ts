import { ComponentFixture, TestBed } from '@angular/core/testing';
import { ConventionslistComponent } from './conventionslist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, rythm: 'Hebdomadaire', participants: 10, sessions: 5, client_id: { name: 'Acme Corp' }, training_program_id: { name: 'Formation JS' } }
  ],
  total: 1,
  totalPages: 2
};

describe('ConventionslistComponent', () => {
  let component: ConventionslistComponent;
  let fixture: ComponentFixture<ConventionslistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllConventions', 'deleteConvention']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllConventions.and.returnValue(of(mockResponse));

    await TestBed.configureTestingModule({
      declarations: [ConventionslistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(ConventionslistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load conventions on init', () => {
    expect(apiSpy.getAllConventions).toHaveBeenCalledWith(1);
    expect(component.conventions.length).toBe(1);
    expect(component.total).toBe(1);
    expect(component.totalPages).toBe(2);
    expect(component.pages).toEqual([1, 2]);
  });

  it('should set error when loading conventions fails', () => {
    const err = { message: 'Erreur réseau' };
    apiSpy.getAllConventions.and.returnValue(throwError(() => err));
    component.displayConventions();
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllConventions).toHaveBeenCalledWith(2);
  });

  it('should not navigate to invalid page', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should delete a convention and refresh the list', () => {
    apiSpy.deleteConvention.and.returnValue(of({}));
    component.deleteConvention(1);
    expect(apiSpy.deleteConvention).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllConventions).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteConvention.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.deleteConvention(1);
    expect(component.error).toBe('Suppression impossible');
  });
});
