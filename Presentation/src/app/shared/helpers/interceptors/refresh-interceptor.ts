import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { AuthService } from '../../services/auth.service';
import { catchError, finalize, throwError } from 'rxjs';

export const refreshInterceptor: HttpInterceptorFn = (req, next) => {
  const srvAuth = inject(AuthService);
  // login, loggout y refresh-session: no se refresca a raíz de ellas
  // y su 401 tiene otro significado (p.ej. credenciales inválidas)
  const esAuth = req.url.includes('/auth/');

  return next(req)
  .pipe(
      catchError((error: unknown) => {
        // el backend rechazó el token (vencido o inválido) → cerrar la sesión local
        if (!esAuth && error instanceof HttpErrorResponse && error.status === 401) {
          srvAuth.doLogOut();
        }
        return throwError(() => error);
      }),
      finalize(
        () => {
          if (esAuth) {
            return;
          }
          if (srvAuth.sesionVencida()) {
            // hay token pero ya venció → cerrar sesión y mostrar login
            srvAuth.loggout();
          } else {
            srvAuth.refreshSession().subscribe();
          }
        })
    );
};
