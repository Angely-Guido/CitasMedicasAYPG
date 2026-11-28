import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthService } from '../../services/auth.service';

export const authGuard: CanActivateFn = (route, state) => {
  const authService = inject(AuthService);
  const router = inject(Router);

  if (!authService.isLoggedIn()) {
    // avisa al backend si había token, limpia la sesión y navega a /login
    authService.loggout();
    return false;
  }

  // roles permitidos definidos en app.routes.ts (data: {roles: [...]})
  const roles = route.data?.['roles'] as number[] | undefined;
  if (roles && !roles.includes(authService.userActualS().rol_id)) {
    return router.createUrlTree(['/403']);
  }
  return true;
};
