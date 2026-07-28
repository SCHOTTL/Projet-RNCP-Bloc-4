import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';
import { map, catchError } from 'rxjs/operators';
import { of } from 'rxjs';

export const roleGuard = (...requiredRoles: string[]) => {
  return () => {
    const authService = inject(AuthService);
    const router = inject(Router);

    if (authService.isLoggedIn()) {
      if (requiredRoles.includes(authService.getRole() ?? '')) {
        return true;
      }
      router.navigate(['/forbidden']);
      return false;
    }

    return authService.checkAuth().pipe(
      map(() => {
        if (requiredRoles.includes(authService.getRole() ?? '')) {
          return true;
        }
        router.navigate(['/forbidden']);
        return false;
      }),
      catchError(() => {
        router.navigate(['/login']);
        return of(false);
      })
    );
  };
};
