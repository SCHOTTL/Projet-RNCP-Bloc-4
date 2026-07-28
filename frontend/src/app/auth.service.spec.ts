import { TestBed } from '@angular/core/testing';
import { HttpClientTestingModule, HttpTestingController } from '@angular/common/http/testing';
import { RouterTestingModule } from '@angular/router/testing';
import { AuthService } from './auth.service';
import {environment} from '../environments/environment'

describe('AuthService', () => {
  let service: AuthService;
  let httpMock: HttpTestingController;
  const apiUrl = environment.apiUrl;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [HttpClientTestingModule, RouterTestingModule]
    });
    service = TestBed.inject(AuthService);
    httpMock = TestBed.inject(HttpTestingController);
  });

  afterEach(() => {
    httpMock.verify();
  });

  it('should be created', () => {
    expect(service).toBeTruthy();
  });

  it('should be not logged in initially', () => {
    expect(service.isLoggedIn()).toBe(false);
    expect(service.getRole()).toBeNull();
  });

  it('should set role on successful login', () => {
    service.login('admin@mail.com', 'password').subscribe(response => {
      expect(response.roles).toEqual(['ROLE_ADMIN']);
    });
    const req = httpMock.expectOne(`${apiUrl}/login`);
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ email: 'admin@mail.com', password: 'password' });
    req.flush({ roles: ['ROLE_ADMIN'] });
    expect(service.isLoggedIn()).toBe(true);
    expect(service.getRole()).toBe('ROLE_ADMIN');
  });

  it('should set role on successful checkAuth', () => {
    service.checkAuth().subscribe();
    const req = httpMock.expectOne(`${apiUrl}/me`);
    expect(req.request.method).toBe('GET');
    req.flush({ roles: ['ROLE_FORMATEUR'] });
    expect(service.isLoggedIn()).toBe(true);
    expect(service.getRole()).toBe('ROLE_FORMATEUR');
  });

  it('should clear role on logout', () => {
    service.login('admin@mail.com', 'password').subscribe();
    httpMock.expectOne(`${apiUrl}/login`).flush({ roles: ['ROLE_ADMIN'] });

    service.logout();
    httpMock.expectOne(`${apiUrl}/logout`).flush({});

    expect(service.isLoggedIn()).toBe(false);
    expect(service.getRole()).toBeNull();
  });

  it('should set role to null when login response has no roles', () => {
    service.login('test@mail.com', 'password').subscribe();
    const req = httpMock.expectOne(`${apiUrl}/login`);
    req.flush({});
    expect(service.isLoggedIn()).toBe(false);
    expect(service.getRole()).toBeNull();
  });

  it('should set role to null when checkAuth response has no roles', () => {
    service.checkAuth().subscribe();
    const req = httpMock.expectOne(`${apiUrl}/me`);
    req.flush({});
    expect(service.isLoggedIn()).toBe(false);
    expect(service.getRole()).toBeNull();
  });

  it('should call the register endpoint', () => {
    service.register('new@mail.com', 'ROLE_FORMATEUR').subscribe();
    const req = httpMock.expectOne(`${apiUrl}/users/new`);
    expect(req.request.method).toBe('POST');
    expect(req.request.body).toEqual({ email: 'new@mail.com', role: 'ROLE_FORMATEUR' });
    req.flush(null);
  });
});
