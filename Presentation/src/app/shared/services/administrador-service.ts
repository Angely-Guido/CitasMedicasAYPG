import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { AdministradorCreateInput, AdministradorModel } from '../models/administrador-model';
import { environment } from '../../../environments/environment';

type ParametrosAdministrador = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;
interface RespuestaAdministradores {
    data: AdministradorModel[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

@Injectable({ providedIn: 'root' })
export class AdministradorService {
    private readonly parametros = signal<ParametrosAdministrador | null>(null);
    private readonly pagina = signal({ offset: 0, limit: 5 });
    private readonly http = inject(HttpClient);

    readonly administradores = httpResource<RespuestaAdministradores>(() => {
        const parametros = this.parametros();
        const { offset, limit } = this.pagina();
        if (parametros === null) {
            return undefined;
        }

        return {
            url: `${_SERVIDOR}/administradores/filter/${offset}/${limit}`,
            params: parametros,
        };
    });

    filtrar(parametros: ParametrosAdministrador): void {
        this.pagina.update((p) => ({ ...p, offset: 0 }));
        this.parametros.set({ ...parametros });
    }

    paginar(offset: number, limit: number): void {
        this.pagina.set({ offset, limit });
    }

    guardar(datos: AdministradorCreateInput, id?: number) {
        if (id !== undefined) { // Modificando el administrador
            return this.http.put<any>(`${_SERVIDOR}/administradores/${id}`, datos);
        } else { // Nuevo administrador
            return this.http.post<any>(`${_SERVIDOR}/administradores`, datos);
        }
    }

    eliminar(id: number) {
        return this.http.delete<any>(`${_SERVIDOR}/administradores/${id}`);
    }
}