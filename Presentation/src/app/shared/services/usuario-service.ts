import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { CambiarPasswordInput } from '../models/password-model';
import { environment } from '../../../environments/environment';

const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class UsuarioService {
    private readonly http = inject(HttpClient);

    cambiarPassword(datos: CambiarPasswordInput) {
        return this.http.patch<{ message: string }>(`${_SERVIDOR}/usuarios/password`, datos);
    }

    resetearPassword(usuarioId: number, password: string) {
        return this.http.patch<{ message: string }>(`${_SERVIDOR}/usuarios/reset-password/${usuarioId}`, { password });
    }
}