import { ComponentFixture, TestBed } from '@angular/core/testing';
import { UserlistComponent } from './userlist.component';
import { ConventionsapiService } from '../../convetionsapi.service';
import { Router } from '@angular/router';
import { of, throwError } from 'rxjs';
import { NO_ERRORS_SCHEMA } from '@angular/core';

const mockResponse = {
  data: [
    { id: 1, email: 'admin@mail.com', roles: ['ROLE_ADMIN'] },
    { id: 2, email: 'user@mail.com', roles: ['ROLE_FORMATEUR'] }
  ],
  total: 2,
  totalPages: 1
};

describe('UserlistComponent', () => {
  let component: UserlistComponent;
  let fixture: ComponentFixture<UserlistComponent>;
  let apiSpy: jasmine.SpyObj<ConventionsapiService>;
  let routerSpy: jasmine.SpyObj<Router>;

  beforeEach(async () => {
    apiSpy = jasmine.createSpyObj('ConventionsapiService', ['getAllusers', 'deleteUser', 'updateUserRole']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);
    apiSpy.getAllusers.and.returnValue(of(mockResponse));

    await TestBed.configureTestingModule({
      declarations: [UserlistComponent],
      providers: [
        { provide: ConventionsapiService, useValue: apiSpy },
        { provide: Router, useValue: routerSpy }
      ],
      schemas: [NO_ERRORS_SCHEMA]
    }).compileComponents();

    fixture = TestBed.createComponent(UserlistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });

  it('should load users on init', () => {
    expect(apiSpy.getAllusers).toHaveBeenCalledWith(1);
    expect(component.users.length).toBe(2);
    expect(component.total).toBe(2);
    expect(component.totalPages).toBe(1);
  });

  it('should set error when loading users fails', () => {
    const err = { message: 'Erreur réseau' };
    apiSpy.getAllusers.and.returnValue(throwError(() => err));
    component.displayUsers();
    expect(component.error).toEqual(err.message);
  });

  it('should navigate to next page', () => {
    component.totalPages = 3;
    component.goToPage(2);
    expect(component.currentPage).toBe(2);
    expect(apiSpy.getAllusers).toHaveBeenCalledWith(2);
  });

  it('should not navigate to invalid page', () => {
    component.totalPages = 3;
    component.currentPage = 1;
    component.goToPage(0);
    expect(component.currentPage).toBe(1);
  });

  it('should delete a user and refresh the list', () => {
    apiSpy.deleteUser.and.returnValue(of({}));
    component.deleteUser(1);
    expect(apiSpy.deleteUser).toHaveBeenCalledWith(1);
    expect(apiSpy.getAllusers).toHaveBeenCalled();
  });

  it('should set error when delete fails', () => {
    apiSpy.deleteUser.and.returnValue(throwError(() => ({ message: 'Suppression impossible' })));
    component.deleteUser(1);
    expect(component.error).toBe('Suppression impossible');
  });

  it('should promote a user to ROLE_ADMIN', () => {
    apiSpy.updateUserRole.and.returnValue(of({}));
    component.promoteUser(2);
    expect(apiSpy.updateUserRole).toHaveBeenCalledWith(2, 'ROLE_ADMIN');
    expect(apiSpy.getAllusers).toHaveBeenCalled();
  });

  it('should set error when promote fails', () => {
    apiSpy.updateUserRole.and.returnValue(throwError(() => ({ message: 'Erreur promotion' })));
    component.promoteUser(2);
    expect(component.error).toBe('Erreur promotion');
  });

  it('should demote a user to ROLE_FORMATEUR', () => {
    apiSpy.updateUserRole.and.returnValue(of({}));
    component.demoteUser(1);
    expect(apiSpy.updateUserRole).toHaveBeenCalledWith(1, 'ROLE_FORMATEUR');
    expect(apiSpy.getAllusers).toHaveBeenCalled();
  });

  it('should set error when demote fails', () => {
    apiSpy.updateUserRole.and.returnValue(throwError(() => ({ message: 'Erreur rétrogradation' })));
    component.demoteUser(1);
    expect(component.error).toBe('Erreur rétrogradation');
  });
});
