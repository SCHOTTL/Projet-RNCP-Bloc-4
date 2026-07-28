import { TestBed } from '@angular/core/testing';
import { CanActivateFn, Router } from '@angular/router';
import { RouterTestingModule } from '@angular/router/testing';
import { of, throwError } from 'rxjs';
import { loginGuard } from './login.guard';
import { AuthService } from './auth.service';

describe('loginGuard', () => {
  let authServiceSpy: jasmine.SpyObj<AuthService>;
  let routerSpy: jasmine.SpyObj<Router>;

  const executeGuard: CanActivateFn = () =>
    TestBed.runInInjectionContext(() => loginGuard());

  beforeEach(() => {
    authServiceSpy = jasmine.createSpyObj('AuthService', ['isLoggedIn', 'checkAuth']);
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
    expect(executeGuard).toBeTruthy();
  });

  it('should return true immediately when user is already logged in', () => {
    authServiceSpy.isLoggedIn.and.returnValue(true);
    const result = executeGuard({} as never, {} as never);
    expect(result).toBe(true);
    expect(authServiceSpy.checkAuth).not.toHaveBeenCalled();
  });

  it('should return true via checkAuth when session is valid', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(of({ roles: ['ROLE_USER'] }));
    const result$ = executeGuard({} as never, {} as never) as ReturnType<typeof of>;
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(true);
      done();
    });
  });

  it('should redirect to /login and return false when not authenticated', (done) => {
    authServiceSpy.isLoggedIn.and.returnValue(false);
    authServiceSpy.checkAuth.and.returnValue(throwError(() => new Error('Unauthorized')));
    const result$ = executeGuard({} as never, {} as never);
    (result$ as ReturnType<typeof of>).subscribe((result: boolean) => {
      expect(result).toBe(false);
      expect(routerSpy.navigate).toHaveBeenCalledWith(['/']);
      done();
    });
  });
});
