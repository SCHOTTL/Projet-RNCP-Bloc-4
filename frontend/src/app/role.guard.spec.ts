import { TestBed } from '@angular/core/testing';
import { Router } from '@angular/router';
import { RouterTestingModule } from '@angular/router/testing';
import { of, throwError } from 'rxjs';
import { roleGuard } from './role.guard';
import { AuthService } from './auth.service';

describe('roleGuard', () => {
  let authServiceSpy: jasmine.SpyObj<AuthService>;
  let routerSpy: jasmine.SpyObj<Router>;

  const buildGuard = (...roles: string[]) =>
    TestBed.runInInjectionContext(() => roleGuard(...roles)());

  beforeEach(() => {
    authServiceSpy = jasmine.createSpyObj('AuthService', ['isLoggedIn', 'checkAuth', 'getRole']);
    routerSpy = jasmine.createSpyObj('Router', ['navigate']);

    TestBed.configureTestingModule({
      imports: [RouterTestingModule],
      providers: [
        { provide: AuthService, useValue: authServiceSpy },
        { provide: Router, useValue: routerSpy }
      ]
    });
  });

  it('should be created', () => {
    expect(roleGuard).toBeTruthy();
  });

  it('should return true when user is logged in with the required role', () => {
    authServiceSpy.isLoggedIn.and.returnValue(true);
    authServiceSpy.getRole.and.returnValue('ROLE_ADMIN');
    const result = buildGuard('ROLE_ADMIN', 'ROLE_SUPER_ADMIN');
    expect(result).toBe(true);
    expect(routerSpy.navigate).not.toHaveBeenCalled();
  });

  it('should redirect to /forbidden when user has wrong role', () => {
    authServiceSpy.isLoggedIn.and.returnValue(true);
    authServiceSpy.getRole.and.returnValue('ROLE_FORMATEUR');
    const result = buildGuard('ROLE_ADMIN');
    expect(result).toBe(false);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/forbidden']);
  });

  it('should return true via checkAuth when session is valid with required role', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(of({ roles: ['ROLE_ADMIN'] }));
    authServiceSpy.getRole.and.returnValue('ROLE_ADMIN');
    const result$ = buildGuard('ROLE_ADMIN');
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(true);
      done();
    });
  });

  it('should redirect to /forbidden via checkAuth when role is insufficient', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(of({ roles: ['ROLE_FORMATEUR'] }));
    authServiceSpy.getRole.and.returnValue('ROLE_FORMATEUR');
    const result$ = buildGuard('ROLE_ADMIN');
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/forbidden']);
      done();
    });
  });

  it('should redirect to /forbidden when logged in but getRole returns null', () => {
    authServiceSpy.isLoggedIn.and.returnValue(true);
    authServiceSpy.getRole.and.returnValue(null);
    const result = buildGuard('ROLE_ADMIN');
    expect(result).toBe(false);
    expect(routerSpy.navigate).toHaveBeenCalledWith(['/forbidden']);
  });

  it('should redirect to /forbidden via checkAuth when getRole returns null', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(of({ roles: [] }));
    authServiceSpy.getRole.and.returnValue(null);
    const result$ = buildGuard('ROLE_ADMIN');
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/forbidden']);
      done();
    });
  });

  it('should redirect to /login when checkAuth fails', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(throwError(() => new Error('Unauthorized')));
    const result$ = buildGuard('ROLE_ADMIN');
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/login']);
      done();
    });
  });
});
